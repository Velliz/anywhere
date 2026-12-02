//auth check process
$(function () {

    ajax_get(
        `users/data`,
        null,
        function (result) {
            NProgress.done();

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
            NProgress.done();

            if (result === 'error') {
                localStorage.clear();
                location.replace('/');
            }
        },
    );

});

