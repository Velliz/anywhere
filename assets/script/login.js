$(function () {
    let username = $('input[name=username]');
    let password = $('input[name=password]');
    let login_submit = $('.login-submit');
    let box = $('.ajax-login-error');

    $('.guest-menu').show();

    $('.login-form').on('submit', function (e) {
        e.preventDefault();
        if (login_submit.prop('disabled')) {
            return;
        }
        if (username.val().length === 0) {
            form_message(box, 'danger', 'Isi nama pengguna Anda.', username);
            return;
        }
        if (password.val().length === 0) {
            form_message(box, 'danger', 'Isi kata sandi Anda.', password);
            return;
        }

        form_message_clear(box);
        button_loading(login_submit, 'Memproses...');
        ajax_post(
            `users/login`,
            {
                username: username.val(),
                password: password.val(),
            },
            null,
            function (response) {
                let status = response.status;
                let message = response.message;
                let data = response.data;

                if (status === 'success') {
                    //the button stays busy until the dashboard opens
                    form_message(box, 'success', message);

                    localStorage.setItem('bearer', data.bearer);
                    location.replace('/beranda');
                    return;
                }

                button_reset(login_submit);
                form_message(box, 'danger', message);
            },
            function (xhr, error) {
                button_reset(login_submit);
                form_message(box, 'danger', ajax_message(xhr, error));
            },
        );
    });
});
