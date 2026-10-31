<?php

declare(strict_types=1);

// 部品ファイルの直接アクセスを拒否（.htaccess が無いサーバーでも成立させる）
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * デバッグ用モジュール（デバッグモード + ローカルアクセス時のみ）。
 */
?>
<div class="debugArea inner mt2rem">
    <h2>Debug Tool</h2>
    <div class="debugFlex">
        <div class="debugColumn">
            <ul>
                <li><?php echoHeaderLink(PAGE_ABOUT, 'ヒウィッヒヒーとは'); ?></li>
                <li><?php echoHeaderLink(PAGE_TIMELINE, 'タイムライン'); ?></li>
                <li><?php echoHeaderLink(PAGE_USER, 'ユーザーページ'); ?></li>
                <li><?php echoHeaderLink(PAGE_TWEET, 'ツイート'); ?></li>
                <li><?php echoHeaderLink(PAGE_LOGIN, 'ログイン'); ?></li>
                <li><?php echoHeaderLink(PAGE_SIGNUP, '新規登録'); ?></li>
                <li><?php echoHeaderLink(PAGE_PASS_REMINDER, 'パスワードリマインダー'); ?></li>
                <li><?php echoHeaderLink(PAGE_SETTINGS, '設定'); ?></li>
            </ul>
            <p>time: <?php echo time(); ?></p>
            <p>session_id: <?php echo e(session_id()); ?></p>
            <h3>$_POST</h3>
            <?php dump($_POST); ?>
            <h3>$_SESSION</h3>
            <?php dump($_SESSION); ?>
            <h3>$_COOKIE</h3>
            <?php dump($_COOKIE); ?>
            <h3>$_SERVER</h3>
            <?php dump($_SERVER); ?>
        </div>
        <div class="debugColumn">
            <h3>ユーザー切り替え</h3>
            <?php if (ALLOW_DEBUG_LOGIN): ?>
                <ul>
                    <?php foreach (UserTable::all(100) as $item): ?>
                        <?php
                        $userID = (int) $item['id'];
                        $linkText = sprintf(
                            'ID: %d %s @%s %s',
                            $userID,
                            (string) ($item['name'] ?? ''),
                            (string) ($item['char_id'] ?? ''),
                            (string) ($item['email'] ?? '')
                        );
                        ?>
                        <li>
                            <form action="debugLogin" method="post" class="inlineForm">
                                <?php echo Csrf::field(); ?>
                                <input type="hidden" name="uid" value="<?php echo $userID; ?>">
                                <button type="submit" class="linkButton"><?php echo e($linkText); ?></button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>ユーザー切り替えを使うには <code>ALLOW_DEBUG_LOGIN=true</code> を設定してください。</p>
            <?php endif; ?>
        </div>
    </div>
</div>
