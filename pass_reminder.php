<?php

declare(strict_types=1);

require_once __DIR__ . '/include/importCore.php';
require_once __DIR__ . '/include/redirect2timeline.php';

$message = '';
$errorMsg = '';
$email = '';

if (isPost()) {
    $email = trim(postString(KEY_EMAIL));
    $validator = new Validator();
    $validator->validateEmail($email, true);
    $limiter = new RateLimiter('password_reset', 3, 15 * 60);
    $ipLimiter = new FileRateLimiter(
        'password_reset-ip|' . (getSERVER('REMOTE_ADDR') ?? 'cli'),
        PASSWORD_RESET_IP_MAX_ATTEMPTS,
        15 * 60
    );

    if (!Csrf::validate()) {
        $errorMsg = 'セッションの有効期限が切れました。ページを再読み込みしてください。';
    } elseif ($validator->hasErrors()) {
        $errorMsg = $validator->firstError();
    } elseif ($limiter->tooMany() || $ipLimiter->tooMany()) {
        $errorMsg = 'リクエスト回数が多すぎます。しばらく待ってから再度お試しください。';
    } else {
        $limiter->hit();
        $ipLimiter->hit();
        $user = UserTable::findByEmail($email);
        if ($user !== null) {
            $token = PasswordResetTable::create((int) $user['id']);
            $resetUrl = baseUrl() . '/reset_password?token=' . rawurlencode($token);
            Mailer::sendPasswordReset($email, $resetUrl);
        }
        // アカウントの存在有無を推測されないよう、常に同じメッセージを返す
        $message = '入力されたメールアドレスが登録されている場合、パスワード再設定用のメールを送信しました。'
            . 'メールが届かない場合は、迷惑メールフォルダもご確認ください。';
    }
}

$pageTitle = 'パスワードリマインダー';
require_once __DIR__ . '/include/header.php';
?>

<main class="bg-hiwihiBird">
    <div class="bg-overlay">
        <div class="inner formWrap">
            <h2 class="color-hiwihi mb2rem">パスワードリマインダー</h2>
            <p class="mb1rem">登録済みのメールアドレスを入力してください。パスワード再設定用のリンクをお送りします。</p>

            <?php if ($message !== ''): ?>
                <div class="flash flash-success" role="status"><?php echo e($message); ?></div>
                <?php if (IS_DEBUG): ?>
                    <p class="debugHint">開発モード: 送信内容は <code>log/mail.log</code> に出力されています。</p>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($errorMsg !== ''): ?>
                <p class="errmsg" role="alert"><?php echo e($errorMsg); ?></p>
            <?php endif; ?>

            <form action="" method="post">
                <?php echo Csrf::field(); ?>
                <label class="inputWrap"><span class="label-text">メールアドレス</span>
                    <input type="email" name="<?php echo e(KEY_EMAIL); ?>" maxlength="<?php echo EMAIL_MAX_LENGTH; ?>"
                           value="<?php echo e($email); ?>" autocomplete="email" required>
                </label>
                <input type="submit" value="メール送信" class="btn-rr bgColor-hiwihi mt1rem">
            </form>
            <p class="authLink"><a href="login">ログインページへ戻る</a></p>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/include/footer.php'; ?>
