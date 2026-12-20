<?php
// Shared shopping cart helper functions (guest session + member database)

define('CART_MAX_QTY_PER_PRODUCT', 10);
define('CART_DELIVERY_FEE', 10.00);
define('CART_FREE_DELIVERY_MIN', 200.00);

function cartStartSession()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

function getCurrentUserId()
{
    cartStartSession();
    $id = $_SESSION['User_ID'] ?? $_SESSION['user_id'] ?? null;
    if ($id !== null && ctype_digit((string)$id) && (int)$id > 0) {
        return (int)$id;
    }
    return null;
}

function verifyCartCsrf($token = null)
{
    cartStartSession();
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if ($token === null) {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    }
    return $sessionToken !== '' && is_string($token) && hash_equals($sessionToken, $token);
}

// Validate quantity strictly: whole number >= 1 (rejects 0, negatives, decimals, text)
function validateCartQuantity($rawQty)
{
    if (!is_scalar($rawQty)) {
        return ['ok' => false, 'value' => null, 'error' => 'Please enter a valid whole number for quantity.'];
    }

    $qtyText = trim((string)$rawQty);
    if ($qtyText === '') {
        return ['ok' => false, 'value' => null, 'error' => 'Quantity cannot be empty.'];
    }

    if (preg_match('/^[+-]?\d*\.\d+$/', $qtyText)) {
        return ['ok' => false, 'value' => null, 'error' => 'Quantity must be a whole number (decimals are not allowed).'];
    }

    if (preg_match('/^-\d+$/', $qtyText)) {
        return ['ok' => false, 'value' => null, 'error' => 'Quantity cannot be negative. Minimum is 1.'];
    }

    if (preg_match('/^0+$/', $qtyText)) {
        return ['ok' => false, 'value' => null, 'error' => 'Quantity must be at least 1. Click Remove to delete an item.'];
    }

    if (!preg_match('/^[1-9]\d*$/', $qtyText)) {
        return ['ok' => false, 'value' => null, 'error' => 'Quantity must be a positive whole number.'];
    }

    if (strlen($qtyText) > 9) {
        return ['ok' => false, 'value' => null, 'error' => 'Maximum ' . CART_MAX_QTY_PER_PRODUCT . ' units per product allowed per order.'];
    }

    return ['ok' => true, 'value' => (int)$qtyText, 'error' => null];
}

function parseProductId($rawId)
{
    if (!is_scalar($rawId)) {
        return null;
    }
    $idText = trim((string)$rawId);
    if (!preg_match('/^[1-9]\d*$/', $idText) || strlen($idText) > 9) {
        return null;
    }
    return (int)$idText;
}

function isProductAvailable($product)
{
    $stock = (int)($product['Stock'] ?? 0);
    $status = strtolower(trim((string)($product['Availability'] ?? '')));
    return $stock > 0 && $status === 'available';
}

function getProductById(PDO $pdo, $productId)
{
    $stmt = $pdo->prepare("
        SELECT p.Product_ID, p.Product_Name, p.Price, p.Stock, p.Image, p.Availability,
               c.Category_Name
        FROM products p
        LEFT JOIN categories c ON p.Category_ID = c.Category_ID
        WHERE p.Product_ID = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $productId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function getOrCreateCartId(PDO $pdo, $userId, $createIfMissing = false)
{
    $stmt = $pdo->prepare("SELECT Carts_ID FROM carts WHERE User_ID = :uid ORDER BY Carts_ID ASC LIMIT 1");
    $stmt->execute([':uid' => $userId]);
    $cartId = $stmt->fetchColumn();

    if ($cartId !== false) {
        return (int)$cartId;
    }
    if (!$createIfMissing) {
        return null;
    }

    $insert = $pdo->prepare("INSERT INTO carts (User_ID) VALUES (:uid)");
    $insert->execute([':uid' => $userId]);
    return (int)$pdo->lastInsertId();
}

// Read guest cart [product_id => quantity] directly from PHP session
function getGuestCartMap()
{
    cartStartSession();
    $map = [];
    if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $key => $entry) {
            $pid = is_array($entry) ? (int)($entry['product_id'] ?? $key) : (int)$key;
            $qty = is_array($entry) ? (int)($entry['qty'] ?? $entry['quantity'] ?? 0) : (int)$entry;
            if ($pid > 0 && $qty > 0) {
                $map[$pid] = ($map[$pid] ?? 0) + $qty;
            }
        }
    }
    return $map;
}

