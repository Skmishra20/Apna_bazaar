<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('CUSTOMER');

$pdo = db();
$userId = user()['id'];

// Fetch saved delivery addresses
$q = $pdo->prepare("
    SELECT *
    FROM addresses
    WHERE user_id = ?
    ORDER BY id DESC
");
$q->execute([$userId]);
$addresses = $q->fetchAll();

// Fetch cart items
$q = $pdo->prepare("
    SELECT
        ci.quantity,
        p.id,
        p.name,
        p.unit,
        p.price,
        p.discount_price,
        p.stock_quantity
    FROM cart_items ci
    JOIN carts c ON c.id = ci.cart_id
    JOIN products p ON p.id = ci.product_id
    WHERE c.user_id = ?
");
$q->execute([$userId]);
$items = $q->fetchAll();

// Redirect if cart is empty
if (!$items) {
    redirect('/customer/cart.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $addressId = (int)($_POST['address_id'] ?? 0);
    $payment = $_POST['payment_method'] ?? 'COD';

    // Verify address belongs to current customer
    $aq = $pdo->prepare("
        SELECT *
        FROM addresses
        WHERE id = ? AND user_id = ?
    ");
    $aq->execute([$addressId, $userId]);
    $address = $aq->fetch();

    if (!$address) {
        $error = 'Please select a valid delivery address.';
    } elseif ($payment !== 'COD') {
        $error = 'Currently only Cash on Delivery is available.';
    } else {

        try {

            $pdo->beginTransaction();

            $subtotal = 0;

            // Lock products and verify stock
            foreach ($items as &$item) {

                $productQuery = $pdo->prepare("
                    SELECT price, discount_price, stock_quantity, active
                    FROM products
                    WHERE id = ?
                    FOR UPDATE
                ");

                $productQuery->execute([$item['id']]);
                $product = $productQuery->fetch();

                if (
                    !$product ||
                    !$product['active'] ||
                    $item['quantity'] > $product['stock_quantity']
                ) {
                    throw new Exception(
                        'Stock changed. Please review your cart.'
                    );
                }

                $item['unit_price'] = (float)(
                    $product['discount_price'] ?? $product['price']
                );

                $subtotal += $item['unit_price'] * $item['quantity'];
            }

            unset($item);

            // Calculate total
            $delivery = 10;
            $total = $subtotal + $delivery;

            // Create order number
            $orderNumber = 'AB'
                . date('ymdHis')
                . random_int(10, 99);

            // Create order with delivery address snapshot
            $orderQuery = $pdo->prepare("
                INSERT INTO orders
                (
                    order_number,
                    user_id,
                    address_id,
                    delivery_name,
                    delivery_mobile,
                    delivery_village,
                    delivery_address_line,
                    delivery_landmark,
                    delivery_pincode,
                    subtotal,
                    delivery_charge,
                    total,
                    payment_method,
                    status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'PLACED')
            ");

            $orderQuery->execute([
                $orderNumber,
                $userId,
                $addressId,
                $address['name'],
                $address['mobile'],
                $address['village'],
                $address['address_line'],
                $address['landmark'],
                $address['pincode'],
                $subtotal,
                $delivery,
                $total,
                $payment
            ]);

            $orderId = (int)$pdo->lastInsertId();

            // Create order items and reduce stock
            foreach ($items as $item) {

                $insertItem = $pdo->prepare("
                    INSERT INTO order_items
                    (
                        order_id,
                        product_id,
                        product_name,
                        unit,
                        quantity,
                        purchase_price
                    )
                    SELECT ?, id, name, unit, ?, ?
                    FROM products
                    WHERE id = ?
                ");

                $insertItem->execute([
                    $orderId,
                    $item['quantity'],
                    $item['unit_price'],
                    $item['id']
                ]);

                $updateStock = $pdo->prepare("
                    UPDATE products
                    SET stock_quantity = stock_quantity - ?
                    WHERE id = ?
                ");

                $updateStock->execute([
                    $item['quantity'],
                    $item['id']
                ]);
            }

            // Record order status history
            $historyQuery = $pdo->prepare("
                INSERT INTO order_status_history
                (order_id, status, changed_by)
                VALUES (?, 'PLACED', ?)
            ");

            $historyQuery->execute([
                $orderId,
                $userId
            ]);

            // Clear customer's cart
            $clearCart = $pdo->prepare("
                DELETE ci
                FROM cart_items ci
                JOIN carts c ON c.id = ci.cart_id
                WHERE c.user_id = ?
            ");

            $clearCart->execute([$userId]);

            // Commit transaction
            $pdo->commit();

            // Redirect to customer orders
            redirect(
                '/customer/orders.php'
            );
        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $e->getMessage();
        }
    }
}

$title = 'Checkout';
include __DIR__ . '/../includes/header.php';
?>

<div class="form-card" style="max-width:650px">

    <h2>Checkout</h2>

    <?php if ($error): ?>
        <div class="notice error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="post">

        <?= csrf_field() ?>

        <h3>Delivery address</h3>

        <?php if (!$addresses): ?>

            <div class="notice">
                Add an address before checkout.
                <br><br>
                <a href="/customer/profile.php">
                    Add delivery address
                </a>
            </div>

        <?php else: ?>

            <?php foreach ($addresses as $address): ?>

                <label class="card"
                    style="display:block;margin:8px 0">

                    <input
                        type="radio"
                        name="address_id"
                        value="<?= e((string)$address['id']) ?>"
                        required>

                    <b><?= e($address['name']) ?></b>
                    · <?= e($address['mobile']) ?>

                    <br>

                    <span class="muted">
                        <?= e(
                            $address['village'] . ' ' .
                                $address['address_line'] . ' ' .
                                $address['landmark'] . ' ' .
                                $address['pincode']
                        ) ?>
                    </span>

                </label>

            <?php endforeach; ?>

        <?php endif; ?>

        <h3>Payment method</h3>

        <label class="card" style="display:block">

            <input
                type="radio"
                name="payment_method"
                value="COD"
                checked>

            Cash on Delivery

        </label>

        <label class="card"
            style="display:block;margin-top:8px;opacity:.55">

            <input type="radio" disabled>

            UPI — Coming soon

        </label>

        <button
            class="btn"
            type="submit"
            style="width:100%;margin-top:15px"
            <?= !$addresses ? 'disabled' : '' ?>>
            Place Order
        </button>

    </form>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>