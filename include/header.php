<?php

declare(strict_types=1);

// 部品ファイルの直接アクセスを拒否（.htaccess が無いサーバーでも成立させる）
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/importCore.php';

$pageTitle = isset($pageTitle) && is_string($pageTitle) && $pageTitle !== ''
    ? $pageTitle
    : APP_NAME;
$isLoggedIn = Auth::check();
?>
<!doctype html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo e(Csrf::token()); ?>">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <link rel="shortcut icon" href="img/favicon.ico">
    <link rel="stylesheet" href="css/ress.css">
    <link rel="stylesheet" href="css/mainStyle.css">
    <link rel="stylesheet" href="css/loginForm.css">
    <link rel="stylesheet" href="css/user.css">
    <link rel="stylesheet" href="css/tweet.css">
    <link rel="stylesheet" href="css/util.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="css/app.css">
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.1/css/all.css"
          integrity="sha384-50oBUHEmvpQ+1lW4y57PTFmhCaXp0ML5d60M1M7uH2+nqUivzIebhndOJK28anvf"
          crossorigin="anonymous">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"
            integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo="
            crossorigin="anonymous"></script>
    <script src="js/common.js"></script>
    <script src="js/toggleMenubar.js"></script>
    <?php if (GA_MEASUREMENT_ID !== ''): ?>
        <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo e(rawurlencode(GA_MEASUREMENT_ID)); ?>"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag() { dataLayer.push(arguments); }
            gtag('js', new Date());
            gtag('config', <?php echo json_encode(GA_MEASUREMENT_ID, JSON_UNESCAPED_SLASHES); ?>);
        </script>
    <?php endif; ?>
    <title><?php echo e($pageTitle); ?> | <?php echo e(APP_NAME); ?></title>
</head>
<body data-logged-in="<?php echo $isLoggedIn ? '1' : '0'; ?>">

<header>
    <div class="inner">
        <h1><?php echo e(APP_NAME); ?></h1>
        <a href="index"><img src="img/logo.png" alt="<?php echo e(APP_NAME); ?>" class="hiwihi-logo"></a>
        <button type="button" class="menubar" aria-label="メニューを開閉"><i class="fas fa-bars" aria-hidden="true"></i></button>
        <nav>
            <ul class="nav">
                <li><?php echoHeaderLink(PAGE_ABOUT, 'ﾋｳｨｯﾋﾋｰとは'); ?></li>
                <?php if ($isLoggedIn): ?>
                    <li><?php echoHeaderLink(PAGE_TIMELINE, 'タイムライン'); ?></li>
                    <li><?php echoHeaderLink(PAGE_USER, 'マイページ'); ?></li>
                    <li>
                        <form action="logout" method="post" class="inlineForm">
                            <?php echo Csrf::field(); ?>
                            <button type="submit" class="linkButton">ログアウト</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li><?php echoHeaderLink(PAGE_LOGIN, 'ログイン'); ?></li>
                    <li><?php echoHeaderLink(PAGE_SIGNUP, '新規登録'); ?></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<?php
$flashes = Session::pullFlashes();
if ($flashes !== []):
    ?>
    <div class="flashWrap inner">
        <?php foreach ($flashes as $flash): ?>
            <div class="flash flash-<?php echo e($flash['type']); ?>" role="status">
                <?php echo e($flash['message']); ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