// Returns [product_id => quantity] from session (guest) or database (logged-in member)
function getCartItemsMap(PDO $pdo, $userId = null)
{
    $userId = $userId ?? getCurrentUserId();

    if ($userId === null) {
        return getGuestCartMap();
    }

    $cartId = getOrCreateCartId($pdo, $userId, false);
    if ($cartId === null) {
        return [];
    }

    $stmt = $pdo->prepare("
        SELECT Product_ID, SUM(Quantity) AS total_qty
        FROM carts_item
        WHERE Carts_ID = :cid AND Product_ID IS NOT NULL
        GROUP BY Product_ID
        ORDER BY MIN(Carts_Item_ID) ASC
    ");
    $stmt->execute([':cid' => $cartId]);

    $map = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $pid = (int)$row['Product_ID'];
        $qty = (int)$row['total_qty'];
        if ($pid > 0 && $qty > 0) {
            $map[$pid] = $qty;
        }
    }
    return $map;
}

function saveGuestCartMap($map)
{
    cartStartSession();
    $_SESSION['cart'] = [];
    foreach ($map as $pid => $qty) {
        $pid = (int)$pid;
        $qty = (int)$qty;
        if ($pid > 0 && $qty > 0) {
            $_SESSION['cart'][$pid] = ['product_id' => $pid, 'qty' => $qty];
        }
    }
}

function saveDbCartItem(PDO $pdo, $cartId, $productId, $quantity)
{
    $check = $pdo->prepare("SELECT Carts_Item_ID FROM carts_item WHERE Carts_ID = :cid AND Product_ID = :pid ORDER BY Carts_Item_ID ASC");
    $check->execute([':cid' => $cartId, ':pid' => $productId]);
    $ids = $check->fetchAll(PDO::FETCH_COLUMN);

    if (!empty($ids)) {
        $upd = $pdo->prepare("UPDATE carts_item SET Quantity = :qty WHERE Carts_Item_ID = :item_id");
        $upd->execute([':qty' => $quantity, ':item_id' => (int)$ids[0]]);

        if (count($ids) > 1) {
            $extraIds = array_slice($ids, 1);
            $in = implode(',', array_fill(0, count($extraIds), '?'));
            $pdo->prepare("DELETE FROM carts_item WHERE Carts_Item_ID IN ($in)")->execute($extraIds);
        }
    } else {
        $ins = $pdo->prepare("INSERT INTO carts_item (Carts_ID, Product_ID, Quantity) VALUES (:cid, :pid, :qty)");
        $ins->execute([':cid' => $cartId, ':pid' => $productId, ':qty' => $quantity]);
    }

    $pdo->prepare("UPDATE carts SET Updated_At = CURRENT_TIMESTAMP WHERE Carts_ID = :cid")
        ->execute([':cid' => $cartId]);
}

function deleteCartItemStorage(PDO $pdo, $productId, $userId = null)
{
    $userId = $userId ?? getCurrentUserId();

    if ($userId === null) {
        $map = getGuestCartMap();
        if (!isset($map[$productId])) {
            return false;
        }
        unset($map[$productId]);
        saveGuestCartMap($map);
        return true;
    }

    $cartId = getOrCreateCartId($pdo, $userId, false);
    if ($cartId === null) {
        return false;
    }

    $del = $pdo->prepare("DELETE FROM carts_item WHERE Carts_ID = :cid AND Product_ID = :pid");
    $del->execute([':cid' => $cartId, ':pid' => $productId]);

    if ($del->rowCount() > 0) {
        $pdo->prepare("UPDATE carts SET Updated_At = CURRENT_TIMESTAMP WHERE Carts_ID = :cid")
            ->execute([':cid' => $cartId]);
        return true;
    }
    return false;
}

