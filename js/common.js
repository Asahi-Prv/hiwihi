'use strict';

(function ($) {
    const csrfToken = $('meta[name="csrf-token"]').attr('content') || '';

    $.ajaxSetup({
        dataType: 'json',
        headers: {
            'X-CSRF-Token': csrfToken,
            'X-Requested-With': 'XMLHttpRequest'
        }
    });

    window.showToast = function (message, type) {
        if (!message) {
            return;
        }
        let $container = $('.toastContainer');
        if ($container.length === 0) {
            $container = $('<div class="toastContainer" aria-live="polite"></div>').appendTo('body');
        }
        const $toast = $('<div class="toast"></div>')
            .addClass(type === 'error' ? 'toast-error' : 'toast-success')
            .text(message)
            .appendTo($container);
        window.setTimeout(function () {
            $toast.fadeOut(300, function () {
                $(this).remove();
            });
        }, 3500);
    };

    $(document).ajaxError(function (event, xhr) {
        if (xhr.status === 401) {
            window.location.href = 'login';
            return;
        }
        const response = xhr.responseJSON;
        const message = response && response.message
            ? response.message
            : '通信に失敗しました。時間をおいて再度お試しください。';
        window.showToast(message, 'error');
    });

    $(document).on('input', '.tweetInput', function () {
        const $input = $(this);
        const max = parseInt($input.attr('maxlength'), 10) || 140;
        const length = Array.from($input.val() || '').length;
        const $counter = $input.closest('.tweetInputWrap').find('.tweetLength');
        $counter.text(length + ' / ' + max);
        $counter.toggleClass('over', length > max);
    });

    $(function () {
        $('.tweetInput').trigger('input');
    });
})(jQuery);
