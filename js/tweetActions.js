'use strict';

(function ($) {
    let $activeEditor = null;

    function closeEditor($box) {
        if (!$box || $box.length === 0) {
            return;
        }
        $box.find('.tweetEditor').hide();
        $box.find('.tweetText').show();
        $box.find('.tweetContent').css('width', '');
    }

    $(document).on('click', '.js-openSub', function (event) {
        event.stopPropagation();
        const $button = $(this);
        const $menu = $button.next('.subTweetAction');
        $('.subTweetAction').not($menu).hide();
        $menu.toggle();
    });

    $(document).on('click', function (event) {
        if (!$(event.target).closest('.js-openSub').length) {
            $('.subTweetAction').hide();
        }
    });

    $(document).on('click', '.js-delete', function () {
        const $box = $(this).closest('.tweetBox');
        const id = parseInt($box.attr('data-id'), 10) || 0;
        if (id <= 0 || $box.data('deleting') || !window.confirm('このツイートを削除しますか？')) {
            return;
        }
        $box.data('deleting', true);

        $.ajax({
            url: 'ajax/deleteTweet',
            type: 'POST',
            data: { id: id }
        }).done(function (response) {
            if (!response.ok) {
                window.showToast(response.message, 'error');
                return;
            }
            $('.tweetBox[data-id="' + id + '"]').fadeOut(300, function () {
                $(this).remove();
            });
            window.showToast(response.message || '削除しました。');
        }).always(function () {
            $box.data('deleting', false);
        });
    });

    $(document).on('click', '.js-edit', function () {
        const $box = $(this).closest('.tweetBox');
        if ($activeEditor && $activeEditor.get(0) !== $box.get(0)) {
            closeEditor($activeEditor);
        }
        $activeEditor = $box;
        const $textarea = $box.find('.tweetEditorTextarea');
        $textarea.data('originalText', $textarea.val());
        $box.find('.tweetEditor').show();
        $box.find('.tweetText').hide();
        $box.find('.tweetContent').css('width', '100%');
        $('.subTweetAction').hide();
        $textarea.trigger('focus');
    });

    $(document).on('click', '.js-tweetEditComplete', function () {
        const $box = $(this).closest('.tweetBox');
        const id = parseInt($box.attr('data-id'), 10) || 0;
        const $textarea = $box.find('.tweetEditorTextarea');
        const text = ($textarea.val() || '').trim();
        const length = Array.from(text).length;

        if (length === 0 || length > 140) {
            window.showToast('ツイートは1〜140文字で入力してください。', 'error');
            return;
        }

        if ($(this).data('saving')) {
            return;
        }
        const $button = $(this).data('saving', true);
        $.ajax({
            url: 'ajax/editTweet',
            type: 'POST',
            data: { id: id, text: text }
        }).done(function (response) {
            if (!response.ok) {
                window.showToast(response.message, 'error');
                return;
            }
            $('.tweetBox[data-id="' + id + '"]').each(function () {
                const $target = $(this);
                $target.find('.tweetText').text(response.data.text);
                $target.find('.tweetEditorTextarea').val(response.data.text);
            });
            closeEditor($box);
            $activeEditor = null;
            window.showToast(response.message || '編集しました。');
        }).always(function () {
            $button.data('saving', false);
            $button.prop('disabled', false);
        });
    });

    $(document).on('click', '.js-tweetEditCancel', function () {
        const $box = $(this).closest('.tweetBox');
        const $textarea = $box.find('.tweetEditorTextarea');
        $textarea.val($textarea.data('originalText') || '');
        closeEditor($box);
        $activeEditor = null;
    });
})(jQuery);
