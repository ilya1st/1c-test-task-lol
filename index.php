<?php

/** Landing page of the standalone demo. */

require_once dirname(__DIR__) . '/local/bootstrap.php';

/** @var CMain $APPLICATION */
$APPLICATION->SetTitle('Тестовое задание: скидка по уникальному коду');
?>
<div style="max-width:34rem;margin:2rem auto;font-family:system-ui,sans-serif;color:#24292f">
    <h1>Скидка по уникальному коду</h1>
    <p>Demo-режим без 1С-Битрикс: код модуля, компонента и страницы тот же, что и
        в установке с CMS, а вместо ядра подключается обвязка из <code>dev/</code>.</p>
    <ul>
        <li><a href="/discount/">Страница получения кода скидки</a></li>
        <li><a href="/demo/">Сменить пользователя</a> (нужно, чтобы проверить чужой код)</li>
    </ul>
    <p style="color:#6a737d">JSON-эндпоинт компонента:
        <code>/bitrix/services/acme/discount/discount.php?action=getCode</code></p>
</div>
