<?php

declare(strict_types=1);

require_once __DIR__ . '/include/importCore.php';
require_once __DIR__ . '/include/redirect2timeline.php';

$pageTitle = 'トップ';
require_once __DIR__ . '/include/header.php';
?>

<main class="bg-hiwihiBird">
    <div class="bg-overlay">
        <div class="inner formWrap">
            <img src="img/icon.png" alt="<?php echo e(APP_NAME); ?> アイコン" class="hiwihi-icon">
            <h2>いま、なにしてる？<br><span class="color-hiwihi">ﾋｳｨｯﾋﾋｰ</span> やってる！</h2>
            <a href="signup" class="btn-rr white bgColor-hiwihi border-white">アカウント作成</a>
            <a href="login" class="btn-rr color-hiwihi bgColor-white border-hiwihi">ログイン</a>
            <?php require __DIR__ . '/include/guestLogin_box.php'; ?>
        </div>
        <div class="introWrap">
            <h2 class="iconHead color-hiwihi">「ﾋｳｨｯﾋﾋｰ」 ってなに？</h2>
            <?php require __DIR__ . '/include/about_text.php'; ?>
        </div>
    </div>
</main>

<?php require __DIR__ . '/include/footer.php'; ?>
