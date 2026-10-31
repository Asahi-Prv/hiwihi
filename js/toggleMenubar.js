'use strict';

(function ($) {
    $(function () {
        $('.menubar').on('click', function () {
            const $button = $(this);
            const expanded = $button.attr('aria-expanded') === 'true';
            $button.attr('aria-expanded', expanded ? 'false' : 'true');
            $('.nav').slideToggle('fast');
        });
    });
})(jQuery);
