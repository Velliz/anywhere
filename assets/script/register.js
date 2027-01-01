$(function () {
    let username = $('input[name=username]');
    let name = $('input[name=name]');
    let email = $('input[name=email]');
    let password = $('input[name=password]');
    let repeat_password = $('input[name=repeat_password]');
    let register_submit = $('.register-submit');
    let box = $('.ajax-register');

    $('.guest-menu').show();

    //first field that needs attention, in the order shown
    function find_problem() {
        if (name.val().trim().length < 3) {
            return ['Nama lengkap minimal 3 karakter.', name];
        }
        if (!/^\S+@\S+\.\S+$/.test(email.val().trim())) {
            return ['Isi alamat email yang valid, misalnya nama@contoh.com.', email];
        }
        //same rule as the server
        if (!/^[A-Za-z0-9_.-]{3,64}$/.test(username.val().trim())) {
            return ['Nama pengguna minimal 3 karakter, hanya huruf, angka, titik, strip, atau garis bawah.', username];
        }
        if (password.val().length < 8) {
            return ['Kata sandi minimal 8 karakter.', password];
        }
        if (password.val() !== repeat_password.val()) {
            return ['Kedua kata sandi tidak sama.', repeat_password];
        }
        return null;
    }

    $('.register-form').on('submit', function (e) {
        e.preventDefault();
        if (register_submit.prop('disabled')) {
            return;
        }
        let problem = find_problem();
        if (problem !== null) {
            form_message(box, 'danger', problem[0], problem[1]);
            return;
        }

        form_message_clear(box);
        button_loading(register_submit, 'Memproses...');
        ajax_post(
            `users/create`,
            {
                username: username.val(),
                name: name.val(),
                email: email.val(),
                password: password.val(),
            },
            null,
            function (result) {
                flash('Akun berhasil dibuat', `Silakan masuk dengan nama pengguna ${result.users.username}.`, 'success');
                location.replace('/login');
            },
            function (xhr, error) {
                button_reset(register_submit);
                form_message(box, 'danger', ajax_message(xhr, error));
            }
        );
    });
});
