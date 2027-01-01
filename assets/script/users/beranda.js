$(function () {

    //values come from users: always escape them before they become html
    function row_text(value) {
        return $('<i>').text(value === null || value === undefined ? '' : value).html().replace(/"/g, '&quot;');
    }

    function row_empty(text) {
        return `<span class="row-empty">${text}</span>`;
    }

    //the id below the name is the one used in the API url
    function row_name(index) {
        return {
            data: index,
            render: (value, type, data) => `<b>${row_text(value)}</b><small>ID ${row_text(data[0])}</small>`
        };
    }

    function row_method(index) {
        return {data: index, render: (value) => `<span class="row-tag">${row_text(value)}</span>`};
    }

    function row_link(url, icon, label) {
        return `<a href="${url}" target="_blank" class="btn btn-default btn-xs"><i class="fa ${icon}" aria-hidden="true"></i> ${label}</a>`;
    }

    function row_actions(buttons) {
        return {
            data: 0,
            orderable: false,
            className: 'row-actions',
            render: (id, type, data) => `<div>${buttons(row_text(id), data).join('')}</div>`
        };
    }

    //the server sorts by its own column list, not by the position on screen
    function table_order(data) {
        data.order.forEach(function (order) {
            order.column = data.columns[order.column].data;
        });
    }

    let pdf_table = $('#pdf-table').DataTable({
        ajax: {
            type: "POST",
            dataType: "json",
            responsive: true,
            url: "pdf/table",
            data: table_order,
            error: datatables_error('#pdf-table'),
            dataSrc: function (json) {
                if (json.exception !== undefined) {
                    pnotify('Gagal memuat data', json.exception.message || json.exception.Message, 'error');
                    return [];
                }
                return json.data;
            }
        },
        processing: true,
        serverSide: true,
        stateSave: true,
        bAutoWidth: false,
        dom: 'Bfrtip',
        lengthMenu: datatables_menu,
        buttons: [
            {
                extend: "pageLength",
                className: "btn-sm"
            },
            {
                className: "btn-sm btn-primary",
                text: `Buat template`,
                action: function () {
                    bootbox_dialog(
                        `Template name`,
                        `<input class="form-control" name="report_name" placeholder="pdf template name"/>`,
                        `small`,
                        function () {
                            button_loading($('.bootbox-accept'), 'Menyimpan...');
                            let report_name = $('.bootbox-body input[name=report_name]').val();
                            ajax_post(
                                `pdf/create`,
                                {
                                    report_name: report_name
                                },
                                pdf_table,
                                function (result) {
                                    pdf_table.ajax.reload();

                                    let pdf = result.pdf;
                                    pnotify(`Template created`, `New template ${report_name} - ${pdf.paper} ${pdf.orientation} successfully created!`, 'success');
                                    bootbox.hideAll();
                                },
                                function (xhr, error) {
                                    button_reset($('.bootbox-accept'));
                                    ajax_error(`Template error`, xhr, error);
                                }
                            );
                            return false;
                        }
                    );
                }
            },
        ],
        language: datatables_config,
        columns: [
            row_name(2),
            {data: 7, render: (value) => value
                ? `<span class="row-tag">${row_text(value.indexOf('[') === -1 ? value : 'Ukuran khusus')}</span>`
                : row_empty('Belum diisi')},
            {data: 8, className: 'row-nowrap', render: (value) => value === 'landscape'
                ? '<i class="row-page is-landscape" aria-hidden="true"></i> Mendatar'
                : '<i class="row-page" aria-hidden="true"></i> Tegak'},
            row_actions((id) => [
                row_link(`pdf/html/${id}`, 'fa-pencil', 'Desainer'),
                row_link(`pdf/update/${id}`, 'fa-cog', 'Pengaturan'),
                row_link(`pdf/timeline/${id}`, 'fa-history', 'Riwayat')
            ])
        ]
    });

    let word_table = $('#word-table').DataTable({
        ajax: {
            type: "POST",
            dataType: "json",
            responsive: true,
            url: "word/table",
            data: table_order,
            error: datatables_error('#word-table'),
            dataSrc: function (json) {
                if (json.exception !== undefined) {
                    pnotify('Gagal memuat data', json.exception.message || json.exception.Message, 'error');
                    return [];
                }
                return json.data;
            }
        },
        processing: true,
        serverSide: true,
        stateSave: true,
        bAutoWidth: false,
        dom: 'Bfrtip',
        lengthMenu: datatables_menu,
        buttons: [
            {
                extend: "pageLength",
                className: "btn-sm"
            },
            {
                className: "btn-sm btn-primary",
                text: `Buat template`,
                action: function () {
                    bootbox_dialog(
                        `Template name`,
                        `<input class="form-control" name="word_name" placeholder="word template name"/>`,
                        `small`,
                        function () {
                            button_loading($('.bootbox-accept'), 'Menyimpan...');
                            let word_name = $('.bootbox-body input[name=word_name]').val();
                            ajax_post(
                                `word/create`,
                                {
                                    word_name: word_name
                                },
                                word_table,
                                function (result) {
                                    word_table.ajax.reload();

                                    let word = result.word;
                                    pnotify(`Template created`, `New .docx template ${word_name} successfully created!`, 'success');
                                    bootbox.hideAll();
                                },
                                function (xhr, error) {
                                    button_reset($('.bootbox-accept'));
                                    ajax_error(`Template error`, xhr, error);
                                }
                            );
                            return false;
                        }
                    );
                }
            },
        ],
        language: datatables_config,
        columns: [
            row_name(2),
            row_actions((id) => [
                row_link(`word/update/${id}`, 'fa-cog', 'Pengaturan'),
                row_link(`word/timeline/${id}`, 'fa-history', 'Riwayat')
            ])
        ]
    });

    let excel_table = $('#excel-table').DataTable({
        ajax: {
            type: "POST",
            dataType: "json",
            responsive: true,
            url: "excel/table",
            data: table_order,
            error: datatables_error('#excel-table'),
            dataSrc: function (json) {
                if (json.exception !== undefined) {
                    pnotify('Gagal memuat data', json.exception.message || json.exception.Message, 'error');
                    return [];
                }
                return json.data;
            }
        },
        processing: true,
        serverSide: true,
        stateSave: true,
        bAutoWidth: false,
        dom: 'Bfrtip',
        lengthMenu: datatables_menu,
        buttons: [
            {
                extend: "pageLength",
                className: "btn-sm"
            },
            {
                className: "btn-sm btn-primary",
                text: `Buat template`,
                action: function () {
                    bootbox_dialog(
                        `Template name`,
                        `<input class="form-control" name="report_name" placeholder="excel template name"/>`,
                        `small`,
                        function () {
                            button_loading($('.bootbox-accept'), 'Menyimpan...');
                            let report_name = $('.bootbox-body input[name=report_name]').val();
                            ajax_post(
                                `excel/create`,
                                {
                                    excel_name: report_name
                                },
                                excel_table,
                                function (result) {
                                    excel_table.ajax.reload();

                                    let excel = result.excel;
                                    pnotify(`Template created`, `New template ${report_name} successfully created!`, 'success');
                                    bootbox.hideAll();
                                },
                                function (xhr, error) {
                                    button_reset($('.bootbox-accept'));
                                    ajax_error(`Template error`, xhr, error);
                                }
                            );
                            return false;
                        }
                    );
                }
            },
        ],
        language: datatables_config,
        columns: [
            row_name(2),
            row_method(5),
            row_actions((id) => [
                row_link(`excel/update/${id}`, 'fa-cog', 'Pengaturan'),
                row_link(`excel/timeline/${id}`, 'fa-history', 'Riwayat')
            ])
        ]
    });

    let image_table = $('#image-table').DataTable({
        ajax: {
            type: "POST",
            dataType: "json",
            responsive: true,
            url: "images/table",
            data: table_order,
            error: datatables_error('#image-table'),
            dataSrc: function (json) {
                if (json.exception !== undefined) {
                    pnotify('Gagal memuat data', json.exception.message || json.exception.Message, 'error');
                    return [];
                }
                return json.data;
            }
        },
        processing: true,
        serverSide: true,
        stateSave: true,
        bAutoWidth: false,
        dom: 'Bfrtip',
        lengthMenu: datatables_menu,
        buttons: [
            {
                extend: "pageLength",
                className: "btn-sm"
            },
            {
                className: "btn-sm btn-primary",
                text: `Buat template`,
                action: function () {
                    bootbox_dialog(
                        `Template name`,
                        `<input class="form-control" name="report_name" placeholder="image template name"/>`,
                        `small`,
                        function () {
                            button_loading($('.bootbox-accept'), 'Menyimpan...');
                            let report_name = $('.bootbox-body input[name=report_name]').val();
                            ajax_post(
                                `images/create`,
                                {
                                    image_name: report_name,
                                    request_type: "POST",
                                    request_url: ""
                                },
                                image_table,
                                function (result) {
                                    image_table.ajax.reload();

                                    let images = result.images;
                                    pnotify(`Template created`, `New template ${report_name} successfully created!`, 'success');
                                    bootbox.hideAll();
                                },
                                function (xhr, error) {
                                    button_reset($('.bootbox-accept'));
                                    ajax_error(`Template error`, xhr, error);
                                }
                            );
                            return false;
                        }
                    );
                }
            },
        ],
        language: datatables_config,
        columns: [
            row_name(2),
            {data: 3, render: (value) => row_text(value) || row_empty('Belum diunggah')},
            row_method(10),
            //data: x, y, x2, y2, width, height
            {data: 8, render: function (value, type, data) {
                let size = [parseInt(data[8]), parseInt(data[9])];
                if (!(size[0] > 0 && size[1] > 0)) {
                    return row_empty('Belum ditandai');
                }
                return `${size[0]} × ${size[1]} px<small>dari kiri ${parseInt(data[4])}, atas ${parseInt(data[5])}</small>`;
            }},
            row_actions((id) => [
                row_link(`images/update/${id}`, 'fa-cog', 'Pengaturan'),
                row_link(`images/timeline/${id}`, 'fa-history', 'Riwayat')
            ])
        ]
    });

    let var_table = $('#var-table').DataTable({
        ajax: {
            type: "POST",
            dataType: "json",
            responsive: true,
            url: "constanta/table",
            data: table_order,
            error: datatables_error('#var-table'),
            dataSrc: function (json) {
                if (json.exception !== undefined) {
                    pnotify('Gagal memuat data', json.exception.message || json.exception.Message, 'error');
                    return [];
                }
                return json.data;
            }
        },
        processing: true,
        serverSide: true,
        stateSave: true,
        bAutoWidth: false,
        dom: 'Bfrtip',
        lengthMenu: datatables_menu,
        buttons: [
            {
                extend: "pageLength",
                className: "btn-sm"
            },
            {
                className: "btn-sm btn-primary",
                text: `Buat variabel`,
                action: function () {
                    bootbox_dialog(
                        `Create new variable`,
                        `<div class="form">
                            <div class="form-group">
                                <input class="form-control" name="variable_key" placeholder="Key"/>
                            </div>
                            <div class="form-group">
                                <input class="form-control" name="variable_name" placeholder="Val"/>
                            </div>
                        </div>`,
                        `small`,
                        function () {
                            button_loading($('.bootbox-accept'), 'Menyimpan...');
                            let variable_key = $('.bootbox-body input[name=variable_key]').val();
                            let variable_name = $('.bootbox-body input[name=variable_name]').val();
                            ajax_post(
                                `constanta/create`,
                                {
                                    unique_key: variable_key,
                                    constanta_val: variable_name
                                },
                                var_table,
                                function (result) {
                                    var_table.ajax.reload();

                                    let constanta = result.constanta;
                                    pnotify(`Template created`, `New variable ${variable_key} successfully created!`, 'success');
                                    bootbox.hideAll();
                                },
                                function (xhr, error) {
                                    button_reset($('.bootbox-accept'));
                                    ajax_error(`Template error`, xhr, error);
                                }
                            );
                            return false;
                        }
                    );
                }
            },
        ],
        language: datatables_config,
        columns: [
            {data: 2, render: (value) => `<code>${row_text(value)}</code>`},
            {data: 3, render: (value, type, data) => `<textarea name="val" class="form-control" rows="1" aria-label="Nilai ${row_text(data[2])}">${row_text(value)}</textarea>`},
            row_actions((id, data) => [
                `<button type="button" class="btn btn-primary btn-xs btn-update-variable" data-id="${id}" data-key="${row_text(data[2])}"><i class="fa fa-check" aria-hidden="true"></i> Simpan</button>`
            ])
        ],
        fnDrawCallback: function () {
            $('.btn-update-variable').on('click', function () {
                let btn = $(this);
                let id = btn.attr('data-id');
                let variable_key = btn.attr('data-key');
                let variable_name = btn.closest('tr').find('textarea').val();
                button_loading(btn, 'Menyimpan...');
                ajax_post(
                    `constanta/${id}/update`,
                    {
                        unique_key: variable_key,
                        constanta_val: variable_name
                    },
                    var_table,
                    function (result) {
                        button_reset(btn);
                        pnotify(`Variable updated`, `Variable ${variable_key} successfully updated!`, 'success');
                    },
                    function (xhr, error) {
                        button_reset(btn);
                        ajax_error(`Template error`, xhr, error);
                    }
                );
            });
        }
    });

    let digitalsign_table = $('#digitalsign-table').DataTable({
        ajax: {
            type: "POST",
            dataType: "json",
            responsive: true,
            url: "digital_sign_users/table",
            data: table_order,
            error: datatables_error('#digitalsign-table'),
            dataSrc: function (json) {
                if (json.exception !== undefined) {
                    pnotify('Gagal memuat data', json.exception.message || json.exception.Message, 'error');
                    return [];
                }
                return json.data;
            }
        },
        processing: true,
        serverSide: true,
        stateSave: true,
        bAutoWidth: false,
        dom: 'Bfrtip',
        lengthMenu: datatables_menu,
        buttons: [
            {
                extend: "pageLength",
                className: "btn-sm"
            },
            {
                className: "btn-sm btn-primary",
                text: `Tambah penandatangan`,
                action: function () {
                    bootbox_dialog(
                        `Create new digital sign user`,
                        `<div class="form">
                                <div class="form-group">
                                    <input class="form-control" name="name" placeholder="Name"/>
                                </div>
                                <div class="form-group">
                                    <input class="form-control" name="email" placeholder="Email"/>
                                </div>
                            </div>
                        </div>`,
                        `small`,
                        function () {
                            button_loading($('.bootbox-accept'), 'Menyimpan...');
                            let name = $('.bootbox-body input[name=name]').val();
                            let email = $('.bootbox-body input[name=email]').val();
                            ajax_post(
                                `digital_sign_users/create`,
                                {
                                    name: name,
                                    email: email
                                },
                                digitalsign_table,
                                function (result) {
                                    digitalsign_table.ajax.reload();

                                    let digital_sign_users = result.digital_sign_users;
                                    pnotify(`Template created`, `New sign user ${name} successfully created!`, 'success');
                                    bootbox.hideAll();
                                },
                                function (xhr, error) {
                                    button_reset($('.bootbox-accept'));
                                    ajax_error(`Template error`, xhr, error);
                                }
                            );
                            return false;
                        }
                    );
                }
            },
        ],
        language: datatables_config,
        columns: [
            {data: 2, render: (value, type, data) => `<b>${row_text(value)}</b><small>${row_text(data[4])}</small>`},
            {data: 5, render: (value) => `<span class="row-tag">${value === 'ORGANIZATION' ? 'Organisasi' : 'Individu'}</span>`},
            {data: 14, render: function (value, type, data) {
                let filled = [data[14], data[16], data[15]].filter((item) => item && item !== '-').map(row_text);
                if (filled.length === 0) {
                    return row_empty('Belum diisi');
                }
                return filled[0] + (filled.length > 1 ? `<small>${filled.slice(1).join(', ')}</small>` : '');
            }},
            row_actions((id) => [
                row_link(`digitalsigns/users/${id}`, 'fa-user', 'Data diri'),
                row_link(`digitalsigns/timeline/${id}`, 'fa-history', 'Riwayat')
            ])
        ]
    });

    let mail_table = $('#mail-table').DataTable({
        ajax: {
            type: "POST",
            dataType: "json",
            responsive: true,
            url: "mail/table",
            data: table_order,
            error: datatables_error('#mail-table'),
            dataSrc: function (json) {
                if (json.exception !== undefined) {
                    pnotify('Gagal memuat data', json.exception.message || json.exception.Message, 'error');
                    return [];
                }
                return json.data;
            }
        },
        processing: true,
        serverSide: true,
        stateSave: true,
        bAutoWidth: false,
        dom: 'Bfrtip',
        lengthMenu: datatables_menu,
        buttons: [
            {
                extend: "pageLength",
                className: "btn-sm"
            },
            {
                className: "btn-sm btn-primary",
                text: `Buat template`,
                action: function () {
                    bootbox_dialog(
                        `Create new email`,
                        `<div class="form">
                            <div class="form-group">
                                <input class="form-control" name="mail_name" placeholder="Nama Email"/>
                            </div>
                            <div class="form-group">
                                <input class="form-control" name="mail_address" placeholder="xxx@gmail.com"/>
                            </div>
                        </div>`,
                        `small`,
                        function () {
                            button_loading($('.bootbox-accept'), 'Menyimpan...');
                            let mail_name = $('.bootbox-body input[name=mail_name]').val();
                            let mail_address = $('.bootbox-body input[name=mail_address]').val();
                            ajax_post(
                                `mail/create`,
                                {
                                    mail_name: mail_name,
                                    mail_address: mail_address
                                },
                                mail_table,
                                function (result) {
                                    mail_table.ajax.reload();

                                    let constanta = result.constanta;
                                    pnotify(`Template created`, `New mail "${mail_name}" successfully created!`, 'success');
                                    bootbox.hideAll();
                                },
                                function (xhr, error) {
                                    button_reset($('.bootbox-accept'));
                                    ajax_error(`Template error`, xhr, error);
                                }
                            );
                            return false;
                        }
                    );
                }
            },
        ],
        language: datatables_config,
        columns: [
            row_name(4),
            {data: 5, render: (value) => row_text(value) || row_empty('Belum diisi')},
            {data: 10, render: (value, type, data) => value
                ? `${row_text(value)}<small>port ${row_text(data[11])}</small>`
                : row_empty('Belum diisi')},
            row_actions((id) => [
                row_link(`mail/update/${id}`, 'fa-cog', 'Pengaturan'),
                row_link(`mail/timeline/${id}`, 'fa-history', 'Riwayat'),
                `<button type="button" class="btn btn-default btn-xs send_mail_test" data-id="${id}"><i class="fa fa-paper-plane" aria-hidden="true"></i> Kirim tes</button>`
            ])
        ],
        fnDrawCallback: function () {
            $('.send_mail_test').on('click', function () {
                let id = $(this).attr('data-id');
                let test_form = `<div class="form-group">
                    <input type="text" class="form-control" name="email" placeholder="Email Tujuan" value="">
                </div>`;

                let send_action = function () {
                    let mail = $('.bootbox-body input[name=email]').val();
                    let payload = {
                        mail: mail
                    };
                    button_loading($('.bootbox-accept'), 'Mengirim...');
                    ajax_post(
                        `mail/sendtest/${id}`,
                        payload,
                        null,
                        function (data) {
                            button_reset($('.bootbox-accept'));
                            if (data.IsSuccess) {
                                pnotify("Test Send Mail", data.Message, 'success');
                                bootbox.hideAll();
                            } else {
                                pnotify("Test Send Mail", data.ErrorMessage || data.Message, 'error');
                            }
                        },
                        function (xhr, error) {
                            button_reset($('.bootbox-accept'));
                            ajax_error("Test Send Mail", xhr, error);
                        }
                    );
                    return false;
                }
                bootbox_dialog(`Testing Kirim Email`, test_form, `medium`, send_action);

            });
        }
    });

    $(document).on('click', '.btn-digitalsign-history', function (e) {
        e.preventDefault();

        let id = $(this).attr('data-id');

        let dial = bootbox.dialog({
            title: 'Histori Digital Sign',
            message: digitalsigns_forms,
            size: 'large',
        });
        dial.init(function () {

        });
    });

    $(document).on('click', '.btn-digitalsign-users', function (e) {
        e.preventDefault();

        let id = $(this).attr('data-id');

        let dial = bootbox.dialog({
            title: 'Data Detail Penandatangan',
            message: digitalsigns_forms,
            size: 'large',
        });
        dial.init(function () {

        });
    });

});
