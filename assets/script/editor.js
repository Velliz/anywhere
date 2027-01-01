//---- in-browser code editors (CodeMirror 5) ----

function editor_preference(key, value) {
    try {
        if (value === undefined) {
            return localStorage.getItem(key);
        }
        localStorage.setItem(key, value);
    } catch (e) {
    }
    return null;
}

function editor_fullscreen(cm) {
    cm.setOption('fullScreen', !cm.getOption('fullScreen'));
}

//make PTE tags such as {!name} and {/list} stand out from the HTML or CSS around them
const pte_overlay = {
    token: function (stream) {
        if (stream.match(/^\{[!\/][^{}]*\}/)) {
            return 'pte';
        }
        stream.next();
        stream.skipTo('{') || stream.skipToEnd();
        return null;
    }
};

//suggest while typing tags, attributes and css; never inside a PTE tag, text or comment
function editor_suggest(cm, change) {
    if (cm.state.completionActive || change.origin !== '+input' || !/^[<a-z-]$/i.test(change.text[0])) {
        return;
    }
    let cursor = cm.getCursor();
    if (/\{[!\/][^{}]*$/.test(cm.getLine(cursor.line).slice(0, cursor.ch))) {
        return;
    }
    let type = cm.getTokenTypeAt(cursor) || '';
    if (/comment|string/.test(type)) {
        return;
    }
    if (cm.getModeAt(cursor).name === 'xml' && !/tag|attribute/.test(type)) {
        return;
    }
    cm.showHint({completeSingle: false});
}

//one setup for every editor in the app
function code_editor(id, mode) {
    let suggests = mode === 'htmlmixed' || mode === 'css';
    let editor = CodeMirror.fromTextArea(document.getElementById(id), {
        mode: mode,
        lineNumbers: true,
        indentUnit: 4,
        lineWrapping: editor_preference('editor_wrap') === '1',
        theme: editor_preference('editor_theme') || 'default',
        styleActiveLine: true,
        matchBrackets: true,
        autoCloseBrackets: true,
        matchTags: mode === 'htmlmixed' ? {bothTags: true} : false,
        autoCloseTags: mode === 'htmlmixed',
        foldGutter: true,
        gutters: ['CodeMirror-linenumbers', 'CodeMirror-foldgutter'],
        phrases: {
            'Search:': 'Cari:',
            '(Use /re/ syntax for regexp search)': '(gunakan /re/ untuk regex)',
            'Replace:': 'Ganti:',
            'Replace all:': 'Ganti semua:',
            'With:': 'Dengan:',
            'Replace?': 'Ganti?',
            'Yes': 'Ya',
            'No': 'Tidak',
            'All': 'Semua',
            'Stop': 'Berhenti'
        },
        extraKeys: {
            'F11': editor_fullscreen,
            'Esc': function (cm) {
                if (cm.getOption('fullScreen')) cm.setOption('fullScreen', false);
            },
            'Ctrl-F': 'findPersistent',
            'Cmd-F': 'findPersistent',
            'Ctrl-/': 'toggleComment',
            'Cmd-/': 'toggleComment',
            'Ctrl-Space': suggests ? 'autocomplete' : false,
            'Tab': function (cm) {
                cm.execCommand(cm.somethingSelected() ? 'indentMore' : 'insertSoftTab');
            },
            'Shift-Tab': 'indentLess'
        }
    });
    editor.addOverlay(pte_overlay);
    if (suggests) {
        editor.on('inputRead', editor_suggest);
    }
    return editor;
}

function editor_toolbar(editor, save) {
    let toolbar = $('<div class="editor-toolbar" role="toolbar" aria-label="Alat editor">');

    function add(icon, label, title, action) {
        return $('<button type="button">').attr('title', title)
            .append($('<i class="fa" aria-hidden="true">').addClass(icon), $('<span>').text(label))
            .on('click', function () {
                action($(this));
                editor.focus();
            }).appendTo(toolbar);
    }

    add('fa-save', 'Simpan', 'Simpan sekarang (Ctrl+S)', save);
    add('fa-search', 'Cari', 'Cari (Ctrl+F), ganti (Ctrl+Shift+F)', function () {
        //after focus returns to the editor, so the search box keeps it
        setTimeout(function () {
            editor.execCommand('findPersistent');
        }, 0);
    });
    add('fa-align-left', 'Bungkus baris', 'Bungkus baris yang panjang', function (btn) {
        let wrap = !editor.getOption('lineWrapping');
        editor.setOption('lineWrapping', wrap);
        editor_preference('editor_wrap', wrap ? '1' : '0');
        btn.attr('aria-pressed', String(wrap));
    }).attr('aria-pressed', String(editor.getOption('lineWrapping')));
    add('fa-adjust', 'Tema gelap', 'Ganti tema terang atau gelap', function (btn) {
        let dark = editor.getOption('theme') === 'default';
        editor.setOption('theme', dark ? 'material-darker' : 'default');
        editor_preference('editor_theme', dark ? 'material-darker' : 'default');
        btn.attr('aria-pressed', String(dark));
    }).attr('aria-pressed', String(editor.getOption('theme') !== 'default'));
    let fullscreen = add('fa-expand', 'Layar penuh', 'Layar penuh (F11), keluar dengan Esc', function () {
        editor_fullscreen(editor);
    }).attr('aria-pressed', 'false');

    let pane = $(editor.getWrapperElement()).before(toolbar).parent().addClass('editor-pane');

    //the whole pane goes full screen, so the toolbar stays within reach
    editor.on('optionChange', function (cm, option) {
        if (option !== 'fullScreen') {
            return;
        }
        let full = Boolean(editor.getOption('fullScreen'));
        pane.toggleClass('is-fullscreen', full);
        fullscreen.attr('aria-pressed', String(full));
        fullscreen.find('.fa').toggleClass('fa-expand', !full).toggleClass('fa-compress', full);
        fullscreen.find('span').text(full ? 'Keluar layar penuh' : 'Layar penuh');
        editor.refresh();
    });
    editor.refresh();
}

//draggable divider between the code on the left and the preview on the right
function editor_splitter(editor) {
    const min = 20;
    const max = 80;
    let code = $(editor.getWrapperElement()).parent();
    let row = code.parent().addClass('editor-split');
    let handle = $('<div class="editor-splitter" role="separator" aria-orientation="vertical" tabindex="0">')
        .attr({
            'aria-label': 'Lebar editor dan pratinjau',
            'aria-valuemin': min,
            'aria-valuemax': max,
            'title': 'Geser untuk mengubah lebar, klik dua kali untuk mengembalikan'
        })
        .insertAfter(code);
    let size;

    function resize(percent) {
        size = Math.min(max, Math.max(min, percent));
        row[0].style.setProperty('--split', `${size}%`);
        handle.attr('aria-valuenow', Math.round(size));
        editor.refresh();
    }

    function resize_and_keep(percent) {
        resize(percent);
        editor_preference('editor_split', String(size));
    }

    resize(parseFloat(editor_preference('editor_split')) || 50);

    handle.on('pointerdown', function (e) {
        if (e.originalEvent.button !== 0) {
            return;
        }
        e.preventDefault();
        handle.focus();
        handle[0].setPointerCapture(e.originalEvent.pointerId);
        row.addClass('is-resizing');
    }).on('pointermove', function (e) {
        if (row.hasClass('is-resizing')) {
            let box = row[0].getBoundingClientRect();
            resize((e.originalEvent.clientX - box.left) / box.width * 100);
        }
    }).on('lostpointercapture', function () {
        row.removeClass('is-resizing');
        editor_preference('editor_split', String(size));
    }).on('dblclick', function () {
        resize_and_keep(50);
    }).on('keydown', function (e) {
        let target = {ArrowLeft: size - 2, ArrowRight: size + 2, Home: min, End: max}[e.key];
        if (target !== undefined) {
            e.preventDefault();
            resize_and_keep(target);
        }
    });
}

//full page editor with autosave and live preview
//resource: pdf or mail, field: html or css, action: last part of the update url
function template_editor(resource, field, action, mode) {
    let id = $('input[name=id]').val();
    let api_key = $('input[name=api_key]').val();

    let editor;
    let timeout;
    let saving = false;
    let queued = false;
    let saved_generation;

    function save() {
        clearTimeout(timeout);
        //one request at a time, so an older version can never overwrite a newer one
        if (saving) {
            queued = true;
            return;
        }
        if (editor.isClean(saved_generation)) {
            save_status('saved');
            return;
        }
        saving = true;
        save_status('saving');
        let generation = editor.changeGeneration(true);
        let payload = {};
        payload[field] = editor.getValue();
        ajax_post(
            `${resource}/${id}/update/${action}`,
            payload,
            null,
            function () {
                saving = false;
                saved_generation = generation;
                save_status(editor.isClean(generation) ? 'saved' : 'dirty');
                preview_reload();
                if (queued) {
                    queued = false;
                    save();
                }
            },
            function (xhr, error) {
                saving = false;
                queued = false;
                //the server state is unknown now, so undoing must not count as saved
                saved_generation = -1;
                save_status('error', ajax_message(xhr, error));
                ajax_error(`Template error`, xhr, error);
            }
        );
    }

    page_state('loading');
    ajax_get(
        `${resource}/${id}`,
        null,
        function (result) {
            $('textarea[name=code]').val(result[resource][field]);
            editor = code_editor('code', mode);
            saved_generation = editor.changeGeneration(true);
            editor_toolbar(editor, save);
            editor_splitter(editor);
            editor.addKeyMap({'Ctrl-S': save, 'Cmd-S': save});

            $('.iframe').html(`
                <iframe
                class="full-height full-width no-padding no-margin"
                id="iframe"
                title="Pratinjau"
                src="${resource}/coderender/${api_key}/${id}">
                    Loading...
                </iframe>
            `);
            preview_loading();

            editor.on('change', function () {
                clearTimeout(timeout);
                save_status('dirty');
                timeout = setTimeout(save, 2200);
            });

            //the browser asks before unsaved code is lost
            window.addEventListener('beforeunload', function (e) {
                if (!editor.isClean(saved_generation)) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });

            page_state('ready');
        },
        function (xhr, error) {
            page_state('error', ajax_message(xhr, error));
        }
    );
}
