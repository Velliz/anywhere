//mark the section being read in a page's table of contents
$(function () {
    let links = $('.doc-toc a').filter(function () {
        return this.hash && document.getElementById(this.hash.slice(1));
    });

    function update() {
        let current = links.first();
        links.each(function () {
            if (document.getElementById(this.hash.slice(1)).getBoundingClientRect().top <= 120) {
                current = $(this);
            }
        });
        //short last sections can never reach the top
        if (window.scrollY > 0 && window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2) {
            current = links.last();
        }
        links.removeAttr('aria-current');
        current.attr('aria-current', 'true');
    }

    $(window).on('scroll resize', update);
    update();
});
