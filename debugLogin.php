<?php

declare(strict_types=1);

require_once __DIR__ . '/include/importCore.php';

if (!IS_DEBUG || !ALLOW_DEBUG_LOGIN || !isLocalRequest() || !isPost()) {
    abort404('このページは利用できません。');
}

Csrf::requireValid();
$userID = getPOSTInt('uid');
if ($userID <= 0 || UserTable::findPublic($userID) === null) {
    abort404('ユーザーが見つかりませんでした。');
}

Session::setLoginUserID($userID);
Session::flash('success', 'デバッグログインしました。ID: ' . $userID);
redirect('timeline.php');
