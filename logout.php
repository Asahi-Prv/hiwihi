<?php

declare(strict_types=1);

require_once __DIR__ . '/include/importCore.php';

if (!isPost()) {
    redirect('index.php');
}

Csrf::requireValid();
Auth::logout();
redirect('login.php?logged_out=1');
