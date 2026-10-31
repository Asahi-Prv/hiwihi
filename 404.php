<?php

declare(strict_types=1);

if (!defined('HIWIHI_ROOT')) {
    require_once __DIR__ . '/include/importCore.php';
}

if (http_response_code() === 200) {
    http_response_code(404);
}
$status = http_response_code();
$isExpired = $status === 419;
$message = $notFoundMessage ?? $errorMessage ?? 'お探しのページは見つかりませんでした。';
$pageTitle = $isExpired ? '419 Page Expired' : '404 Not Found';
require_once __DIR__ . '/include/header.php';
?>
<main>
    <div class="inner mt2rem">
        <h2><?php echo $isExpired ? '419 page expired!' : '404 page not found!'; ?></h2>
        <p><?php echo e($message); ?></p>
        <p><a href="index">トップページに戻る</a></p>
    </div>
</main>
<?php require_once __DIR__ . '/include/footer.php'; ?>
