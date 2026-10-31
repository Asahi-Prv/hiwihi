<?php

declare(strict_types=1);

// 部品ファイルの直接アクセスを拒否（.htaccess が無いサーバーでも成立させる）
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * ツイート投稿欄。
 */
function renderTweetInput(?int $replyToID = null, string $placeholder = 'いまなにしてる？'): string
{
    $isReply = $replyToID !== null && $replyToID > 0;
    ob_start();
    ?>
    <div class="tweetInputWrap" data-reply-to="<?php echo $isReply ? $replyToID : 0; ?>">
        <textarea class="tweetInput" rows="4" maxlength="<?php echo TWEET_MAX_LENGTH; ?>"
                  placeholder="<?php echo e($placeholder); ?>"></textarea>
        <div class="tweetInputFooter">
            <span class="tweetLength" aria-live="polite">0 / <?php echo TWEET_MAX_LENGTH; ?></span>
            <button type="button" class="btnColor-bghiwihi btnPostTweet">
                <?php echo $isReply ? '返信する' : 'ついーと！'; ?>
            </button>
        </div>
    </div>
    <?php
    return (string) ob_get_clean();
}
