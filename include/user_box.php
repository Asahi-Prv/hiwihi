<?php

declare(strict_types=1);

// 部品ファイルの直接アクセスを拒否（.htaccess が無いサーバーでも成立させる）
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * プロフィールボックス。
 *
 * @param array<string,mixed> $user
 */
function renderUserBox(array $user, int $viewerID): string
{
    $userID = (int) ($user['id'] ?? 0);
    $isSelf = $userID === $viewerID;
    $name = UserTable::displayName($user);
    $charID = UserTable::charId($user);
    $bio = isset($user['bio']) && is_string($user['bio']) ? $user['bio'] : '';
    $iconUrl = UserTable::iconUrl($user, true);
    $numTweet = TweetTable::countByUser($userID);
    $numFollowers = FollowTable::countFollowers($userID);
    $numFollowing = FollowTable::countFollowing($userID);
    $isFollowing = !$isSelf && $viewerID > 0 && FollowTable::isFollowing($viewerID, $userID);

    ob_start();
    ?>
    <div class="userBox" data-userid="<?php echo $userID; ?>">
        <div class="userIcon">
            <img class="avatar sq200px" src="<?php echo e($iconUrl); ?>" alt="<?php echo e($name); ?>のアバター">
            <?php if ($isSelf): ?>
                <div class="avatarEditor hiddenEditor">
                    <div class="guide">
                        <div class="guide-text">プロフィール画像を変更<br>（クリックorドラッグ&amp;ドロップ）</div>
                    </div>
                    <form class="avatarForm" enctype="multipart/form-data">
                        <?php echo Csrf::field(); ?>
                        <input class="avatarInput" name="img" type="file" accept="image/jpeg,image/png,image/gif,image/webp"><br>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <div class="userName">
            <span class="editableText"><?php echo e($name); ?></span>
            <?php if ($isSelf): ?>
                <input class="hiddenEditor" type="text" maxlength="<?php echo NAME_MAX_LENGTH; ?>"
                       placeholder="ユーザー名を入力" value="<?php echo e($name); ?>">
            <?php endif; ?>
        </div>
        <div class="userId"><span class="editableText preAtSign"><?php echo e($charID); ?></span></div>
        <div class="userBio">
            <span class="editableText"><?php echo e($bio); ?></span>
            <?php if ($isSelf): ?>
                <textarea class="hiddenEditor" placeholder="bioを入力（最大<?php echo BIO_MAX_LENGTH; ?>文字まで）"
                          rows="8" maxlength="<?php echo BIO_MAX_LENGTH; ?>"><?php echo e($bio); ?></textarea>
            <?php endif; ?>
        </div>

        <?php if (!$isSelf && $viewerID > 0): ?>
            <button type="button"
                    class="btn-rr js-follow <?php echo $isFollowing ? 'btnColor-bgWhite' : 'btnColor-bghiwihi'; ?>"
                    data-user-id="<?php echo $userID; ?>"
                    aria-pressed="<?php echo $isFollowing ? 'true' : 'false'; ?>">
                <?php echo $isFollowing ? 'フォロー中' : 'フォローする'; ?>
            </button>
        <?php endif; ?>

        <div class="userStatsWrap">
            <div class="statsBlock">
                <div class="statsHead">ついーと</div>
                <div class="statsValue js-tweet-count"><?php echo $numTweet; ?></div>
            </div>
            <div class="statsBlock">
                <div class="statsHead">ふぉろう</div>
                <div class="statsValue js-following-count"><?php echo $numFollowing; ?></div>
            </div>
            <div class="statsBlock">
                <div class="statsHead">ふぉろわ</div>
                <div class="statsValue js-follower-count"><?php echo $numFollowers; ?></div>
            </div>
        </div>

        <?php if ($isSelf): ?>
            <div class="btn-rr btnColor-bgWhite js-editProfile">プロフィールを編集</div>
            <div class="btn-rr btnColor-bgWhite js-cancelEditProfile">キャンセル</div>
            <p class="profileSettingsLink"><a href="settings">パスワード変更・設定</a></p>
        <?php endif; ?>
    </div>
    <?php
    return (string) ob_get_clean();
}
