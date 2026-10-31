<?php

declare(strict_types=1);

// 部品ファイルの直接アクセスを拒否（.htaccess が無いサーバーでも成立させる）
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Forbidden');
}
?>
<h3 class="mt3rem">ゲストとしてログイン</h3>
<p class="dscGuestLogin">ユーザー登録せずに、<br>機能を試すことができます。</p>
<ul class="guestList">
    <?php for ($guestNumber = 1; $guestNumber <= 3; $guestNumber++): ?>
        <li>
            <form action="guestLogin" method="post" class="inlineForm">
                <?php echo Csrf::field(); ?>
                <input type="hidden" name="g" value="<?php echo $guestNumber; ?>">
                <button type="submit" class="linkButton">ゲストユーザー<?php echo $guestNumber; ?></button>
            </form>
        </li>
    <?php endfor; ?>
</ul>