// Calculate all cart prices, delivery fee (Rule 5), and totals on the server
function getCartSummary(PDO $pdo, $userId = null)
{
    $userId = $userId ?? getCurrentUserId();
    $qtyMap = getCartItemsMap($pdo, $userId);

    $items = [];
    $subtotal = 0.00;
    $totalUnits = 0;
    $hasIssues = false;

    if (!empty($qtyMap)) {
        $productIds = array_keys($qtyMap);
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));

        $stmt = $pdo->prepare("
            SELECT p.Product_ID, p.Product_Name, p.Price, p.Stock, p.Image, p.Availability,
                   c.Category_Name
            FROM products p
            LEFT JOIN categories c ON p.Category_ID = c.Category_ID
            WHERE p.Product_ID IN ($placeholders)
        ");
        $stmt->execute($productIds);

        $products = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $products[(int)$row['Product_ID']] = $row;
        }

        foreach ($qtyMap as $pid => $qty) {
            if (!isset($products[$pid])) {
                deleteCartItemStorage($pdo, $pid, $userId);
                continue;
            }

            $p = $products[$pid];
            $unitPrice = round((float)$p['Price'], 2);
            $stock = (int)$p['Stock'];
            $available = isProductAvailable($p);
            $maxOrderable = $available ? min($stock, CART_MAX_QTY_PER_PRODUCT) : 0;
            $lineSubtotal = round($unitPrice * $qty, 2);

            $issue = null;
            if (!$available) {
                $issue = 'This product is currently unavailable or out of stock. Please remove it to proceed.';
                $hasIssues = true;
            } elseif ($qty > $stock) {
                $issue = "Only {$stock} unit(s) left in stock. Please reduce the quantity.";
                $hasIssues = true;
            } elseif ($qty > CART_MAX_QTY_PER_PRODUCT) {
                $issue = 'Maximum ' . CART_MAX_QTY_PER_PRODUCT . ' units per product allowed per order.';
                $hasIssues = true;
            }

            $items[] = [
                'product_id' => $pid,
                'name' => $p['Product_Name'],
                'category_name' => $p['Category_Name'] ?? 'Handicraft',
                'image' => !empty($p['Image']) ? $p['Image'] : 'assets/images/logo.jpg',
                'unit_price' => $unitPrice,
                'unit_price_formatted' => number_format($unitPrice, 2),
                'quantity' => $qty,
                'stock' => $stock,
                'availability' => $p['Availability'] ?? '',
                'is_available' => $available,
                'max_orderable' => $maxOrderable,
                'line_subtotal' => $lineSubtotal,
                'line_subtotal_formatted' => number_format($lineSubtotal, 2),
                'issue' => $issue,
            ];

            $subtotal = round($subtotal + $lineSubtotal, 2);
            $totalUnits += $qty;
        }
    }

    // Business Rule 5: RM10 delivery, free for orders RM200 or more
    if (empty($items)) {
        $deliveryFee = 0.00;
        $freeDelivery = false;
        $amountLeft = CART_FREE_DELIVERY_MIN;
    } else {
        $freeDelivery = ($subtotal >= CART_FREE_DELIVERY_MIN);
        $deliveryFee = $freeDelivery ? 0.00 : CART_DELIVERY_FEE;
        $amountLeft = $freeDelivery ? 0.00 : round(CART_FREE_DELIVERY_MIN - $subtotal, 2);
    }

    $grandTotal = round($subtotal + $deliveryFee, 2);

    return [
        'is_logged_in' => ($userId !== null),
        'items' => $items,
        'item_lines' => count($items),
        'total_units' => $totalUnits,
        'subtotal' => $subtotal,
        'subtotal_formatted' => number_format($subtotal, 2),
        'delivery_fee' => $deliveryFee,
        'delivery_fee_formatted' => number_format($deliveryFee, 2),
        'free_delivery_threshold' => CART_FREE_DELIVERY_MIN,
        'free_delivery_qualified' => $freeDelivery,
        'amount_to_free_delivery' => $amountLeft,
        'amount_to_free_delivery_formatted' => number_format($amountLeft, 2),
        'grand_total' => $grandTotal,
        'grand_total_formatted' => number_format($grandTotal, 2),
        'has_issues' => $hasIssues,
        'can_checkout' => (!empty($items) && !$hasIssues),
    ];
}

function getCartBadgeCount($pdo = null)
{
    $userId = getCurrentUserId();

    if ($userId !== null && $pdo instanceof PDO) {
        try {
            $stmt = $pdo->prepare("
                SELECT COALESCE(SUM(ci.Quantity), 0)
                FROM carts c
                JOIN carts_item ci ON c.Carts_ID = ci.Carts_ID
                WHERE c.User_ID = :uid
            ");
            $stmt->execute([':uid' => $userId]);
            return (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log('Cart badge error: ' . $e->getMessage());
            return 0;
        }
    }

    cartStartSession();
    $count = 0;
    if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $item) {
            $count += is_array($item) ? (int)($item['qty'] ?? $item['quantity'] ?? 0) : (int)$item;
        }
    }
    return $count;
}

