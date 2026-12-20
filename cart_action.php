<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/cart_functions.php';

cartStartSession();

$isAjax = (
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
    || strpos(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false
);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = strtolower(trim((string)($_POST['action'] ?? $_GET['action'] ?? '')));

function sendCartResponse($isAjax, $ok, $message, $redirectTo, $cart = null, $statusCode = 200)
{
    if ($isAjax) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => $ok,
            'message' => $ok ? $message : null,
            'error' => $ok ? null : $message,
            'cart' => $cart,
        ]);
        exit;
    }

    $_SESSION['cart_flash'] = [
        'type' => $ok ? 'success' : 'danger',
        'text' => $message,
    ];
    header('Location: ' . $redirectTo);
    exit;
}

// Redirect guests to login before checkout, then return them to checkout after logging in
if ($action === 'checkout') {
    try {
        $summary = getCartSummary($pdo);

        if (empty($summary['items'])) {
            sendCartResponse(false, false, 'Your cart is empty. Add items before checking out.', 'cart.php');
        }
        if ($summary['has_issues']) {
            sendCartResponse(false, false, 'Please fix the stock or availability issues in your cart first.', 'cart.php');
        }

        if (getCurrentUserId() === null) {
            $_SESSION['redirect_after_login'] = 'member5/checkout.php';
            header('Location: member2/login.php?redirect=member5/checkout.php');
            exit;
        }

        header('Location: member5/checkout.php');
        exit;
    } catch (Throwable $e) {
        error_log('Checkout redirect error: ' . $e->getMessage());
        sendCartResponse(false, false, 'Unable to proceed to checkout right now.', 'cart.php');
    }
}

if ($method !== 'POST') {
    header('Location: cart.php');
    exit;
}

if (!verifyCartCsrf()) {
    sendCartResponse($isAjax, false, 'Invalid security token. Please refresh and try again.', 'cart.php', null, 403);
}

$rawProductId = $_POST['product_id'] ?? null;
$rawQuantity = $_POST['quantity'] ?? null;
$validPid = parseProductId($rawProductId);

try {
    if ($action === 'add') {
        $result = addToCart($pdo, $rawProductId, $rawQuantity ?? 1);
        $backUrl = $validPid !== null ? ('product.php?id=' . $validPid) : 'catalogue.php';
        if ($result['ok']) {
            sendCartResponse($isAjax, true, $result['message'], 'cart.php', $result['cart'], 200);
        }
        sendCartResponse($isAjax, false, $result['error'], $backUrl, getCartSummary($pdo), 422);
    } elseif ($action === 'update') {
        $result = updateCartQuantity($pdo, $rawProductId, $rawQuantity);
        if ($result['ok']) {
            sendCartResponse($isAjax, true, $result['message'], 'cart.php', $result['cart'], 200);
        }
        sendCartResponse($isAjax, false, $result['error'], 'cart.php', getCartSummary($pdo), 422);
    } elseif ($action === 'remove') {
        $result = removeFromCart($pdo, $rawProductId);
        if ($result['ok']) {
            sendCartResponse($isAjax, true, $result['message'], 'cart.php', $result['cart'], 200);
        }
        sendCartResponse($isAjax, false, $result['error'], 'cart.php', $result['cart'] ?? getCartSummary($pdo), 422);
    } elseif ($action === 'clear') {
        $result = clearCart($pdo);
        sendCartResponse($isAjax, true, $result['message'], 'cart.php', $result['cart'], 200);
    } else {
        sendCartResponse($isAjax, false, 'Invalid cart action.', 'cart.php', getCartSummary($pdo), 400);
    }
} catch (Throwable $e) {
    error_log('Cart action error: ' . $e->getMessage());
    sendCartResponse($isAjax, false, 'Something went wrong while updating your cart.', 'cart.php', null, 500);
}
