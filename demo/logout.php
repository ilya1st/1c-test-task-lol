<?php

/** Demo logout, then back to the user list. */

define('ACME_NO_LAYOUT', true);

require_once dirname(__DIR__) . '/local/bootstrap.php';

unset($_SESSION['acme_demo_user']);
$GLOBALS['USER'] = new CUser(null);

header('Location: /demo/', true, 302);