function addToCart(PDO $pdo, $rawProductId, $rawQty, $userId = null)
{
    $productId = parseProductId($rawProductId);
    if ($productId === null) {
        return ['ok' => false, 'error' => 'Invalid product selected.'];
    }

    $qtyCheck = validateCartQuantity($rawQty);
    if (!$qtyCheck['ok']) {
        return ['ok' => false, 'error' => $qtyCheck['error']];
    }
    $addQty = $qtyCheck['value'];

    $product = getProductById($pdo, $productId);
    if (!$product) {
        return ['ok' => false, 'error' => 'Product not found.'];
    }

    $name = $product['Product_Name'];
    $stock = (int)$product['Stock'];

    // Business Rule 2: Zero stock or unavailable items cannot be added
    if (!isProductAvailable($product)) {
        return ['ok' => false, 'error' => "Sorry, \"{$name}\" is currently unavailable or out of stock."];
    }

    $userId = $userId ?? getCurrentUserId();
    $currentMap = getCartItemsMap($pdo, $userId);
    $existingQty = $currentMap[$productId] ?? 0;
    $newQty = $existingQty + $addQty;
    $maxAllowed = min($stock, CART_MAX_QTY_PER_PRODUCT);

    // Business Rule 1: Cannot exceed available stock or 10 units per product
    if ($newQty > $maxAllowed) {
        if ($stock < CART_MAX_QTY_PER_PRODUCT) {
            $msg = $existingQty > 0
                ? "You already have {$existingQty} in your cart. Only {$stock} unit(s) of \"{$name}\" available in stock."
                : "Only {$stock} unit(s) of \"{$name}\" available in stock.";
        } else {
            $msg = $existingQty > 0
                ? "You already have {$existingQty} in your cart. Maximum " . CART_MAX_QTY_PER_PRODUCT . " units of \"{$name}\" allowed per order."
                : "Maximum " . CART_MAX_QTY_PER_PRODUCT . " units of \"{$name}\" allowed per order.";
        }
        return ['ok' => false, 'error' => $msg];
    }

    if ($userId === null) {
        $currentMap[$productId] = $newQty;
        saveGuestCartMap($currentMap);
    } else {
        $cartId = getOrCreateCartId($pdo, $userId, true);
        saveDbCartItem($pdo, $cartId, $productId, $newQty);
    }

    return [
        'ok' => true,
        'message' => "Added {$addQty} x \"{$name}\" to your cart.",
        'cart' => getCartSummary($pdo, $userId),
    ];
}

function updateCartQuantity(PDO $pdo, $rawProductId, $rawQty, $userId = null)
{
    $productId = parseProductId($rawProductId);
    if ($productId === null) {
        return ['ok' => false, 'error' => 'Invalid product specified.'];
    }

    $qtyCheck = validateCartQuantity($rawQty);
    if (!$qtyCheck['ok']) {
        return ['ok' => false, 'error' => $qtyCheck['error']];
    }
    $newQty = $qtyCheck['value'];

    $userId = $userId ?? getCurrentUserId();
    $currentMap = getCartItemsMap($pdo, $userId);

    if (!isset($currentMap[$productId])) {
        return ['ok' => false, 'error' => 'That item is not in your cart.'];
    }

    $product = getProductById($pdo, $productId);
    if (!$product) {
        deleteCartItemStorage($pdo, $productId, $userId);
        return ['ok' => false, 'error' => 'Product no longer exists and was removed from your cart.'];
    }

    $name = $product['Product_Name'];
    $stock = (int)$product['Stock'];

    if (!isProductAvailable($product)) {
        return ['ok' => false, 'error' => "\"{$name}\" is currently unavailable or out of stock. Please remove it."];
    }

    if ($newQty > $stock && $stock <= CART_MAX_QTY_PER_PRODUCT) {
        return ['ok' => false, 'error' => "Cannot order {$newQty} unit(s). Only {$stock} unit(s) of \"{$name}\" available in stock."];
    }

    if ($newQty > CART_MAX_QTY_PER_PRODUCT) {
        return ['ok' => false, 'error' => "Maximum " . CART_MAX_QTY_PER_PRODUCT . " units of \"{$name}\" allowed per order."];
    }

    if ($newQty > $stock) {
        return ['ok' => false, 'error' => "Cannot order {$newQty} unit(s). Only {$stock} unit(s) of \"{$name}\" available in stock."];
    }

    if ($userId === null) {
        $currentMap[$productId] = $newQty;
        saveGuestCartMap($currentMap);
    } else {
        $cartId = getOrCreateCartId($pdo, $userId, true);
        saveDbCartItem($pdo, $cartId, $productId, $newQty);
    }

    return [
        'ok' => true,
        'message' => "Updated \"{$name}\" quantity to {$newQty}.",
        'cart' => getCartSummary($pdo, $userId),
    ];
}

