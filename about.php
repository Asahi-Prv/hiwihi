<?php

declare(strict_types=1);

require_once __DIR__ . '/include/importCore.php';

$pageTitle = 'ﾋｳｨｯﾋﾋｰとは';
require_once __DIR__ . '/include/header.php';
?>

<main class="bg-hiwihiBird">
    <div class="bg-overlay">
        <div class="inner introWrap">
            <h2 class="iconHead color-hiwihi">「ﾋｳｨｯﾋﾋｰ」 ってなに？</h2>
            <?php require __DIR__ . '/include/about_text.php'; ?>
            <h2 class="iconHead color-hiwihi mt2rem">「ﾋｳｨｯﾋﾋｰ」 の由来</h2>
            <blockquote class="twitter-tweet" data-lang="ja">
                <p lang="ja" dir="ltr">決定！twitterの源氏名は、、、、、ヒウィッヒヒー　に、決定！</p>
                &mdash; 広瀬香美　Kohmi Hirose (@kohmi)
                <a href="https://twitter.com/kohmi/status/2778611620?ref_src=twsrc%5Etfw">2009年7月22日</a>
            </blockquote>
            <script async src="https://platform.twitter.com/widgets.js" charset="utf-8"></script>

            <blockquote>
                <p>事の発端は2009年7月22日、「ゲッダン」こと、"promise"の楽曲作者として有名な広瀬香美がtwitterの公式ロゴに対して、『カタカナの ヒじゃないのですね。exit』と発言したことに始まる。<br>
                それに対し、とあるユーザが『「ヒゥィヒヒィー」って読めますね！exit』とリプライ。<br>
                その後、広瀬が『決定！twitterの源氏名は、、、、、ヒウィッヒヒー　に、決定！exit』とPostしたことにより、発言当時の彼女のフォロワー、推定6000人以上にこの名言が電波伝播。結果、Twitter上で瞬時にヒウィッヒヒー書き込みが溢れ返ることになった。</p>
                <cite>引用元：<a href="https://dic.nicovideo.jp/a/%E3%83%92%E3%82%A6%E3%82%A3%E3%83%83%E3%83%92%E3%83%92%E3%83%BC" target="_blank" rel="noopener noreferrer">ヒウィッヒヒーとは (ヒウィッヒヒーとは) [単語記事] - ニコニコ大百科</a></cite>
            </blockquote>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/include/footer.php'; ?>
