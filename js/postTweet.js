'use strict';

(function ($) {
    const MAX_TWEET_LENGTH = 140;

    $(document).on('click', '.btnPostTweet', function () {
        const $button = $(this);
        const $wrap = $button.closest('.tweetInputWrap');
        const $input = $wrap.find('.tweetInput');
        const tweet = ($input.val() || '').trim();
        const replyTo = parseInt($wrap.attr('data-reply-to'), 10) || 0;
        const length = Array.from(tweet).length;

        if (length === 0) {
            window.showToast('ツイート内容を入力してください。', 'error');
            return;
        }
        if (length > MAX_TWEET_LENGTH) {
            window.showToast('ツイートは' + MAX_TWEET_LENGTH + '文字以内で入力してください。', 'error');
            return;
        }

        $button.prop('disabled', true);
        $.ajax({
            url: 'ajax/postTweet',
            type: 'POST',
            data: {
                tweet: tweet,
                reply_to: replyTo
            }
        }).done(function (response) {
            if (!response.ok) {
                window.showToast(response.message, 'error');
                return;
            }
            $input.val('').trigger('input');
            const $list = $('.tweetList').first();
            $list.find('.emptyTweets').remove();
            $(response.data.html).prependTo($list).hide().fadeIn(500);
            window.showToast(response.message || 'ツイートしました。');
        }).always(function () {
            $button.prop('disabled', false);
        });
    });
})(jQuery);
