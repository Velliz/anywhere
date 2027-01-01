$(function () {

    $('.guest-menu').show();

    ajax_get(
        `users/data`,
        null,
        function (result) {
            let status = result.status;
            if (status === 'success') {
                location.replace('/beranda');
            }
        },
        function (xhr, result) {
            if (is_session_error(xhr)) {
                localStorage.clear();
            }
        },
    );

    //landing demo: fill the sample invoice from the edited json
    let status = $('#demo-status');
    let status_text = status.text();

    function mark(value) {
        return $('<mark>').text(typeof value === 'number' ? value.toLocaleString('id-ID') : value);
    }

    $('#demo-json').on('input', function () {
        let data;
        try {
            data = JSON.parse($(this).val());
        } catch (e) {
            data = null;
        }
        if (data === null || typeof data !== 'object') {
            status.addClass('is-error').text('JSON belum valid. Periksa tanda kutip, koma, dan kurung.');
            return;
        }
        status.removeClass('is-error').text(status_text);

        $('.demo-nomor').text(data.nomor === undefined ? '' : data.nomor);
        $('.demo-pelanggan').text(data.pelanggan === undefined ? '' : data.pelanggan);
        let rows = $('.demo-barang').empty();
        $.each(Array.isArray(data.barang) ? data.barang : [], function (key, item) {
            item = item || {};
            rows.append($('<tr>').append(
                $('<td>').append(mark(item.nama)),
                $('<td>').append(mark(item.jumlah)),
                $('<td>').append(mark(item.harga))
            ));
        });
    });

});
