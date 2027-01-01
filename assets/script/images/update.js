$(document).ready(function () {

    let image_id = $('input[name=id]').val();
    let api_key = $('input[name=api_key]').val();

    let placeholder_file = $('input[name=placeholderfile]');
    let placeholder_holder = $('.placeholder_holder');

    let sample_file = $('input[name=samplefile]');
    let sample_holder = $('.sample_holder');

    let imagename;
    let requesttype;
    let requesturl;

    let x;
    let y;
    let x2;
    let y2;
    let w;
    let h;

    function upload_image(input, type) {
        let filedata = input.prop("files")[0];
        if (filedata === undefined) {
            return;
        }
        let formdata = new FormData();
        formdata.append(`${type}file`, filedata);
        formdata.append('type', type);
        formdata.append('id', image_id);

        ajax_upload(
            'api/placeholder',
            formdata,
            'Mengunggah gambar...',
            function () {
                location.reload();
            },
            function (xhr, error) {
                ajax_error(`Upload error`, xhr, error);
                input.val('');
            }
        );
    }

    page_state('loading');
    ajax_get(
        `images/${image_id}`,
        null,
        function (result) {
            let images = result.images;

            imagename = $('input[name=imagename]').val(images.image_name);
            requesttype = $(`input[name=requesttype][value="${images.request_type}"]`).prop("checked", true);
            requesturl = $('input[name=requesturl]').val(images.request_url);

            x = $('#crop_x').val(images.x);
            y = $('#crop_y').val(images.y);
            x2 = $('#crop_x2').val(images.x2);
            y2 = $('#crop_y2').val(images.y2);
            w = $('#crop_w').val(images.w);
            h = $('#crop_h').val(images.h);

            placeholder_file.change(function (e) {
                e.preventDefault();
                upload_image(placeholder_file, 'placeholder');
            });

            sample_file.change(function (e) {
                e.preventDefault();
                upload_image(sample_file, 'sample');
            });

            $('#imagetarget').Jcrop({
                onSelect: showCoords,
                setSelect: [images.x, images.y, images.x2, images.y2],
                bgColor: 'black',
                bgOpacity: 0.3,
            });

            page_state('ready');
        },
        function (xhr, error) {
            page_state('error', ajax_message(xhr, error));
        });

    let btn_submit = $('button[name=submit]').on('click', function () {
        button_loading(btn_submit, 'Menyimpan...');
        ajax_post(
            `images/${image_id}/update`,
            {
                image_name: imagename.val(),
                request_type: $(`input[name=requesttype]:checked`).val(),
                request_url: requesturl.val(),
                x: x.val(),
                y: y.val(),
                x2: x2.val(),
                y2: y2.val(),
                w: w.val(),
                h: h.val(),
            },
            null,
            function (result) {
                let images = result.images;
                pnotify(`Template updated`, `New template "${images.image_name}" successfully updated!`, 'success');

                button_reset(btn_submit);
            },
            function (xhr, error) {
                ajax_error(`Template error`, xhr, error);

                button_reset(btn_submit);
            }
        );
    });

});

function showCoords(c) {
    $('#crop_x').val(c.x);
    $('#crop_y').val(c.y);
    $('#crop_x2').val(c.x2);
    $('#crop_y2').val(c.y2);
    $('#crop_w').val(c.w);
    $('#crop_h').val(c.h);
}
