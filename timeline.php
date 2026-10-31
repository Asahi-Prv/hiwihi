<?php

declare(strict_types=1);

require_once __DIR__ . '/include/redirect2login.php';
require_once __DIR__ . '/include/tweetList.php';
require_once __DIR__ . '/include/tweetInput.php';
require_once __DIR__ . '/include/user_box.php';

$viewerID = Auth::id();
$viewer = Auth::user();
if ($viewer === null) {
    redirect('login.php');
}

$filter = getGETString('filter') === 'following' ? 'following' : 'all';
$limit = 10;
$tweets = TweetTable::listTimeline($viewerID, $limit + 1, 0, $filter === 'following');
$hasMore = count($tweets) > $limit;
$tweets = array_slice($tweets, 0, $limit);

$pageTitle = 'タイムライン';
require_once __DIR__ . '/include/header.php';
?>

<main>
    <div class="inner">
        <div class="timelineWrap">
            <div class="timelineBlock sideArea">
                <?php echo renderUserBox($viewer, $viewerID); ?>
            </div>
            <div class="timelineBlock mainArea">
                <h2 class="mb1rem">タイムライン</h2>
                <div class="timelineTabs" role="tablist">
                    <a href="timeline" class="timelineTab <?php echo $filter === 'all' ? 'active' : ''; ?>">全体</a>
                    <a href="timeline?filter=following"
                       class="timelineTab <?php echo $filter === 'following' ? 'active' : ''; ?>">フォロー中</a>
                </div>

                <?php echo renderTweetInput(); ?>

                <div class="tweetList">
                    <?php echo renderTweetList($tweets, $viewerID, 'timeline'); ?>
                </div>

                <?php if ($hasMore): ?>
                    <button type="button" class="showMoreTweet btn-rr btnColor-bgWhite"
                            data-limit="<?php echo $limit; ?>"
                            data-offset="<?php echo count($tweets); ?>"
                            data-filter="<?php echo e($filter); ?>">
                        ツイートをさらに表示　∨
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<script src="js/postTweet.js"></script>
<script src="js/tweetActions.js"></script>
<script src="js/showMoreTweet.js"></script>
<script src="js/socialActions.js"></script>
<?php require_once __DIR__ . '/include/footer.php'; ?>
