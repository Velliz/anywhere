//the owner's api_key is no longer rendered by the server; fill it from the
//authenticated session (stored by auth.js) before page scripts read it
(function () {
    let apiKey = '';
    try {
        apiKey = localStorage.getItem('api_key') || '';
    } catch (e) {
    }
    $('input[name=api_key]').val(apiKey);
    $('[data-api-key]').each(function () {
        let el = $(this);
        let href = el.attr('href');
        if (href) {
            el.attr('href', href.split('__API_KEY__').join(encodeURIComponent(apiKey)));
        }
        el.text(el.text().split('__API_KEY__').join(apiKey));
    });
})();

$(function () {
    let authorization = localStorage.getItem('bearer');
    if (authorization === undefined) {
        return false;
    }
    if (authorization === null) {
        return false;
    }
    if (authorization.length === 0) {
        return false;
    }

    $.ajaxSetup({
        timeout: 120000,
        beforeSend: function (xhr) {
            xhr.setRequestHeader('Authorization', `Bearer ${authorization}`);
        }
    });
});

//---- request feedback helpers ----

//requests cancelled by leaving the page are not failures worth reporting
let page_unloading = false;
window.addEventListener('beforeunload', function () {
    page_unloading = true;
    //downloads also fire beforeunload but keep the page open
    setTimeout(function () {
        page_unloading = false;
    }, 2000);
});

//a script crash would otherwise leave the page silently stuck
window.addEventListener('error', function (e) {
    if (e.filename && e.filename.indexOf('/assets/script/') !== -1 && typeof PNotify !== 'undefined') {
        pnotify('Terjadi kesalahan', 'Halaman mengalami gangguan. Muat ulang halaman lalu coba lagi.', 'error');
    }
});

//message kept for the next page, for feedback that must survive a redirect
function flash(title, text, type) {
    try {
        sessionStorage.setItem('flash', JSON.stringify({title: title, text: text, type: type}));
    } catch (e) {
    }
}

$(function () {
    try {
        let message = JSON.parse(sessionStorage.getItem('flash'));
        sessionStorage.removeItem('flash');
        if (message) {
            pnotify(message.title, message.text, message.type);
        }
    } catch (e) {
    }
});

//the framework answers 403 when the bearer is missing, invalid or expired
function is_session_error(xhr) {
    return xhr.status === 401 || xhr.status === 403;
}

function session_expired() {
    localStorage.clear();
    flash('Sesi berakhir', 'Sesi Anda tidak aktif atau sudah berakhir. Silakan masuk kembali.', 'info');
    location.replace('/');
}

//readable reason for any failed request: server exception, offline, timeout, bad response
function ajax_message(xhr, status) {
    let json = xhr.responseJSON;
    if (json && json.exception && (json.exception.message || json.exception.Message)) {
        return json.exception.message || json.exception.Message;
    }
    if (status === 'timeout') {
        return 'Server terlalu lama merespons. Silakan coba lagi.';
    }
    if (status === 'parsererror') {
        return 'Respons server tidak dapat dibaca. Silakan coba lagi.';
    }
    if (!xhr.status) {
        return 'Gagal terhubung ke server. Periksa koneksi internet Anda.';
    }
    if (xhr.status === 413) {
        return 'Berkas terlalu besar untuk diunggah.';
    }
    if (xhr.status >= 500) {
        return `Terjadi kesalahan di server (${xhr.status}). Silakan coba lagi.`;
    }
    return `Permintaan gagal diproses (${xhr.status}).`;
}

function ajax_error(title, xhr, status) {
    if (status === 'abort' || (page_unloading && !xhr.status)) {
        return;
    }
    pnotify(title, ajax_message(xhr, status), 'error');
}

//the progress bar ends with the last running request
let progress_count = 0;

function progress_start() {
    progress_count++;
    NProgress.start();
}

function progress_done() {
    progress_count = Math.max(0, progress_count - 1);
    if (progress_count === 0) {
        NProgress.done();
    }
}

function button_loading(btn, text) {
    if (btn.data('label') === undefined) {
        btn.data('label', btn.html());
    }
    btn.prop('disabled', true).attr('aria-busy', 'true')
        .html('<span class="aw-spinner" aria-hidden="true"></span>')
        .append($('<span>').text(text === undefined ? '' : ` ${text}`));
}

