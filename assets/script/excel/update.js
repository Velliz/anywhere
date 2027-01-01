$(function() {

    let id_excel = $('input[name=id]').val();
    let api_key = $('input[name=api_key]').val();

    let excelname;
    let requesttype;
    let columnspecs;
    let dataspecs;

    let columnspecs_editor;
    let dataspecs_editor;

    let timeout1;
    let timeout2;

    page_state('loading');
    ajax_get(
        `excel/${id_excel}`,
        null,
        function (result) {
            let excel = result.excel;

            excelname = $(`input[name=excelname]`).val(excel.excel_name);
            requesttype = $(`input[name=requesttype][value="${excel.request_type}"]`).prop("checked", true);

            columnspecs = $(`textarea[name=columnspecs]`).val(excel.column_specs);
            dataspecs = $(`textarea[name=dataspecs]`).val(excel.data_specs);

            columnspecs_editor = code_editor('columnspecs', 'javascript');

            dataspecs_editor = code_editor('dataspecs', 'javascript');

            columnspecs_editor.on('change', function () {
                clearTimeout(timeout1);
                timeout1 = setTimeout(function() {
                    ajax_post(
                        `excel/${id_excel}/update`,
                        {
                            excel_name: excelname.val(),
                            request_type: $(`input[name=requesttype]:checked`).val(),
                            column_specs: columnspecs_editor.getValue(),
                            data_specs: dataspecs_editor.getValue(),
                        },
                        null,
                        function (result) {
                            let excel = result.excel;
                            pnotify(`Template updated`, `"${excel.excel_name}" successfully updated!`, 'success');

                            button_reset(btn_submit);
                        },
                        function (xhr, error) {
                            ajax_error(`Template error`, xhr, error);

                            button_reset(btn_submit);
                        }
                    );
                }, 2200);
            });

            dataspecs_editor.on('change', function () {
                clearTimeout(timeout2);
                timeout2 = setTimeout(function() {
                    ajax_post(
                        `excel/${id_excel}/update`,
                        {
                            excel_name: excelname.val(),
                            request_type: $(`input[name=requesttype]:checked`).val(),
                            column_specs: columnspecs_editor.getValue(),
                            data_specs: dataspecs_editor.getValue(),
                        },
                        null,
                        function (result) {
                            let excel = result.excel;
                            pnotify(`Template updated`, `"${excel.excel_name}" successfully updated!`, 'success');

                            button_reset(btn_submit);
                        },
                        function (xhr, error) {
                            ajax_error(`Template error`, xhr, error);

                            button_reset(btn_submit);
                        }
                    );
                }, 2200);
            });

            page_state('ready');
        },
        function (xhr, error) {
            page_state('error', ajax_message(xhr, error));
        }
    );

    let btn_submit = $('button[name=submit]').on('click', function () {
        button_loading(btn_submit, 'Menyimpan...');
        ajax_post(
            `excel/${id_excel}/update`,
            {
                excel_name: excelname.val(),
                request_type: $(`input[name=requesttype]:checked`).val(),
                column_specs: columnspecs_editor.getValue(),
                data_specs: dataspecs_editor.getValue(),
            },
            null,
            function (result) {
                let excel = result.excel;
                pnotify(`Template updated`, `"${excel.excel_name}" successfully updated!`, 'success');

                button_reset(btn_submit);
            },
            function (xhr, error) {
                ajax_error(`Template error`, xhr, error);

                button_reset(btn_submit);
            }
        );
    });

});
