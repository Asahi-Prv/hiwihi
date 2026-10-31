<?php

declare(strict_types=1);

require_once __DIR__ . '/include/redirect2login.php';

$viewerID = Auth::id();
$viewer = Auth::user();
$errorMsg = '';
$successMsg = '';

if (isPost()) {
    $currentPassword = postString('current_password');
    $newPassword = postString(KEY_PASSWORD);
    $confirmation = postString('password_confirm');
    $validator = new Validator();
    $limiter = new RateLimiter('settings_password_' . $viewerID, 5, 15 * 60);
    $ipLimiter = new FileRateLimiter(
        'settings_password-ip|' . (getSERVER('REMOTE_ADDR') ?? 'cli'),
        SETTINGS_PASSWORD_IP_MAX_ATTEMPTS,
        15 * 60
    );

    if (!Csrf::validate()) {
        $errorMsg = 'セッションの有効期限が切れました。ページを再読み込みしてください。';
    } elseif ($limiter->tooMany() || $ipLimiter->tooMany()) {
        $errorMsg = '試行回数が多すぎます。しばらく待ってから再度お試しください。';
    } elseif (!Auth::verifyPassword($currentPassword)) {
        $limiter->hit();
        $ipLimiter->hit();
        $errorMsg = '現在のパスワードが正しくありません。';
    } else {
        $limiter->clear();
        $ipLimiter->clear();
        $validator->validatePassword($newPassword);
        $validator->validatePasswordConfirmation($newPassword, $confirmation);
        if ($validator->hasErrors()) {
            $errorMsg = $validator->firstError();
        } else {
            UserTable::updatePassword($viewerID, $newPassword);
            Session::regenerateId();
            Session::flash('success', 'パスワードを変更しました。');
            redirect('settings.php');
        }
    }
}

$pageTitle = '設定';
require_once __DIR__ . '/include/header.php';
?>

<main>
    <div class="inner formWrap settingsWrap">
        <h2 class="color-hiwihi mb2rem">アカウント設定</h2>

        <?php if ($viewer !== null): ?>
            <dl class="accountSummary">
                <dt>ユーザーID</dt>
                <dd>@<?php echo e(UserTable::charId($viewer)); ?></dd>
                <dt>表示名</dt>
                <dd><?php echo e(UserTable::displayName($viewer)); ?></dd>
            </dl>
        <?php endif; ?>

        <h3>パスワード変更</h3>
        <?php if ($errorMsg !== ''): ?>
            <p class="errmsg" role="alert"><?php echo e($errorMsg); ?></p>
        <?php endif; ?>
        <form action="" method="post" class="entry-form">
            <?php echo Csrf::field(); ?>
            <label class="inputWrap"><span class="label-text">現在のパスワード</span>
                <input type="password" name="current_password" value="" autocomplete="current-password" required>
            </label>
            <label class="inputWrap"><span class="label-text">新しいパスワード</span>
                <input type="password" name="<?php echo e(KEY_PASSWORD); ?>" value=""
                       autocomplete="new-password" required>
            </label>
            <label class="inputWrap"><span class="label-text">新しいパスワード（確認）</span>
                <input type="password" name="password_confirm" value="" autocomplete="new-password" required>
            </label>
            <p class="passwordHint"><?php echo PASSWORD_MIN_LENGTH; ?>文字以上の半角英数記号で入力してください。</p>
            <input type="submit" value="パスワードを変更" class="btn-rr bgColor-hiwihi mt1rem">
        </form>
        <p class="authLink"><a href="user">マイページへ戻る</a></p>
    </div>
</main>

<?php require_once __DIR__ . '/include/footer.php'; ?>
