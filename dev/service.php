<?php

/**
 * Standalone counterpart of /bitrix/services/acme/discount/discount.php: it
 * bootstraps the harness, dispatches ?action=<name> to <name>Action() of the D7
 * controller and prints the same JSON envelope Engine would print.
 */

define('ACME_NO_LAYOUT', true);

require_once dirname(__DIR__) . '/local/bootstrap.php';

use Acme\Discount\Controller\DiscountController;

header('Content-Type: application/json; charset=utf-8');

$respond = static function (array $payload): void {
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
};

try {
    $action = (string)($_REQUEST['action'] ?? '');
    if ($action === '') {
        throw new RuntimeException('Не указан action.');
    }

    // Engine checks the CSRF token on POST requests; the contract is identical.
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
        && (string)($_REQUEST['sessid'] ?? '') !== bitrix_sessid()) {
        throw new RuntimeException('Неверная sessid.');
    }

    // Accept both bare ("getCode") and Engine-qualified
    // ("acme:discount.discount.getCode") action names; the real kernel maps the
    // qualified form onto this same method.
    if (strpos($action, '.') !== false) {
        $action = substr($action, strrpos($action, '.') + 1);
    }

    $method = $action . 'Action';
    if (!preg_match('/^[a-zA-Z]+$/', $action)) {
        throw new RuntimeException('Неизвестный action: ' . $action);
    }

    $controller = new DiscountController();
    $reflection = new ReflectionMethod($controller, $method);

    $arguments = [];
    foreach ($reflection->getParameters() as $parameter) {
        $name = $parameter->getName();

        if (!array_key_exists($name, $_REQUEST)) {
            if (!$parameter->isDefaultValueAvailable()) {
                throw new RuntimeException('Не передан параметр: ' . $name);
            }

            $arguments[] = $parameter->getDefaultValue();

            continue;
        }

        $value = $_REQUEST[$name];
        $arguments[] = in_array((string)$parameter->getType(), ['int', 'float'], true)
            ? (int)$value
            : (string)$value;
    }

    if (!$reflection->isPublic()) {
        throw new RuntimeException('Метод недоступен: ' . $method);
    }

    $respond([
        'status' => 'success',
        'data' => $reflection->invokeArgs($controller, $arguments),
        'errors' => [],
    ]);
} catch (Throwable $e) {
    $respond([
        'status' => 'error',
        'data' => null,
        'errors' => [['code' => 'EXCEPTION', 'message' => $e->getMessage()]],
    ]);
}
