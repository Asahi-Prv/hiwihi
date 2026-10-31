'use strict';

(function ($) {
    function setCount($button, count) {
        $button.find('.count').text(count > 0 ? count : '');
    }

    function updateFavoriteButtons(id, active, count) {
        $('.js-favorite[data-id="' + id + '"]').each(function () {
            const $target = $(this);
            $target.toggleClass('active', active);
            $target.attr('aria-pressed', active ? 'true' : 'false');
            setCount($target, count);
        });
    }

    function updateRetweetButtons(id, active, count) {
        $('.js-retweet[data-id="' + id + '"]').each(function () {
            const $target = $(this);
            $target.toggleClass('active', active);
            $target.attr('aria-pressed', active ? 'true' : 'false');
            setCount($target, count);
        });
    }

    $(document).on('click', '.js-favorite', function () {
        const $button = $(this);
        const id = parseInt($button.attr('data-id'), 10) || 0;
        if (id <= 0) {
            return;
        }

        $button.prop('disabled', true);
        $.ajax({
            url: 'ajax/toggleFavorite',
            type: 'POST',
            data: { id: id }
        }).done(function (response) {
            if (!response.ok) {
                window.showToast(response.message, 'error');
                return;
            }
            const data = response.data;
            updateFavoriteButtons(id, data.active, data.count);
            window.showToast(response.message);
        }).always(function () {
            $button.prop('disabled', false);
        });
    });

    $(document).on('click', '.js-retweet', function () {
        const $button = $(this);
        const id = parseInt($button.attr('data-id'), 10) || 0;
        if (id <= 0) {
            return;
        }

        $button.prop('disabled', true);
        $.ajax({
            url: 'ajax/toggleRetweet',
            type: 'POST',
            data: { id: id }
        }).done(function (response) {
            if (!response.ok) {
                window.showToast(response.message, 'error');
                return;
            }
            const data = response.data;
            updateRetweetButtons(id, data.active, data.count);
            window.showToast(response.message);
        }).always(function () {
            $button.prop('disabled', false);
        });
    });

    $(document).on('click', '.js-follow', function () {
        const $button = $(this);
        const userID = parseInt($button.attr('data-user-id'), 10) || 0;
        if (userID <= 0) {
            return;
        }

        $button.prop('disabled', true);
        $.ajax({
            url: 'ajax/follow',
            type: 'POST',
            data: { user_id: userID }
        }).done(function (response) {
            if (!response.ok) {
                window.showToast(response.message, 'error');
                return;
            }
            const data = response.data;
            $button.toggleClass('btnColor-bgWhite', data.active);
            $button.toggleClass('btnColor-bghiwihi', !data.active);
            $button.attr('aria-pressed', data.active ? 'true' : 'false');
            $button.text(data.active ? 'フォロー中' : 'フォローする');

            const $box = $button.closest('.userBox');
            if ($box.length > 0) {
                $box.find('.js-follower-count').text(data.followers);
                $box.find('.js-following-count').text(data.following);
            }
            window.showToast(response.message);
        }).always(function () {
            $button.prop('disabled', false);
        });
    });
})(jQuery);
