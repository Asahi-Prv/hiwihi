<?php

declare(strict_types=1);

require_once __DIR__ . '/../include/ajaxBootstrap.php';

ajaxRequirePost();
$viewerID = ajaxRequireLogin();
ajaxRequireCsrf();

$name = trim(postString('userName'));
$bio = trim(postString('userBio'));

$validator = new Validator();
$validator->validateName($name);
$validator->validateBio($bio);

if ($validator->hasErrors()) {
    jsonError($validator->firstError(), 422, ['errors' => $validator->errors()]);
}

UserTable::updateProfile($viewerID, $name, $bio);
Auth::refresh();

jsonResponse([
    'ok' => true,
    'message' => 'プロフィールを更新しました。',
    'data' => ['name' => $name, 'bio' => $bio],
]);
