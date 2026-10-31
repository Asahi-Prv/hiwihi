<?php

declare(strict_types=1);

// 部品ファイルの直接アクセスを拒否（.htaccess が無いサーバーでも成立させる）
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * ツイート1件を HTML に変換する。
 *
 * @param array<string,mixed> $tweet
 * @param string $context timeline | profile | detail | reply
 */
function renderTweet(array $tweet, int $viewerID, string $context = 'timeline'): string
{
    $tweetID = (int) ($tweet['id'] ?? 0);
    $authorID = (int) ($tweet['user_id'] ?? 0);
    $name = UserTable::displayName($tweet);
    $charID = UserTable::charId($tweet);
    $icon = UserTable::iconUrl($tweet, false);
    $text = isset($tweet['text']) && is_string($tweet['text']) ? $tweet['text'] : '';
    $postTime = isset($tweet['post_time']) ? (string) $tweet['post_time'] : '';
    $replyToID = isset($tweet['replyto_id']) ? (int) $tweet['replyto_id'] : 0;
    $isOwn = $authorID === $viewerID;
    $isRetweet = (bool) ($tweet['is_retweet'] ?? false);
    $retweeterName = isset($tweet['retweeter_name']) ? (string) $tweet['retweeter_name'] : '';
    $retweeterCharID = isset($tweet['retweeter_char_id']) ? (string) $tweet['retweeter_char_id'] : '';
    $favoriteCount = (int) ($tweet['favorite_count'] ?? 0);
    $retweetCount = (int) ($tweet['retweet_count'] ?? 0);
    $replyCount = (int) ($tweet['reply_count'] ?? 0);
    $isFavorited = (bool) ($tweet['is_favorited'] ?? false);
    $isRetweeted = (bool) ($tweet['is_retweeted'] ?? false);

    $classNames = ['tweetBox'];
    if ($context === 'timeline' && !$isOwn) {
        $classNames[] = 'reverse';
    }
    if ($isOwn) {
        $classNames[] = 'ownTweet';
    }
    if ($isRetweet) {
        $classNames[] = 'isRetweet';
    }

    ob_start();
    ?>
    <div class="<?php echo e(implode(' ', $classNames)); ?>"
         data-id="<?php echo $tweetID; ?>"
         data-author-id="<?php echo $authorID; ?>">
        <?php if ($isRetweet && $retweeterCharID !== ''): ?>
            <div class="retweetBanner">
                <i class="fas fa-retweet" aria-hidden="true"></i>
                <a href="user?u=<?php echo e(rawurlencode($retweeterCharID)); ?>">@<?php echo e($retweeterCharID); ?></a>
                さんがリツイート
            </div>
        <?php endif; ?>
        <div class="tweetMain">
            <div class="iconWrap">
                <a href="user?u=<?php echo e(rawurlencode($charID)); ?>">
                    <img class="sq50px" src="<?php echo e($icon); ?>" alt="<?php echo e($name); ?>のアイコン">
                </a>
            </div>
            <div class="tweetContent">
                <?php if ($context === 'detail' && $replyToID > 0): ?>
                    <p class="replyTo">
                        <a href="tweet?id=<?php echo $replyToID; ?>">返信先のツイートを表示</a>
                    </p>
                <?php endif; ?>
                <div class="tweetBody">
                    <div class="tweetText"><?php echo e($text); ?></div>
                    <?php if ($isOwn): ?>
                        <div class="tweetEditor">
                            <textarea class="tweetEditorTextarea" title="ついーと編集" rows="4"
                                      maxlength="<?php echo TWEET_MAX_LENGTH; ?>"><?php echo e($text); ?></textarea>
                            <div class="btn-rr btnColor-bghiwihi tweetEditBtn js-tweetEditComplete">完了</div>
                            <div class="btn-rr btnColor-bgWhite tweetEditBtn js-tweetEditCancel">キャンセル</div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="tweetFooter">
                    <div class="tweetMeta">
                        <a class="name" href="user?u=<?php echo e(rawurlencode($charID)); ?>"><?php echo e($name); ?></a>
                        <a class="charID" href="user?u=<?php echo e(rawurlencode($charID)); ?>">@<?php echo e($charID); ?></a>
                        <a class="time" href="tweet?id=<?php echo $tweetID; ?>">
                            <time datetime="<?php echo e($postTime); ?>"><?php echo e(formatDateTime($postTime)); ?></time>
                        </a>
                        <?php if (IS_DEBUG): ?>
                            <span class="debugTweetID">tID:<?php echo $tweetID; ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="tweetActionWrap">
                        <a class="tweetAction js-reply" href="tweet?id=<?php echo $tweetID; ?>"
                           title="返信" aria-label="返信">
                            <i class="fas fa-reply" aria-hidden="true"></i>
                            <span class="count"><?php echo $replyCount > 0 ? $replyCount : ''; ?></span>
                        </a>
                        <button type="button"
                                class="tweetAction js-retweet <?php echo $isRetweeted ? 'active' : ''; ?>"
                                data-id="<?php echo $tweetID; ?>"
                                aria-pressed="<?php echo $isRetweeted ? 'true' : 'false'; ?>"
                                title="リツイート">
                            <i class="fas fa-retweet" aria-hidden="true"></i>
                            <span class="count"><?php echo $retweetCount > 0 ? $retweetCount : ''; ?></span>
                        </button>
                        <button type="button"
                                class="tweetAction js-favorite <?php echo $isFavorited ? 'active' : ''; ?>"
                                data-id="<?php echo $tweetID; ?>"
                                aria-pressed="<?php echo $isFavorited ? 'true' : 'false'; ?>"
                                title="ふぁぼ">
                            <i class="fas fa-star" aria-hidden="true"></i>
                            <span class="count"><?php echo $favoriteCount > 0 ? $favoriteCount : ''; ?></span>
                        </button>
                        <?php if ($isOwn): ?>
                            <button type="button" class="tweetAction js-openSub" title="その他" aria-label="その他">
                                <i class="fas fa-ellipsis-h" aria-hidden="true"></i>
                            </button>
                            <div class="subTweetAction">
                                <button type="button" class="subTweetAction-bt js-edit">編集</button>
                                <button type="button" class="subTweetAction-bt js-delete">削除</button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
    return (string) ob_get_clean();
}
