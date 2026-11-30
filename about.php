<?php

declare(strict_types=1);

require_once __DIR__ . '/include/importCore.php';

$pageTitle = 'ﾋｳｨｯﾋﾋｰとは';
require_once __DIR__ . '/include/header.php';

$isLoggedIn = Auth::check();
?>

<main class="bg-hiwihiBird">
    <div class="bg-overlay">

        <div class="inner introWrap">
            <img src="img/logo.png" alt="<?php echo e(APP_NAME); ?>" class="hiwihi-logo">
            <h2 class="iconHead color-hiwihi mt2rem mb1rem">「ﾋｳｨｯﾋﾋｰ」ってなに？</h2>
            <?php require __DIR__ . '/include/about_text.php'; ?>

            <div class="mt2rem">
                <?php if ($isLoggedIn): ?>
                    <a href="timeline" class="btn-rr white bgColor-hiwihi border-white">タイムラインへ</a>
                    <a href="user" class="btn-rr color-hiwihi bgColor-white border-hiwihi">マイページ</a>
                <?php else: ?>
                    <a href="signup" class="btn-rr white bgColor-hiwihi border-white">アカウント作成</a>
                    <a href="login" class="btn-rr color-hiwihi bgColor-white border-hiwihi">ログイン</a>
                <?php endif; ?>
            </div>

            <p class="mt2rem">
                難しいことはしていません。フォローした人のツイートを見て、気になったらふぁぼして、
                言いたくなったらリプライを返す。それだけを、PHP と MariaDB と少しの JavaScript で動かしています。
            </p>

            <h3 class="mt3rem color-hiwihi">名前の由来</h3>
            <p>
                2009 年 7 月 2 日、歌手の広瀬香美さんが Twitter の公式ロゴを見て
                「カタカナで ヒウィッヒヒー って読めます」とつぶやいたのがはじまりです。
                そこから「Twitter の源氏名は ヒウィッヒヒー に決定！」と広まり、
                当時のフォロワー 3,000 人以上へ一気に伝播しました。
            </p>
            <blockquote>
                <p>決定！twitterの源氏名は、、、、、ヒウィッヒヒー　に、決定！</p>
                <cite>─ 広瀬香美（2009-07-02）</cite>
            </blockquote>
            <p class="mt1rem">
                本サービス名は、この遊び心へのオマージュです。
                読み方に正解はありません。「ﾋｳｨｯﾋﾋｰ」でも「ヒウィッヒヒー」でも、好きに呼んでください。
            </p>

            <h3 class="mt3rem color-hiwihi">ここでできること</h3>
            <div class="timelineWrap">
                <div class="timelineBlock sideArea">
                    <h4 class="color-hiwihi"><i class="fas fa-feather-alt" aria-hidden="true"></i> つぶやく</h4>
                    <p>140 文字で今を置いていけます。<br>
                        あとから編集も削除もできます。</p>
                </div>
                <div class="timelineBlock mainArea">
                    <h4 class="color-hiwihi"><i class="fas fa-comments" aria-hidden="true"></i> つながる</h4>
                    <p>リプライで会話して、フォローで人を追いかけて、
                        ふぁぼとリツイートでリアクションできます。<br>
                        プロフィールには bio とアイコンを設定できます。</p>
                </div>
            </div>
            <div class="timelineWrap">
                <div class="timelineBlock sideArea">
                    <h4 class="color-hiwihi"><i class="fas fa-search" aria-hidden="true"></i> のぞく</h4>
                    <p>全体タイムラインとフォロー中タイムライン。
                        ユーザーページから、その人の投稿だけを追えます。</p>
                </div>
                <div class="timelineBlock mainArea">
                    <h4 class="color-hiwihi"><i class="fas fa-user-plus" aria-hidden="true"></i> ためす</h4>
                    <p>登録なしで試せるゲストユーザーを 3 名用意しています。
                        ログイン画面からワンクリックで入れます。</p>
                </div>
            </div>

            <h3 class="mt3rem color-hiwihi">はじめての方へ</h3>
            <ul class="guestList mt1rem">
                <li><b class="color-hiwihi">1.</b> ユーザーID（半角英数字 3〜20 文字）とパスワードだけで登録できます。</li>
                <li><b class="color-hiwihi">2.</b> メールアドレスは任意です。登録しておくとパスワード再設定ができます。</li>
                <li><b class="color-hiwihi">3.</b> フォローする人がまだいなくても、全体タイムラインに 3 名分の投稿があります。</li>
                <li><b class="color-hiwihi">4.</b> とりあえず試すなら、ゲストユーザーでログインしてください。</li>
            </ul>

            <?php if (!$isLoggedIn): ?>
                <div class="flash flash-success mt2rem">
                    <b>登録なしで試せます。</b><br>
                    トップページの「ゲストとしてログイン」からどうぞ。
                </div>
                <?php require __DIR__ . '/include/guestLogin_box.php'; ?>
            <?php endif; ?>

            <h3 class="mt3rem color-hiwihi">よくある質問</h3>
            <dl class="accountSummary mt1rem">
                <dt>料金</dt>
                <dd>無料です。広告もありません。</dd>
                <dt>登録</dt>
                <dd>ユーザーIDとパスワードのみ。メールアドレスは任意です。</dd>
                <dt>文字数</dt>
                <dd>1 ツイート 140 文字。パスワードは 8〜72 文字。</dd>
                <dt>メール</dt>
                <dd>パスワード再設定にだけ使います。通知メールは送りません。</dd>
                <dt>運営</dt>
                <dd>個人が練習用に作ったサービスです。本番ではゲストのパスワードを必ず変更しています。</dd>
            </dl>

            <h3 class="mt3rem color-hiwihi">安心して使うために</h3>
            <p>
                投稿の表示はすべてエスケープし、更新は CSRF トークンで保護しています。
                ログイン試行にはアカウント単位と IP 単位の回数制限をかけ、
                画像は形式・サイズ・解像度を確認したうえでランダムなファイル名で保存しています。
            </p>
            <p>
                Cookie を捨てれば制限を回避できる、という古典的な弱点も、ファイルベースの制限で塞ぎました。
                詳しい検査結果は Git リポジトリの <code>SECURITY_REPORT_2026-10-30.md</code> に残しています。
            </p>

            <h3 class="mt3rem color-hiwihi">つくりについて</h3>
            <div class="timelineWrap">
                <div class="timelineBlock sideArea">
                    <h4 class="color-hiwihi">オープンソース</h4>
                    <p>ソースコードは GitHub で公開しています。
                        <a href="https://github.com/ceya01/hiwihi" target="_blank" rel="noopener noreferrer">ceya01/hiwihi</a>
                    </p>
                </div>
                <div class="timelineBlock mainArea">
                    <h4 class="color-hiwihi">CC0 / パブリックドメイン</h4>
                    <p>好きに読んで、好きに真似して、好きに改造してください。
                        クレジット表記も不要です。</p>
                </div>
            </div>

            <div class="flash flash-success mt2rem">
                <b>ﾋｳｨｯﾋﾋｰ。</b><br>
                まずはタイムラインをのぞいてみてください。
            </div>

            <?php if ($isLoggedIn): ?>
                <a href="timeline" class="btn-rr white bgColor-hiwihi border-white mt2rem">タイムラインへ</a>
            <?php else: ?>
                <a href="signup" class="btn-rr white bgColor-hiwihi border-white mt2rem">アカウントを作る</a>
            <?php endif; ?>

            <p class="authLink"><a href="index">トップページに戻る</a></p>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/include/footer.php'; ?>
