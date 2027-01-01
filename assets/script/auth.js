//auth check process
$(function () {

    //pages marked data-public are open to guests, who get the guest menu
    let is_public = $('[data-public]').length > 0;
    if (is_public && !localStorage.getItem('bearer')) {
        $('.guest-menu').show();
        return;
    }

    ajax_get(
        `users/data`,
        null,
        function (result) {
            let status = result.status;
            let message = result.message;
            let data = result.data;

            $('.auth-menu').show();

            //fill user data
            $('.auth-username').html(data.user.email);
            $('.auth-name').html(data.user.name);
            $('.auth-status').html(data.user.status.status);
            $('.auth-limitations').html(data.user.status.limitations);
            $('.auth-api_key').text(data.user.api_key);

            //pages read the api_key from the session instead of the server markup
            let storedKey = localStorage.getItem('api_key');
            localStorage.setItem('api_key', data.user.api_key);
            if (storedKey !== data.user.api_key && $('input[name=api_key]').length > 0) {
                location.reload();
            }
        },
        function (xhr, result) {
            if (is_session_error(xhr) && is_public) {
                localStorage.clear();
                $('.guest-menu').show();
                return;
            }
            if (is_session_error(xhr)) {
                session_expired();
                return;
            }
            //offline or server trouble: keep the session, the login may still be valid
            $('.auth-menu').show();
            $('.auth-username, .auth-name, .auth-status, .auth-limitations').text('-');
            ajax_error('Gagal memuat data akun', xhr, result);
        },
    );

});

