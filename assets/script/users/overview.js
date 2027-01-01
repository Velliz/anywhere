//dashboard sidebar and the overview numbers
$(function () {
    const services = [
        {key: 'pdf', name: 'PDF', icon: 'fa-file-pdf-o'},
        {key: 'excel', name: 'Spreadsheet', icon: 'fa-file-excel-o'},
        {key: 'word', name: 'Word', icon: 'fa-file-word-o'},
        {key: 'mail', name: 'Email', icon: 'fa-envelope-o'},
        {key: 'images', name: 'Gambar', icon: 'fa-picture-o'}
    ];
    const nav = $('.console-nav');
    const chart = $('.overview-chart');
    let loading = false;
    let loaded = false;

    function number(value) {
        return Number(value).toLocaleString('id-ID');
    }

    function day_label(date, options) {
        return new Date(`${date}T00:00:00`).toLocaleDateString('id-ID', options || {day: 'numeric', month: 'short'});
    }

    function day_total(day) {
        return services.reduce((sum, service) => sum + day[service.key], 0);
    }

    function put(name, text) {
        $(`[data-value=${name}]`).text(text);
    }

    //a round axis top that splits into whole halves
    function axis_top(max) {
        let step = Math.pow(10, Math.floor(Math.log10(Math.max(max, 1))));
        let top = [1, 2, 4, 6, 8, 10].map((n) => n * step).find((n) => n >= max);
        return Math.max(top, 2);
    }

    function draw_chart(days) {
        chart.empty();
        let totals = days.map(day_total);
        let max = Math.max(...totals);
        if (max === 0) {
            chart.removeAttr('tabindex').append(state_box('empty', 'Belum ada pemanggilan API dalam 30 hari terakhir.'));
            return;
        }
        chart.attr('tabindex', 0);

        let top = axis_top(max);
        let plot = $('<div class="overview-plot">');
        [top, top / 2, 0].forEach(function (tick) {
            $('<div class="overview-grid">').css('bottom', `${tick / top * 100}%`).append($('<span>').text(number(tick))).appendTo(plot);
        });
        let columns = $('<div class="overview-columns">').appendTo(plot);
        days.forEach(function (day, index) {
            $('<div class="overview-column">').attr('data-index', index)
                .append($('<span>').css('height', `${totals[index] / top * 100}%`))
                .appendTo(columns);
        });
        let tip = $('<div class="overview-tip" aria-hidden="true">').hide().appendTo(plot);
        let axis = $('<div class="overview-axis">');
        [0, 15, 29].forEach((index) => axis.append($('<span>').text(day_label(days[index].date))));
        chart.append(plot, axis);

        let current = -1;

        function show(index) {
            let day = days[index];
            current = index;
            columns.children().removeClass('is-active').eq(index).addClass('is-active');
            let date = day_label(day.date, {weekday: 'long', day: 'numeric', month: 'long'});
            tip.empty().append($('<strong>').text(number(totals[index])), $('<div>').text(date));
            let used = services.filter((service) => day[service.key] > 0);
            used.forEach(function (service) {
                $('<div class="overview-tip-row">').addClass(`service-${service.key}`)
                    .append('<i>', $('<b>').text(number(day[service.key])), $('<span>').text(service.name)).appendTo(tip);
            });
            tip.show();
            let column = columns.children().eq(index);
            let center = column.position().left + columns.position().left + column.outerWidth() / 2;
            let limit = plot.width() - tip.outerWidth();
            tip.css('left', Math.max(0, Math.min(limit, center - tip.outerWidth() / 2)));
            return `${date}: ${number(totals[index])}` + used.map((service) => `, ${service.name} ${number(day[service.key])}`).join('');
        }

        function hide() {
            current = -1;
            tip.hide();
            columns.children().removeClass('is-active');
        }

        columns.on('pointerenter pointerdown', '.overview-column', function () {
            show(Number($(this).attr('data-index')));
        });
        plot.on('pointerleave', hide);
        chart.off('.overview').on('blur.overview', hide).on('keydown.overview', function (e) {
            let step = {ArrowLeft: -1, ArrowRight: 1}[e.key];
            if (e.key === 'Escape') {
                hide();
            }
            if (step === undefined) {
                return;
            }
            e.preventDefault();
            let next = current === -1 ? days.length - 1 : current + step;
            put('reading', show(Math.max(0, Math.min(days.length - 1, next))));
        });
    }

    function draw_table(days) {
        let head = $('<tr>').append('<th>Tanggal</th>');
        services.forEach((service) => head.append($('<th class="number">').text(service.name)));
        head.append('<th class="number">Jumlah</th>');
        $('.overview-table thead').empty().append(head);
        let body = $('.overview-table tbody').empty();
        days.slice().reverse().forEach(function (day) {
            let row = $('<tr>').append($('<td>').text(day_label(day.date, {day: 'numeric', month: 'long', year: 'numeric'})));
            services.forEach((service) => row.append($('<td class="number">').text(number(day[service.key]))));
            body.append(row.append($('<td class="number">').text(number(day_total(day)))));
        });
    }

    function draw_services(data) {
        let max = Math.max(1, ...services.map((service) => data.recent[service.key]));
        let body = $('.overview-services tbody').empty();
        services.forEach(function (service) {
            let recent = data.recent[service.key];
            let link = $('<a>').attr({href: nav.find(`[data-panel=${service.key}]`).attr('href'), 'data-panel': service.key})
                .append($('<i class="fa" aria-hidden="true">').addClass(service.icon), document.createTextNode(service.name));
            let bar = $('<div class="overview-bar">')
                .append($('<span>').css('width', `${recent / max * 100}%`).prop('hidden', recent === 0), $('<b>').text(number(recent)));
            $('<tr>').addClass(`service-${service.key}`).append(
                $('<td>').append(link),
                $('<td>').append(bar),
                $('<td class="number">').text(number(data.totals[`log_${service.key}`])),
                $('<td class="number">').text(number(data.totals[service.key]))
            ).appendTo(body);
        });
    }

    function draw(data) {
        let sum = (prefix) => services.reduce((total, service) => total + data.totals[prefix + service.key], 0);
        let recent = services.reduce((total, service) => total + data.recent[service.key], 0);

        put('recent', number(recent));
        if (data.previous === 0) {
            put('delta', 'Tidak ada pemanggilan pada 30 hari sebelumnya');
        } else {
            let change = Math.round((recent - data.previous) / data.previous * 100);
            put('delta', change === 0
                ? `Hampir sama dengan 30 hari sebelumnya (${number(data.previous)})`
                : `${change > 0 ? 'Naik' : 'Turun'} ${number(Math.abs(change))}% dari 30 hari sebelumnya (${number(data.previous)})`);
        }
        put('all', number(sum('log_')));
        put('templates', number(sum('')));
        put('signs', number(data.totals.digital_signs));

        //drawn while visible: the tooltip and columns need real widths
        $('.overview-body').prop('hidden', false);
        draw_chart(data.days);
        draw_table(data.days);
        draw_services(data);
    }

    function load() {
        if (loading) {
            return;
        }
        loading = true;
        let state = $('.overview-state');
        if (!loaded) {
            state.empty().append(state_box('loading', 'Memuat angka pemakaian...'));
        }
        ajax_get(
            'users/overview',
            null,
            function (result) {
                loading = false;
                loaded = true;
                state.empty();
                draw(result.overview);
            },
            function (xhr, error) {
                loading = false;
                if (is_session_error(xhr)) {
                    return; //auth.js sends the user to the login page
                }
                //a failed refresh keeps the numbers that are already there
                if (!loaded) {
                    state.empty().append(state_box('error', ajax_message(xhr, error), load));
                }
            }
        );
    }

    function open_panel() {
        let name = location.hash.slice(1);
        let link = nav.find('a').filter(function () {
            return $(this).attr('data-panel') === name;
        });
        if (link.length === 0) {
            name = 'overview';
            link = nav.find('[data-panel=overview]');
        }
        nav.find('a').removeAttr('aria-current');
        link.attr('aria-current', 'page');
        $('.console-panel').prop('hidden', true);
        $(`#panel-${name}`).prop('hidden', false);
        //on phones the sidebar is a strip that scrolls sideways
        nav.scrollLeft(link[0].offsetLeft - (nav.width() - link.outerWidth()) / 2);
        if (name === 'overview') {
            load();
        }
    }

    $('.console').on('click', 'a[data-panel]', function (e) {
        if (e.ctrlKey || e.metaKey || e.shiftKey) {
            return;
        }
        e.preventDefault();
        location.hash = $(this).attr('data-panel');
        window.scrollTo(0, 0);
    });
    $(window).on('hashchange', open_panel);
    open_panel();
});
