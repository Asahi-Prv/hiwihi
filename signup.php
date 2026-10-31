<?php

declare(strict_types=1);

require_once __DIR__ . '/include/importCore.php';
require_once __DIR__ . '/include/redirect2timeline.php';

$validator = new Validator();
$charID = '';
$email = '';
$fatalError = '';

if (isPost()) {
    $charID = trim(postString(KEY_CHARID));
    $email = trim(postString(KEY_EMAIL));
    $password = postString(KEY_PASSWORD);
    $passwordConfirm = postString('password_confirm');

    if (!Csrf::validate()) {
        $fatalError = 'セッションの有効期限が切れました。ページを再読み込みしてください。';
    } else {
        $ipLimiter = new FileRateLimiter(
            'signup-ip|' . (getSERVER('REMOTE_ADDR') ?? 'cli'),
            SIGNUP_IP_MAX_ATTEMPTS,
            60 * 60
        );
        if ($ipLimiter->tooMany()) {
            $fatalError = '登録操作が集中しています。しばらく時間を置いて再度お試しください。';
        } else {
            $ipLimiter->hit();

            $validator->validateCharId($charID);
            $validator->validateEmail($email, false);
            $validator->validatePassword($password);
            $validator->validatePasswordConfirmation($password, $passwordConfirm);

            if (!$validator->hasErrors(KEY_CHARID) && UserTable::existsCharId($charID)) {
                $validator->add(KEY_CHARID, Validator::ERRMSG_DUP_CHARID);
            }
            if ($email !== '' && !$validator->hasErrors(KEY_EMAIL) && UserTable::existsEmail($email)) {
                $validator->add(KEY_EMAIL, Validator::ERRMSG_DUP_EMAIL);
            }

            if (!$validator->hasErrors()) {
                try {
                    $userID = UserTable::create($charID, $email === '' ? null : $email, $password);
                    Session::setLoginUserID($userID);
                    Session::flash('success', 'ようこそ！アカウントを作成しました。');
                    redirect('timeline.php');
                } catch (DomainException $exception) {
                    $fatalError = $exception->getMessage();
                } catch (Throwable $exception) {
                    dlog('signup failed', $exception);
                    $fatalError = '登録処理に失敗しました。時間をおいて再度お試しください。';
                }
            }
        }
    }
}

$errors = $validator->errors();
$pageTitle = '新規登録';
require_once __DIR__ . '/include/header.php';
?>

<main class="bg-hiwihiBird">
    <div class="bg-overlay">
        <div class="inner formWrap">
            <h2 class="color-hiwihi mb2rem">ようこそ！</h2>
            <?php if ($fatalError !== ''): ?>
                <p class="errmsg" role="alert"><?php echo e($fatalError); ?></p>
            <?php endif; ?>
            <form action="" method="post" class="entry-form">
                <?php echo Csrf::field(); ?>
                <label class="inputWrap"><span class="label-text">ユーザーID</span>
                    <input type="text" name="<?php echo e(KEY_CHARID); ?>" maxlength="<?php echo CHAR_ID_MAX_LENGTH; ?>"
                           placeholder="半角英数字またはアンダーバー（3〜20文字）"
                           value="<?php echo e($charID); ?>" autocomplete="username" required>
                    <?php echoFieldErrors($errors, KEY_CHARID); ?>
                </label>
                <label class="inputWrap"><span class="label-text">メールアドレス（任意）</span>
                    <input type="email" name="<?php echo e(KEY_EMAIL); ?>" maxlength="<?php echo EMAIL_MAX_LENGTH; ?>"
                           placeholder="パスワード再設定に使用します"
                           value="<?php echo e($email); ?>" autocomplete="email">
                    <?php echoFieldErrors($errors, KEY_EMAIL); ?>
                </label>
                <label class="inputWrap"><span class="label-text">パスワード</span>
                    <input type="password" name="<?php echo e(KEY_PASSWORD); ?>"
                           placeholder="半角英数記号で<?php echo PASSWORD_MIN_LENGTH; ?>文字以上"
                           value="" autocomplete="new-password" required>
                    <?php echoFieldErrors($errors, KEY_PASSWORD); ?>
                </label>
                <label class="inputWrap"><span class="label-text">パスワード（確認）</span>
                    <input type="password" name="password_confirm" value="" autocomplete="new-password" required>
                    <?php echoFieldErrors($errors, 'password_confirm'); ?>
                </label>
                <input type="submit" value="新規登録" class="btn-rr bgColor-hiwihi mt3rem">
            </form>
            <?php require __DIR__ . '/include/guestLogin_box.php'; ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/include/footer.php'; ?>
