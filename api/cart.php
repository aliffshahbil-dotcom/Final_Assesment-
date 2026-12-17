<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/cart_functions.php';

cartStartSession();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($method === 'GET') {
        echo json_encode([
            'ok' => true,
            'message' => null,
            'error' => null,
            'cart' => getCartSummary($pdo),
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
        exit;
    }

    if ($method !== 'POST') {
        http_response_code(405);
        echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
        exit;
    }

    // Read JSON body from Fetch API or regular POST fields
    $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
    if (strpos($contentType, 'application/json') !== false) {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Invalid JSON request.']);
            exit;
        }
    } else {
        $data = $_POST;
    }

    $csrfToken = $data['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!verifyCartCsrf($csrfToken)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Invalid security token. Please refresh the page.']);
        exit;
    }

    $action = strtolower(trim((string)($data['action'] ?? '')));
    $productId = $data['product_id'] ?? null;
    $quantity = $data['quantity'] ?? null;

    if ($action === 'add') {
        $result = addToCart($pdo, $productId, $quantity ?? 1);
    } elseif ($action === 'update') {
        $result = updateCartQuantity($pdo, $productId, $quantity);
    } elseif ($action === 'remove') {
        $result = removeFromCart($pdo, $productId);
    } elseif ($action === 'clear') {
        $result = clearCart($pdo);
    } else {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'Invalid cart action.',
            'cart' => getCartSummary($pdo),
        ]);
        exit;
    }

    if (!$result['ok']) {
        http_response_code(422);
        echo json_encode([
            'ok' => false,
            'message' => null,
            'error' => $result['error'] ?? 'Could not update cart.',
            'cart' => $result['cart'] ?? getCartSummary($pdo),
        ]);
        exit;
    }

    echo json_encode([
        'ok' => true,
        'message' => $result['message'] ?? 'Cart updated.',
        'error' => null,
        'cart' => $result['cart'],
    ]);
} catch (Throwable $e) {
    error_log('Cart API error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => null,
        'error' => 'Server error while updating your cart. Please try again.',
    ]);
}
