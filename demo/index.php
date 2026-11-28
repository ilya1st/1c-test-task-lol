<?php

/**
 * Demo entry point: the users the standalone harness can log in as. In a Bitrix
 * installation these are ordinary b_user accounts and this page is not needed.
 */

define('ACME_NO_LAYOUT', true);

require_once dirname(__DIR__) . '/local/bootstrap.php';

$users = \Bitrix\Main\Application::getConnection()
    ->query('SELECT "ID", "LOGIN" FROM acme_demo_user ORDER BY "ID"')
    ->fetchAll();

$current = $GLOBALS['USER']->isAuthorized() ? $GLOBALS['USER']->getLogin() : null;
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Пользователи</title>
    <style>
        body { font: 15px system-ui, sans-serif; max-width: 34rem; margin: 2rem auto; color: #24292f; }
        li { margin-bottom: .4rem; }
        a { color: #2f6feb; }
        .note { color: #6a737d; }
    </style>
</head>
<body>
<h1>Войти как</h1>
<p class="note">Тестовые пользователи из <code>bin/seed.php</code>. Страница относится только к standalone-демо.</p>
<ul>
    <?php foreach ($users as $user): ?>
        <li>
            <a href="/demo/login.php?login=<?= htmlspecialchars($user['LOGIN'], ENT_QUOTES) ?>&amp;BACK_URL=/discount/">
                <?= htmlspecialchars($user['LOGIN'], ENT_QUOTES) ?>
            </a>
            <?= $current === $user['LOGIN'] ? ' (текущий)' : '' ?>
        </li>
    <?php endforeach; ?>
</ul>
<p><a href="/demo/logout.php">Выйти</a> · <a href="/discount/">Страница скидки</a></p>
</body>
</html>
