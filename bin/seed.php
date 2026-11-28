<?php

/**
 * Fills the storage with test data (idempotent: it rewrites its own rows).
 *
 *   php bin/seed.php
 *
 * The set below makes every branch of the task visible in the browser without
 * waiting for the time windows to pass — see README, "Что можно проверить".
 *
 * Column names are quoted: they were created quoted by migrate.php, so an
 * unquoted reference would be folded to lower case and not found.
 */

require_once dirname(__DIR__) . '/dev/db_init.php';

use Acme\Discount\Entity\DiscountCodeTable;

$config = acme_db_config();
$connection = acme_connect($config);

$demoUsers = ['alice', 'bob', 'carol'];

// LOGIN => [CODE, PERCENT, AGE_SECONDS] — codes are normalized (uppercase, no
// separators), ages deliberately straddle the 1h reuse and 3h validity windows.
$codes = [
    // Issued a moment ago: "Получить скидку" returns it, check accepts it.
    'alice' => ['AA11BB22', 15, 60],
    // Issued 2 hours ago: outside the reuse window (a new code is generated),
    // still inside the validity window (the old code passes the check).
    'bob' => ['CC33DD44', 7, 7200],
    // Issued 4 hours ago: the check answers "Скидка недоступна".
    'carol' => ['EE55FF66', 42, 14400],
];

$connection->query('TRUNCATE TABLE ' . DiscountCodeTable::TABLE_NAME . ' RESTART IDENTITY');

$userIdByLogin = [];
foreach ($demoUsers as $login) {
    $row = $connection
        ->query('SELECT "ID" FROM acme_demo_user WHERE "LOGIN" = ?', [$login])
        ->fetch();

    if ($row) {
        $userIdByLogin[$login] = (int)$row['ID'];

        continue;
    }

    $inserted = $connection->query(
        'INSERT INTO acme_demo_user ("LOGIN") VALUES (?) RETURNING "ID"',
        [$login]
    );
    $userIdByLogin[$login] = (int)$inserted->fetchColumn();
}

// Keep the sequence in sync: the table may already contain rows with explicit ids.
// pg_get_serial_sequence() does its own quoting, so the column goes unquoted.
$connection->exec(
    'SELECT setval(pg_get_serial_sequence(\'acme_demo_user\', \'ID\'),'
        . ' (SELECT COALESCE(MAX("ID"), 1) FROM acme_demo_user))'
);

foreach ($codes as $login => [$code, $percent, $age]) {
    $connection->query(
        'INSERT INTO ' . DiscountCodeTable::TABLE_NAME
            . ' ("USER_ID", "CODE", "DISCOUNT_PERCENT", "CREATED_AT") VALUES (?, ?, ?, ?)',
        [
            $userIdByLogin[$login],
            $code,
            $percent,
            gmdate('Y-m-d H:i:s', time() - $age),
        ]
    );

    fwrite(STDOUT, sprintf(
        "%s: code %s, %d%%, issued %d min ago\n",
        $login,
        $code,
        $percent,
        (int)round($age / 60)
    ));
}

fwrite(STDOUT, "Test data for '" . $config['name'] . "' is ready.\n");

return 0;
