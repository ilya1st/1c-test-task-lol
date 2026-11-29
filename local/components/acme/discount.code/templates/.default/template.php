<?php

/**
 * @global array $arResult
 * @global array $arParams
 */

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

$messages = [
    'discountLabel' => Loc::getMessage('ACME_DISCOUNT_LBL_YOUR_DISCOUNT'),
    'checkLabel' => Loc::getMessage('ACME_DISCOUNT_LBL_DISCOUNT'),
    'codeLabel' => Loc::getMessage('ACME_DISCOUNT_LBL_CODE'),
    'unavailable' => Loc::getMessage('ACME_DISCOUNT_UNAVAILABLE'),
    'error' => Loc::getMessage('ACME_DISCOUNT_ERROR_REQUEST'),
];

$result = is_array($arResult['RESULT'] ?? null) ? $arResult['RESULT'] : null;
$sessid = function_exists('bitrix_sessid') ? bitrix_sessid() : '';
?>
<div
    class="acme-discount"
    data-acme-discount
    data-endpoint="<?= htmlspecialchars($arResult['ENDPOINT'], ENT_QUOTES) ?>"
    data-action-get="<?= htmlspecialchars($arResult['ACTION_GET'] ?? 'getCode', ENT_QUOTES) ?>"
    data-action-check="<?= htmlspecialchars($arResult['ACTION_CHECK'] ?? 'checkCode', ENT_QUOTES) ?>"
    data-sessid="<?= htmlspecialchars($sessid, ENT_QUOTES) ?>"
    data-code-field="<?= htmlspecialchars($arResult['CODE_FIELD'], ENT_QUOTES) ?>"
    data-messages="<?= htmlspecialchars(json_encode($messages, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>"
