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

$charID = trim(getGETString('u'));
if ($charID === '') {
    $profile = $viewer;
} else {
    $profile = UserTable::findByCharId($charID);
    if ($profile === null) {
        abort404('ユーザーが見つかりませんでした。');
    }
}

$profileID = (int) $profile['id'];
$isSelf = $profileID === $viewerID;
$limit = 10;
$tweets = TweetTable::listByUser($profileID, $viewerID, $limit + 1, 0);
$hasMore = count($tweets) > $limit;
$tweets = array_slice($tweets, 0, $limit);

$pageTitle = UserTable::displayName($profile) . ' さんのプロフィール';
require_once __DIR__ . '/include/header.php';
?>

<main>
    <div class="inner">
        <div class="timelineWrap">
            <div class="timelineBlock sideArea">
                <?php echo renderUserBox($profile, $viewerID); ?>
            </div>
            <div class="timelineBlock mainArea">
                <h2 class="mb1rem"><?php echo e(UserTable::displayName($profile)); ?> のツイート</h2>

                <?php if ($isSelf): ?>
                    <?php echo renderTweetInput(); ?>
                <?php endif; ?>

                <div class="tweetList">
                    <?php echo renderTweetList($tweets, $viewerID, 'profile'); ?>
                </div>

                <?php if ($hasMore): ?>
                    <button type="button" class="showMoreTweet btn-rr btnColor-bgWhite"
                            data-limit="<?php echo $limit; ?>"
                            data-offset="<?php echo count($tweets); ?>"
                            data-user-id="<?php echo $profileID; ?>">
                        ツイートをさらに表示　∨
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php if ($isSelf): ?>
    <script src="js/postTweet.js"></script>
    <script src="js/editProfile.js"></script>
<?php endif; ?>
<script src="js/tweetActions.js"></script>
<script src="js/showMoreTweet.js"></script>
<script src="js/socialActions.js"></script>
<?php require_once __DIR__ . '/include/footer.php'; ?>
