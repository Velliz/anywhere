$(function () {

    let id_word = $('input[name=id]').val();
    let api_key = $('input[name=api_key]').val();

    let word_name;
    let request_sample;

    let requestsample_editor;

    let word_template = $('input[name=word_template]');

    page_state('loading');
    ajax_get(
        `word/${id_word}`,
        null,
        function (result) {
            let word = result.word;

            word_name = $(`input[name=word_name]`).val(word.word_name);
            request_sample = $(`textarea[name=request_sample]`).val(word.request_sample);

            requestsample_editor = code_editor('request_sample', 'javascript');

            word_template.change(function (e) {
                e.preventDefault();

                let filedata = word_template.prop("files")[0];
                if (filedata === undefined) {
                    return;
                }
                let formdata = new FormData();
                formdata.append('word_template', filedata);

                ajax_upload(
                    `word/${id_word}/update/template`,
                    formdata,
                    'Mengunggah dokumen...',
                    function () {
                        pnotify(`Template updated`, `New template successfully updated!`, 'success');
                        word_template.val('');
                    },
                    function (xhr, error) {
                        ajax_error(`Template error`, xhr, error);
                        word_template.val('');
                    }
                );
            });

            page_state('ready');
        },
        function (xhr, error) {
            page_state('error', ajax_message(xhr, error));
        }
    );

    // save upload file


    let btn_submit = $('button[name=submit]').on('click', function () {
        button_loading(btn_submit, 'Menyimpan...');
        ajax_post(
            `word/${id_word}/update`,
            {
                word_name: word_name.val(),
                request_sample: requestsample_editor.getValue(),
            },
            null,
            function (result) {
                let word = result.word;
                pnotify(`Template updated`, `New template "${word.word_name}" successfully updated!`, 'success');

                button_reset(btn_submit);
            },
            function (xhr, error) {
                ajax_error(`Template error`, xhr, error);

                button_reset(btn_submit);
            }
        );
    });

});
