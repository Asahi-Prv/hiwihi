<?php

declare(strict_types=1);

require_once __DIR__ . '/include/importCore.php';

if (!isPost()) {
    redirect('index.php');
}

Csrf::requireValid();
$guestID = getPOSTInt('g');
if ($guestID < 1 || $guestID > 3 || !Auth::loginAsGuest($guestID)) {
    Session::flash('error', 'ゲストログインに失敗しました。');
    redirect('index.php');
}

Session::flash('success', 'ゲストユーザーとしてログインしました。');
redirect('timeline.php');
