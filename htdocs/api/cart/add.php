<?php

require_once __DIR__ . '/../../includes/auth.php';

require_role('CUSTOMER');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function json_response($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

// Only POST requests are allowed.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    json_response([
        'ok' => false,
        'message' => 'Method not allowed'
    ], 405);
}

// Verify CSRF token.
if (
    !hash_equals(
        $_SESSION['csrf'] ?? '',
        $_POST['csrf'] ?? ''
    )
) {
    json_response([
        'ok' => false,
        'message' => 'Invalid request'
    ], 419);
}

$pdo = db();
$uid = (int) user()['id'];
$pid = (int) ($_POST['product_id'] ?? 0);

if ($pid < 1) {
    json_response([
        'ok' => false,
        'message' => 'Invalid product'
    ], 400);
}

try {

    $pdo->beginTransaction();

    // Lock product row and check current stock.
    $q = $pdo->prepare("
        SELECT id, stock_quantity, active
        FROM products
        WHERE id = ?
        FOR UPDATE
    ");

    $q->execute([$pid]);
    $product = $q->fetch();

    if (
        !$product ||
        !$product['active'] ||
        (int) $product['stock_quantity'] < 1
    ) {
        throw new Exception('Product unavailable');
    }

    // Find customer's cart.
    $q = $pdo->prepare("
        SELECT id
        FROM carts
        WHERE user_id = ?
        FOR UPDATE
    ");

    $q->execute([$uid]);
    $cart = $q->fetch();

    // Create cart if it does not exist.
    if (!$cart) {

        $q = $pdo->prepare("
            INSERT INTO carts (user_id)
            VALUES (?)
        ");

        $q->execute([$uid]);

        $cartId = (int) $pdo->lastInsertId();

    } else {
        $cartId = (int) $cart['id'];
    }

    // Check whether product already exists in cart.
    $q = $pdo->prepare("
        SELECT id, quantity
        FROM cart_items
        WHERE cart_id = ? AND product_id = ?
        FOR UPDATE
    ");

    $q->execute([$cartId, $pid]);
    $item = $q->fetch();

    if ($item) {

        // Prevent quantity from exceeding available stock.
        if (
            (int) $item['quantity'] + 1 >
            (int) $product['stock_quantity']
        ) {
            throw new Exception('Not enough stock');
        }

        $q = $pdo->prepare("
            UPDATE cart_items
            SET quantity = quantity + 1
            WHERE id = ?
        ");

        $q->execute([(int) $item['id']]);

    } else {

        $q = $pdo->prepare("
            INSERT INTO cart_items
                (cart_id, product_id, quantity)
            VALUES (?, ?, 1)
        ");

        $q->execute([$cartId, $pid]);
    }

    $pdo->commit();

    json_response([
        'ok' => true,
        'message' => 'Product added to cart'
    ]);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Apna Bazaar add-to-cart error: ' . $e->getMessage());

    $message = $e instanceof Exception
        ? $e->getMessage()
        : 'Unable to add product to cart';

    json_response([
        'ok' => false,
        'message' => $message
    ], 400);
}
