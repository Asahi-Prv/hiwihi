<?php

declare(strict_types=1);

// 部品ファイルの直接アクセスを拒否（.htaccess が無いサーバーでも成立させる）
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Forbidden');
}

?>
<footer>
    <div class="inner footer-inner">
        <div class="InfooterBox footerLeft">
            <img src="img/logo.png" alt="<?php echo e(APP_NAME); ?>">
        </div>
        <div class="footerRight">
            <div class="InfooterBox">
                <ul>
                    <li><a href="index">トップページ</a></li>
                    <li><a href="timeline">タイムライン</a></li>
                    <li><a href="user">マイページ</a></li>
                </ul>
            </div>
            <div class="InfooterBox">
                <ul>
                    <li><a href="about">ﾋｳｨｯﾋﾋｰとは？</a></li>
                    <li><a href="https://github.com/ceya01/hiwihi" target="_blank" rel="noopener noreferrer">github</a></li>
                    <li><a href="https://ce-ya.net/hiwihi-postscript" target="_blank" rel="noopener noreferrer">制作後記</a></li>
                </ul>
            </div>
        </div>
    </div>
</footer>

<?php
// デバッグ用リンクはデバッグモードかつローカルアクセスのみ表示
if (IS_DEBUG && isLocalRequest()) {
    require __DIR__ . '/footer_debug.php';
}
?>

</body>
</html>