>
    <h1 class="acme-discount__title"><?= Loc::getMessage('ACME_DISCOUNT_TITLE') ?></h1>

    <section class="acme-discount__card">
        <form method="post" action="" data-form="issue">
            <input type="hidden" name="acme_discount_action" value="get">
            <input type="hidden" name="sessid" value="<?= htmlspecialchars($sessid, ENT_QUOTES) ?>">
            <button type="submit" class="acme-discount__button" data-button="issue">
                <?= Loc::getMessage('ACME_DISCOUNT_BUTTON_ISSUE') ?>
            </button>
            <p class="acme-discount__hint">
                <?= Loc::getMessage(
                    'ACME_DISCOUNT_HINT_REUSE',
                    ['#HOURS#' => $arResult['REUSE_HOURS']]
                ) ?>
            </p>
        </form>

        <div class="acme-discount__result" data-result="issue"><?php
            if ($result !== null && $result['kind'] === 'get') {
                if (!empty($result['error'])) {
                    ?><p class="acme-discount__error"><?= Loc::getMessage('ACME_DISCOUNT_ERROR_SESSION') ?></p><?php
                } else {
                    ?><p><?= Loc::getMessage(
                        'ACME_DISCOUNT_LBL_YOUR_DISCOUNT'
                    ) ?> — <b><?= (int)$result['percent'] ?>%</b></p>
                    <p data-role="issued-code"><?= Loc::getMessage('ACME_DISCOUNT_LBL_CODE') ?>:
                        <b class="acme-discount__code"><?= htmlspecialchars($result['code'], ENT_QUOTES) ?></b></p><?php
                }
            }
        ?></div>
    </section>

    <section class="acme-discount__card">
        <form method="post" action="" data-form="check">
            <input type="hidden" name="acme_discount_action" value="check">
            <input type="hidden" name="sessid" value="<?= htmlspecialchars($sessid, ENT_QUOTES) ?>">
            <label class="acme-discount__field">
                <span><?= Loc::getMessage('ACME_DISCOUNT_CODE_INPUT_LABEL') ?></span>
                <input
                    type="text"
                    name="<?= htmlspecialchars($arResult['CODE_FIELD'], ENT_QUOTES) ?>"
                    data-input="code"
                    autocomplete="off"
                    placeholder="A1B2-C3D4"
                >
            </label>
            <button type="submit" class="acme-discount__button acme-discount__button--ghost" data-button="check">
                <?= Loc::getMessage('ACME_DISCOUNT_BUTTON_CHECK') ?>
            </button>
            <p class="acme-discount__hint">
                <?= Loc::getMessage(
                    'ACME_DISCOUNT_HINT_VALIDITY',
                    ['#HOURS#' => $arResult['VALIDITY_HOURS']]
                ) ?>
            </p>
        </form>

        <div class="acme-discount__result" data-result="check"><?php
            if ($result !== null && $result['kind'] === 'check') {
                if (!empty($result['error'])) {
                    ?><p class="acme-discount__error"><?= Loc::getMessage('ACME_DISCOUNT_ERROR_SESSION') ?></p><?php
                } elseif (!empty($result['available'])) {
                    ?><p><?= Loc::getMessage('ACME_DISCOUNT_LBL_DISCOUNT') ?> — <b><?= (int)$result['percent'] ?>%</b></p><?php
                } else {
                    ?><p class="acme-discount__error"><?= Loc::getMessage('ACME_DISCOUNT_UNAVAILABLE') ?></p><?php
                }
            }
        ?></div>
    </section>

    <style>
        .acme-discount { max-width: 34rem; margin: 2rem auto; font-family: system-ui, sans-serif; }
        .acme-discount__title { font-size: 1.5rem; margin-bottom: 1rem; }
        .acme-discount__card { border: 1px solid #dfe3e8; border-radius: .75rem; padding: 1.25rem; margin-bottom: 1rem; background: #fff; }
        .acme-discount__button { font: inherit; font-weight: 600; padding: .6rem 1.2rem; border-radius: .5rem; border: 1px solid #2f6feb; background: #2f6feb; color: #fff; cursor: pointer; }
        .acme-discount__button--ghost { background: #fff; color: #2f6feb; }
        .acme-discount__button[disabled] { opacity: .6; cursor: progress; }
        .acme-discount__field { display: block; margin-bottom: .75rem; }
        .acme-discount__field input { font: inherit; padding: .5rem .75rem; border: 1px solid #c9d1d9; border-radius: .5rem; min-width: 12rem; text-transform: uppercase; }
        .acme-discount__hint { color: #6a737d; font-size: .85rem; margin: .75rem 0 0; }
        .acme-discount__result:not(:empty) { border-top: 1px dashed #dfe3e8; margin-top: 1rem; padding-top: .75rem; }
        .acme-discount__code { letter-spacing: .08em; font-family: ui-monospace, monospace; }
        .acme-discount__error { color: #c62828; }
    </style>

    <script>
        (function () {
            var root = document.querySelector('[data-acme-discount]');
            if (!root) { return; }

            var messages = JSON.parse(root.dataset.messages);
            var endpoint = root.dataset.endpoint;
            var codeInput = root.querySelector('[data-input="code"]');

            function render(name, html) {
                var target = root.querySelector('[data-result="' + name + '"]');
                if (target) { target.innerHTML = html; }
            }

            function request(action, payload) {
                var body = new URLSearchParams(payload || {});
                body.set('action', action);
                body.set('sessid', root.dataset.sessid);

                return fetch(endpoint, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'},
                    body: body.toString()
                }).then(function (response) { return response.json(); });
            }

            function on(name, handler) {
                var form = root.querySelector('[data-form="' + name + '"]');
                if (!form) { return; }

                form.addEventListener('submit', function (event) {
                    event.preventDefault();

                    var button = form.querySelector('[data-button]');
                    if (button) { button.disabled = true; }

                    handler(form).catch(function () {
                        render(name === 'issue' ? 'issue' : 'check', '<p class="acme-discount__error">' + messages.error + '</p>');
                    }).then(function () {
                        if (button) { button.disabled = false; }
                    });
                });
            }

            on('issue', function () {
                return request(root.dataset.actionGet || 'getCode').then(function (json) {
                    if (json.status !== 'success') {
                        render('issue', '<p class="acme-discount__error">' + messages.error + '</p>');
                        return;
                    }

                    var html = '<p>' + messages.discountLabel + ' — <b>' + json.data.percent + '%</b></p>'
                        + '<p>' + messages.codeLabel + ': <b class="acme-discount__code">' + json.data.code + '</b></p>';
                    render('issue', html);

                    if (codeInput && !codeInput.value) { codeInput.value = json.data.code; }
                });
            });

            on('check', function (form) {
                var input = form.querySelector('[name="' + root.dataset.codeField + '"]');

                return request(root.dataset.actionCheck || 'checkCode', {code: input ? input.value : ''}).then(function (json) {
                    if (json.status !== 'success') {
                        render('check', '<p class="acme-discount__error">' + messages.error + '</p>');
                        return;
                    }

                    render(
                        'check',
                        json.data.available
                            ? '<p>' + messages.checkLabel + ' — <b>' + json.data.percent + '%</b></p>'
                            : '<p class="acme-discount__error">' + messages.unavailable + '</p>'
                    );
                });
            });
        })();
    </script>
</div>
