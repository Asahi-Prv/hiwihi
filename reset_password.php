<?php

declare(strict_types=1);

require_once __DIR__ . '/include/importCore.php';

$token = trim(getGETString('token'));
if ($token === '') {
    $token = trim(postString('token'));
}
$reset = $token !== '' ? PasswordResetTable::findValid($token) : null;
$tokenValid = $reset !== null;
$errorMsg = '';

if (isPost() && $tokenValid) {
    $password = postString(KEY_PASSWORD);
    $passwordConfirm = postString('password_confirm');
    $validator = new Validator();

    if (!Csrf::validate()) {
        $errorMsg = 'セッションの有効期限が切れました。ページを再読み込みしてください。';
    } else {
        $validator->validatePassword($password);
        $validator->validatePasswordConfirmation($password, $passwordConfirm);
        if ($validator->hasErrors()) {
            $errorMsg = $validator->firstError();
        } else {
            $userID = PasswordResetTable::consume($token);
            if ($userID === null) {
                $tokenValid = false;
                $errorMsg = 'このリンクは無効か、有効期限が切れています。';
            } else {
                UserTable::updatePassword($userID, $password);
                if (Auth::check()) {
                    Auth::logout();
                }
                redirect('login.php?reset=1');
            }
        }
    }
}

$pageTitle = 'パスワード再設定';
require_once __DIR__ . '/include/header.php';
?>

<main class="bg-hiwihiBird">
    <div class="bg-overlay">
        <div class="inner formWrap">
            <h2 class="color-hiwihi mb2rem">パスワード再設定</h2>

            <?php if (!$tokenValid): ?>
                <p class="errmsg" role="alert">
                    このリンクは無効か、有効期限が切れています。お手数ですが、もう一度パスワードリマインダーからやり直してください。
                </p>
                <p class="authLink"><a href="pass_reminder">パスワードリマインダーへ</a></p>
            <?php else: ?>
                <?php if ($errorMsg !== ''): ?>
                    <p class="errmsg" role="alert"><?php echo e($errorMsg); ?></p>
                <?php endif; ?>
                <form action="reset_password" method="post">
                    <?php echo Csrf::field(); ?>
                    <input type="hidden" name="token" value="<?php echo e($token); ?>">
                    <label class="inputWrap"><span class="label-text">新しいパスワード</span>
                        <input type="password" name="<?php echo e(KEY_PASSWORD); ?>" value=""
                               autocomplete="new-password" required>
                    </label>
                    <label class="inputWrap"><span class="label-text">新しいパスワード（確認）</span>
                        <input type="password" name="password_confirm" value=""
                               autocomplete="new-password" required>
                    </label>
                    <p class="passwordHint"><?php echo PASSWORD_MIN_LENGTH; ?>文字以上の半角英数記号で入力してください。</p>
                    <input type="submit" value="パスワードを再設定" class="btn-rr bgColor-hiwihi mt1rem">
                </form>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/include/footer.php'; ?>
