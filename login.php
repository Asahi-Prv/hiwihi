<?php

declare(strict_types=1);

require_once __DIR__ . '/include/importCore.php';
require_once __DIR__ . '/include/redirect2timeline.php';

$errorMsg = '';
$loginID = '';

if (getGETString('logged_out') === '1') {
    $errorMsg = 'ログアウトしました。';
} elseif (getGETString('reset') === '1') {
    $errorMsg = 'パスワードを再設定しました。新しいパスワードでログインしてください。';
}

if (isPost()) {
    $loginID = trim(postString(KEY_LOGINID));
    $password = postString(KEY_PASSWORD);
    $validator = new Validator();
    $validator->validateLoginId($loginID);

    if (!Csrf::validate()) {
        $errorMsg = 'セッションの有効期限が切れました。ページを再読み込みしてください。';
    } elseif ($validator->hasErrors()) {
        $errorMsg = $validator->firstError();
    } else {
        $limiter = new RateLimiter('login_' . sha1(strtolower($loginID)), LOGIN_MAX_ATTEMPTS, LOGIN_LOCK_SECONDS);
        $accountLimiter = new FileRateLimiter('login|' . strtolower($loginID), LOGIN_ACCOUNT_MAX_ATTEMPTS, LOGIN_LOCK_SECONDS);
        $ipLimiter = new FileRateLimiter('login-ip|' . (getSERVER('REMOTE_ADDR') ?? 'cli'), LOGIN_IP_MAX_ATTEMPTS, LOGIN_LOCK_SECONDS);
        if ($limiter->tooMany() || $accountLimiter->tooMany() || $ipLimiter->tooMany()) {
            $errorMsg = 'ログイン試行回数が多すぎます。しばらく待ってから再度お試しください。';
        } elseif (Auth::login($loginID, $password)) {
            $limiter->clear();
            $accountLimiter->clear();
            Session::flash('success', 'ログインしました。');
            redirect('timeline.php');
        } else {
            $limiter->hit();
            $accountLimiter->hit();
            $ipLimiter->hit();
            $errorMsg = 'ユーザーID、メールアドレス または パスワードが間違っています';
        }
    }
}

$pageTitle = 'ログイン';
require_once __DIR__ . '/include/header.php';
?>

<main class="bg-hiwihiBird">
    <div class="bg-overlay">
        <div class="inner formWrap">
            <h2 class="color-hiwihi mb2rem">おかえり！</h2>
            <?php if ($errorMsg !== ''): ?>
                <p class="errmsg" role="alert"><?php echo e($errorMsg); ?></p>
            <?php endif; ?>
            <form action="" method="post" class="entry-form">
                <?php echo Csrf::field(); ?>
                <label class="inputWrap"><span class="label-text">ユーザーIDまたはメールアドレス</span>
                    <input type="text" name="<?php echo e(KEY_LOGINID); ?>" value="<?php echo e($loginID); ?>"
                           autocomplete="username" required>
                </label>
                <label class="inputWrap"><span class="label-text">パスワード</span>
                    <input type="password" name="<?php echo e(KEY_PASSWORD); ?>" value=""
                           autocomplete="current-password" required>
                </label>
                <input type="submit" value="ログイン" class="btn-rr bgColor-hiwihi mt3rem">
            </form>
            <p class="forgot-password"><a href="pass_reminder">パスワードを忘れた</a></p>
            <?php require __DIR__ . '/include/guestLogin_box.php'; ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/include/footer.php'; ?>