function button_reset(btn) {
    if (btn.data('label') === undefined) {
        return;
    }
    btn.prop('disabled', false).removeAttr('aria-busy').html(btn.data('label')).removeData('label');
}

//loading, empty or error block; retry is an optional callback
function state_box(type, message, retry) {
    let box = $('<div class="state-box">').addClass(`state-${type}`).attr('role', type === 'error' ? 'alert' : 'status');
    if (type === 'loading') {
        box.append('<span class="aw-spinner aw-spinner-lg" aria-hidden="true"></span>');
    } else {
        box.append($('<i class="fa" aria-hidden="true">').addClass(type === 'error' ? 'fa-exclamation-circle' : 'fa-inbox'));
    }
    box.append($('<p>').text(message));
    if (retry !== undefined) {
        box.append($('<button type="button" class="btn btn-default btn-sm">Coba lagi</button>').on('click', retry));
    }
    return box;
}

//covers the page's main form, card or editor until its data is usable
function page_state(type, message) {
    let holder = $('.design-page .form, .editor-view, .content-main .card').first();
    holder.children('.state-overlay').remove();
    holder.toggleClass('has-overlay', type !== 'ready').attr('aria-busy', type === 'loading' ? 'true' : 'false');
    $('button[name=submit]').prop('disabled', type !== 'ready');
    if (type === 'ready') {
        return;
    }
    let retry = type === 'error' ? function () {
        location.reload();
    } : undefined;
    $('<div class="state-overlay">').append(state_box(type, message || 'Memuat data...', retry)).appendTo(holder);
}

//autosave indicator in the editor navbar
function save_status(type, message) {
    let labels = {
        dirty: 'Belum disimpan',
        saving: 'Menyimpan...',
        saved: `Tersimpan ${new Date().toLocaleTimeString('id-ID', {hour: '2-digit', minute: '2-digit'})}`,
        error: 'Gagal menyimpan'
    };
    let el = $('.save-status');
    if (el.length === 0) {
        el = $('<p class="navbar-text save-status" role="status">').insertAfter($('.navbar-collapse .navbar-nav').first());
    }
    el.attr('class', `navbar-text save-status save-${type}`).attr('title', message || '').text(labels[type]);
}

//rendered preview beside the editor
function preview_loading() {
    let holder = $('.iframe').addClass('is-loading');
    $('#iframe').off('load.preview').on('load.preview', function () {
        holder.removeClass('is-loading');
    });
}

function preview_reload() {
    let iframe = document.getElementById('iframe');
    preview_loading();
    try {
        iframe.contentWindow.location.reload();
    } catch (e) {
        //built-in pdf viewers may block access to the frame
        iframe.src = iframe.src;
    }
}

function ajax_request(type, url, data, table, success, error) {
    if (success === undefined) {
        success = function () {
            pnotify('Berhasil', 'Permintaan anda berhasil diproses.', 'info');
            if (table) {
                table.ajax.reload();
            }
        };
    }
    if (error === undefined) {
        error = function (xhr, status) {
            $("#overlay").hide();
            ajax_error('Permintaan gagal', xhr, status);
        };
    }

    let options = {
        url: url,
        dataType: 'json',
        type: type,
        //finish the progress bar first, so a failing callback can not leave it running
        success: function () {
            progress_done();
            success.apply(this, arguments);
        },
        error: function () {
            progress_done();
            error.apply(this, arguments);
        }
    };
    if (data !== undefined) {
        options.data = JSON.stringify(data);
    }

    progress_start();
    $.ajax(options);
}

function ajax_post(url, data, table, success, error) {
    ajax_request('POST', url, data, table, success, error);
}

function ajax_put(url, data, table, success, error) {
    ajax_request('PUT', url, data, table, success, error);
}

function ajax_get(url, table, success, error) {
    ajax_request('GET', url, undefined, table, success, error);
}

function ajax_delete(url, table, success, error) {
    ajax_request('DELETE', url, undefined, table, success, error);
}

