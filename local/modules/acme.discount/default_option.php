<?php

/**
 * Defaults for the module options. Read by \Bitrix\Main\Config\Option::get()
 * when an option has no value in b_option, so the windows below can be changed
 * without a deployment (via /admin or \Bitrix\Main\Config\Option::set()).
 *
 * No B_PROLOG_INCLUDED guard on purpose: this is a data file that is also read
 * from CLI scripts and tests.
 */

return [
    // Seconds. A repeated request inside this window returns the code that was
    // issued before instead of a new one ("в течение 1 часа — старая скидка").
    "reuse_ttl" => 3600,
    // Seconds. After that period a code stops being accepted by the check form.
    "validity_ttl" => 10800,
];