function removeFromCart(PDO $pdo, $rawProductId, $userId = null)
{
    $productId = parseProductId($rawProductId);
    if ($productId === null) {
        return ['ok' => false, 'error' => 'Invalid product specified.'];
    }

    $userId = $userId ?? getCurrentUserId();
    $removed = deleteCartItemStorage($pdo, $productId, $userId);

    if (!$removed) {
        return [
            'ok' => false,
            'error' => 'Item not found in your cart.',
            'cart' => getCartSummary($pdo, $userId),
        ];
    }

    return [
        'ok' => true,
        'message' => 'Item removed from your cart.',
        'cart' => getCartSummary($pdo, $userId),
    ];
}

function clearCart(PDO $pdo, $userId = null)
{
    $userId = $userId ?? getCurrentUserId();

    if ($userId === null) {
        cartStartSession();
        $_SESSION['cart'] = [];
    } else {
        $cartId = getOrCreateCartId($pdo, $userId, false);
        if ($cartId !== null) {
            $pdo->prepare("DELETE FROM carts_item WHERE Carts_ID = :cid")->execute([':cid' => $cartId]);
            $pdo->prepare("UPDATE carts SET Updated_At = CURRENT_TIMESTAMP WHERE Carts_ID = :cid")->execute([':cid' => $cartId]);
        }
    }

    return [
        'ok' => true,
        'message' => 'Your shopping cart has been cleared.',
        'cart' => getCartSummary($pdo, $userId),
    ];
}

// Transfer guest session cart items into member's database cart after login
function mergeGuestCartToMember(PDO $pdo, $userId)
{
    cartStartSession();
    $guestMap = getGuestCartMap();

    if (empty($guestMap) || $userId <= 0) {
        return ['merged_count' => 0, 'adjusted' => false, 'skipped_unavailable' => 0];
    }

    $mergedCount = 0;
    $adjusted = false;
    $skipped = 0;

    $ownTransaction = !$pdo->inTransaction();
    try {
        if ($ownTransaction) {
            $pdo->beginTransaction();
        }

        $cartId = getOrCreateCartId($pdo, $userId, true);
        $existingMap = getCartItemsMap($pdo, $userId);

        foreach ($guestMap as $productId => $guestQty) {
            $product = getProductById($pdo, $productId);
            if (!$product || !isProductAvailable($product)) {
                $skipped++;
                continue;
            }

            $maxAllowed = min((int)$product['Stock'], CART_MAX_QTY_PER_PRODUCT);
            $desiredQty = ($existingMap[$productId] ?? 0) + $guestQty;
            $finalQty = min($desiredQty, $maxAllowed);

            if ($finalQty < $desiredQty) {
                $adjusted = true;
            }

            if ($finalQty > 0) {
                saveDbCartItem($pdo, $cartId, $productId, $finalQty);
                $existingMap[$productId] = $finalQty;
                $mergedCount++;
            }
        }

        if ($ownTransaction) {
            $pdo->commit();
        }

        $_SESSION['cart'] = [];

        if ($adjusted || $skipped > 0) {
            $_SESSION['cart_flash'] = [
                'type' => 'warning',
                'text' => 'Your guest cart was transferred to your account. Some quantities were adjusted to match available stock or the 10-unit limit.',
            ];
        } elseif ($mergedCount > 0) {
            $_SESSION['cart_flash'] = [
                'type' => 'success',
                'text' => 'Your shopping cart items have been transferred to your account.',
            ];
        }
    } catch (Throwable $e) {
        if ($ownTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Guest cart merge error: ' . $e->getMessage());
    }

    return [
        'merged_count' => $mergedCount,
        'adjusted' => $adjusted,
        'skipped_unavailable' => $skipped,
    ];
}


// Allow only safe internal pages when redirecting back from member2/login.php
function getSafeLoginRedirect($target)
{
    $allowed = [
        'member5/checkout.php' => '../member5/checkout.php',
        'cart.php' => '../cart.php',
        'catalogue.php' => '../catalogue.php',
        'profile.php' => 'profile.php',
    ];

    $key = trim((string)$target);

    // Default destination after normal login
    return $allowed[$key] ?? '../catalogue.php';
}
