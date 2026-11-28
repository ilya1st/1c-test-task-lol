<?php

/**
 * Bootstrap of the standalone harness (there is no /bitrix directory in this
 * repository, see local/bootstrap.php). It loads the D7 stand-ins, opens the
 * session and prepares $APPLICATION/$USER.
 */

if (defined('B_PROLOG_INCLUDED')) {
    return;
}

define('ACME_DOC_ROOT', dirname(__DIR__));

require_once ACME_DOC_ROOT . '/dev/stub/autoload.php';

if (!function_exists('bitrix_sessid')) {
    /** Same contract as the Bitrix helper: a token that must be echoed back. */
    function bitrix_sessid(): string
    {
        return md5(session_id() ?: 'acme-standalone');
    }
}

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('B_PROLOG_INCLUDED', true);

$GLOBALS['APPLICATION'] = new CMain();
$GLOBALS['USER'] = new CUser($_SESSION['acme_demo_user'] ?? null);

// A tiny page shell, so the demo is readable in a browser. Requests that answer
// with JSON or redirect define ACME_NO_LAYOUT before including this file.
if (PHP_SAPI !== 'cli' && !defined('ACME_NO_LAYOUT')) {
    ob_start();

    register_shutdown_function(static function (): void {
        $content = (string)ob_get_clean();
        $title = $GLOBALS['APPLICATION'] instanceof CMain ? $GLOBALS['APPLICATION']->getTitle() : '';
        $login = $GLOBALS['USER'] instanceof CUser && $GLOBALS['USER']->isAuthorized()
            ? $GLOBALS['USER']->getLogin()
            : 'гость';

        echo '<!doctype html><html lang="ru"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>' . htmlspecialchars($title ?: 'Acme', ENT_QUOTES) . '</title>'
            . '<style>body{margin:0;background:#f6f8fa;color:#24292f}'
            . '.acme-topbar{background:#24292f;color:#fff;font:14px system-ui,sans-serif;padding:.5rem 1rem}'
            . '.acme-topbar a{color:#79b8ff;text-decoration:none;margin-left:.75rem}</style>'
            . '</head><body>'
            . '<div class="acme-topbar">Вы вошли как <b>' . htmlspecialchars($login, ENT_QUOTES) . '</b>'
            . '<a href="/demo/">сменить пользователя</a><a href="/discount/">скидка</a></div>'
            . $content
            . '</body></html>';
    });
}