//multipart upload behind a blocking dialog (needs bootstrap-waitingfor)
function ajax_upload(url, formdata, message, success, error) {
    waitingDialog.show(message);
    $.ajax({
        url: url,
        type: 'POST',
        cache: false,
        contentType: false,
        processData: false,
        dataType: 'json',
        data: formdata,
        success: function () {
            waitingDialog.hide();
            success.apply(this, arguments);
        },
        error: function () {
            waitingDialog.hide();
            error.apply(this, arguments);
        }
    });
}

//DataTables ajax.error: replace the endless "processing" with the reason and a retry
function datatables_error(selector) {
    return function (xhr, status) {
        if (status === 'abort' || (page_unloading && !xhr.status)) {
            return;
        }
        let table = $(selector);
        $(`${selector}_processing`).hide();
        table.removeClass('is-loading').attr('aria-busy', 'false');
        let cell = $('<td>').attr('colspan', table.find('thead th').length).append(
            state_box('error', ajax_message(xhr, status), function () {
                table.DataTable().ajax.reload();
            })
        );
        table.children('tbody').empty().append($('<tr>').append(cell));
    };
}

$(document).on('processing.dt', function (e, settings, show) {
    $(e.target).toggleClass('is-loading', show).attr('aria-busy', show ? 'true' : 'false');
});

const datatables_config = {
    'buttons': {
        'pageLength': 'Tampilkan %d baris'
    },
    'decimal': '',
    'emptyTable': 'Belum ada data',
    'info': '_START_ sampai _END_ dari _TOTAL_ data',
    'infoEmpty': '0 data',
    'infoFiltered': '(disaring dari _MAX_ data)',
    'infoPostFix': '',
    'thousands': '.',
    'lengthMenu': 'Tampilkan _MENU_ baris',
    'loadingRecords': 'Memuat data...',
    'processing': 'Memuat data...',
    'search': 'Cari:',
    'zeroRecords': 'Tidak ada yang cocok dengan pencarian',
    'paginate': {
        'first': 'Pertama',
        'last': 'Terakhir',
        'next': 'Berikutnya',
        'previous': 'Sebelumnya'
    },
    'aria': {
        'sortAscending': ': pilih untuk mengurutkan kecil ke besar',
        'sortDescending': ': pilih untuk mengurutkan besar ke kecil'
    }
};

const datatables_menu = [
    [10, 50, 100, 200],
    ['10', '50', '100', '200']
];

function bootbox_dialog(title, message, size, ok_action, cancel_action, with_btn = true) {
    let btn = null;
    if (with_btn) {
        btn = {
            cancel: {
                label: "Batal",
                className: 'btn-default btn-sm',
                callback: cancel_action
            },
            ok: {
                label: "Lanjut",
                className: 'btn-primary btn-sm',
                callback: ok_action
            }
        };
    }
    return bootbox.dialog({
        title: title,
        message: message,
        size: size,
        buttons: btn
    });
}

function pnotify(title, text, type) {
    new PNotify({
        title: title,
        text: text,
        //messages may contain names typed by users
        title_escape: true,
        text_escape: true,
        type: type,
        styling: 'bootstrap3',
        mobile: {
            swipe_dismiss: true,
            styling: true
        },
        buttons: {
            closer: true,
            sticker: false,
            closer_hover: true,
            show_on_nonblock: true
        }
    });
}

//show or hide the value of a password field
$(document).on('click', '.password-toggle', function () {
    let btn = $(this);
    let input = btn.siblings('input');
    let show = input.attr('type') === 'password';
    input.attr('type', show ? 'text' : 'password');
    btn.attr('aria-pressed', String(show)).text(show ? 'Sembunyikan' : 'Lihat');
});

//auth form feedback: below the field to correct, or in the box above the form
function form_message(box, type, message, input) {
    $('.auth-card input').removeAttr('aria-invalid');
    $('.field-error').remove();
    if (input !== undefined) {
        box.hide();
        $('<p class="field-error" role="alert">').text(message).appendTo(input.closest('.form-group'));
        input.attr('aria-invalid', 'true').focus();
        return;
    }
    box.removeClass('alert-danger alert-success').addClass(`alert-${type}`).show().children('span').text(message);
    box[0].scrollIntoView({block: 'nearest'});
}

function form_message_clear(box) {
    $('.auth-card input').removeAttr('aria-invalid');
    $('.field-error').remove();
    box.hide();
}
