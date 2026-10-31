<?php

declare(strict_types=1);

// 部品ファイルの直接アクセスを拒否（.htaccess が無いサーバーでも成立させる）
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/tweet_box.php';

/**
 * @param list<array<string,mixed>> $tweets
 */
function renderTweetList(array $tweets, int $viewerID, string $context = 'timeline'): string
{
    if ($tweets === []) {
        return '<p class="emptyTweets">ツイートがありません！</p>';
    }

    $html = '';
    foreach ($tweets as $tweet) {
        $html .= renderTweet($tweet, $viewerID, $context);
    }
    return $html;
}
