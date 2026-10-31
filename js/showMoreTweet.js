'use strict';

(function ($) {
    $(document).on('click', '.showMoreTweet', function () {
        const $button = $(this);
        const limit = parseInt($button.attr('data-limit'), 10) || 10;
        let offset = parseInt($button.attr('data-offset'), 10) || 0;
        const userID = parseInt($button.attr('data-user-id'), 10) || 0;
        const filter = $button.attr('data-filter') || 'all';

        $button.prop('disabled', true);
        $.ajax({
            url: 'ajax/showMoreTweet',
            type: 'POST',
            data: {
                limit: limit,
                offset: offset,
                user_id: userID,
                filter: filter
            }
        }).done(function (response) {
            if (!response.ok) {
                window.showToast(response.message, 'error');
                return;
            }

            const data = response.data;
            if (data.html) {
                const $list = $('.tweetList').first();
                $list.find('.emptyTweets').remove();
                $list.append(data.html).hide().fadeIn(500);
            }

            offset = data.nextOffset;
            $button.attr('data-offset', offset);
            if (!data.hasMore) {
                $button.hide();
            }
        }).always(function () {
            $button.prop('disabled', false);
        });
    });
})(jQuery);
