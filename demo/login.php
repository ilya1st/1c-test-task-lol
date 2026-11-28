<?php

/** Demo login: ?login=<LOGIN>&BACK_URL=/discount/ */

define('ACME_NO_LAYOUT', true);

require_once dirname(__DIR__) . '/local/bootstrap.php';

$login = (string)($_GET['login'] ?? '');
$back = (string)($_GET['BACK_URL'] ?? '/discount/');

$user = \Bitrix\Main\Application::getConnection()
    ->query('SELECT "ID", "LOGIN" FROM acme_demo_user WHERE "LOGIN" = ?', [$login])
    ->fetch();

if (!$user) {
    http_response_code(404);
    echo 'Пользователь не найден: ' . htmlspecialchars($login, ENT_QUOTES)
        . '. Список — на <a href="/demo/">/demo/</a>.';

    return;
}

$_SESSION['acme_demo_user'] = ['ID' => (int)$user['ID'], 'LOGIN' => $user['LOGIN']];

header('Location: ' . $back, true, 302);
