<?php

/**
 * PHPUnit bootstrap: the harness autoloader, the test database (created when
 * missing) and nothing else — no session, no page layout. The database name
 * comes from the environment; the "test" compose service points at a separate
 * one so the demo data is never touched.
 */

define('ACME_DOC_ROOT', dirname(__DIR__));

require_once ACME_DOC_ROOT . '/dev/db_init.php';

acme_connect(acme_db_config());
