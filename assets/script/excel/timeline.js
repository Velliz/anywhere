$(function() {

    let id_excel = $('input[name=id]').val();
    let api_key = $('input[name=api_key]').val();

    let timeline_card = $('.timeline-card').html();
    if (timeline_card !== undefined) {
        $('.timeline-card').remove();
    }

    let dates = $('input[name="dates"]').daterangepicker({
        locale: {
            'format': 'DD/MM/YYYY'
        }
    });

    $('.timeline-view').html(state_box('empty', 'Pilih rentang tanggal untuk menampilkan riwayat.'));

    dates.on('apply.daterangepicker', function (ev, picker) {
        $('.timeline-view').html(state_box('loading', 'Memuat riwayat...'));
        ajax_post(
            `log_excel/search`,
            {
                range: dates.val(),
                excel_id: id_excel
            },
            null,
            function (result) {
                let log_excel = result.log_excel;

                $('.timeline-view').html(``);
                $.each(log_excel, function (key, val) {
                    let templates = $.parseHTML(timeline_card);
                    $('.timeline-sequence', templates).html(val.id);
                    $('.timeline-sent_at', templates).html(val.sent_at);
                    $('.timeline-processing_time', templates).html(val.processing_time);
                    $('.timeline-preview', templates).html(`
                        <a href="excel/timeline/${val.id}/${api_key}/${id_excel}" class="btn btn-success">Download .xlsx</a>
                    `);

                    $('.timeline-view').append(templates);
                });

                if (log_excel.length === 0) {
                    $('.timeline-view').html(state_box('empty', 'Tidak ada data pada rentang tanggal ini.'));
                }

            },
            function (xhr, error) {
                $('.timeline-view').html(state_box('error', ajax_message(xhr, error), function () {
                    dates.trigger('apply.daterangepicker');
                }));
            }
        );
    });

});
