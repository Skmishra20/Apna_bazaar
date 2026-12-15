<?php

require_once __DIR__ . '/../includes/auth.php';
require_role('CUSTOMER');

$pdo = db();
$userId = (int) user()['id'];

$cartUrl = '/customer/cart.php';

// Handle quantity changes and removal.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $itemId = (int) ($_POST['item_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    try {

        if ($itemId < 1) {
            throw new Exception('Invalid cart item.');
        }

        $pdo->beginTransaction();

        // Verify that this cart item belongs to the logged-in customer.
        $q = $pdo->prepare("
            SELECT ci.id, ci.quantity,
                   p.stock_quantity, p.active
            FROM cart_items ci
            JOIN carts c ON c.id = ci.cart_id
            JOIN products p ON p.id = ci.product_id
            WHERE ci.id = ? AND c.user_id = ?
            FOR UPDATE
        ");

        $q->execute([$itemId, $userId]);
        $item = $q->fetch();

        if (!$item) {
            throw new Exception('Cart item not found.');
        }

        if ($action === 'remove') {

            $q = $pdo->prepare("
                DELETE FROM cart_items
                WHERE id = ?
            ");

            $q->execute([$itemId]);

            $_SESSION['cart_message'] = 'Product removed from cart.';

        } elseif ($action === 'increase') {

            if (!$item['active']) {
                throw new Exception('This product is unavailable.');
            }

            $newQuantity = (int) $item['quantity'] + 1;

            if ($newQuantity > (int) $item['stock_quantity']) {
                throw new Exception('Not enough stock available.');
            }

            $q = $pdo->prepare("
                UPDATE cart_items
                SET quantity = ?
                WHERE id = ?
            ");

            $q->execute([$newQuantity, $itemId]);

            $_SESSION['cart_message'] = 'Quantity increased.';

        } elseif ($action === 'decrease') {

            $newQuantity = (int) $item['quantity'] - 1;

            if ($newQuantity <= 0) {

                $q = $pdo->prepare("
                    DELETE FROM cart_items
                    WHERE id = ?
                ");

                $q->execute([$itemId]);

                $_SESSION['cart_message'] = 'Product removed from cart.';

            } else {

                $q = $pdo->prepare("
                    UPDATE cart_items
                    SET quantity = ?
                    WHERE id = ?
                ");

                $q->execute([$newQuantity, $itemId]);

                $_SESSION['cart_message'] = 'Quantity decreased.';
            }

        } else {
            throw new Exception('Invalid cart action.');
        }

        $pdo->commit();

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $_SESSION['cart_message'] = $e instanceof Exception
            ? $e->getMessage()
            : 'Unable to update cart.';

    }

    header('Location: ' . $cartUrl);
    exit;
}

// Fetch customer's cart items.
$q = $pdo->prepare("
    SELECT
        ci.id,
        ci.quantity,
        p.name,
        p.unit,
        p.price,
        p.discount_price,
        p.stock_quantity,
        p.emoji,
        p.active
    FROM cart_items ci
    JOIN carts c ON c.id = ci.cart_id
    JOIN products p ON p.id = ci.product_id
    WHERE c.user_id = ?
    ORDER BY ci.id DESC
");

$q->execute([$userId]);
$items = $q->fetchAll();

// Calculate totals.
$subtotal = 0;

foreach ($items as $i) {
    $price = (float) (
        $i['discount_price'] ?? $i['price']
    );

    $subtotal += $price * (int) $i['quantity'];
}

$delivery = $subtotal > 0 ? 10 : 0;
$total = $subtotal + $delivery;

$title = 'My Cart';

include __DIR__ . '/../includes/header.php';

?>

<div class="section-head">
    <div>
        <h2>Your Shopping Cart</h2>
        <div class="muted">
            <?= count($items) ?> different products
        </div>
    </div>

    <a class="btn secondary"
       href="/customer/products.php">
        Continue Shopping
    </a>
</div>

<?php if (!empty($_SESSION['cart_message'])): ?>

    <div class="notice">
        <?= e($_SESSION['cart_message']) ?>
    </div>

    <?php unset($_SESSION['cart_message']); ?>

<?php endif; ?>


<?php if (!$items): ?>

    <div class="empty">

        <div style="font-size:55px;margin-bottom:12px">
            🛒
        </div>

        <h3>Your cart is empty!</h3>

        <p>Add some fresh groceries to get started.</p>

        <a class="btn"
           href="/customer/products.php">
            Browse Groceries
        </a>

    </div>

<?php else: ?>

    <div style="display:grid;grid-template-columns:minmax(0,1fr) minmax(260px,350px);gap:20px;align-items:start">

        <div>

            <?php foreach ($items as $i): ?>

                <?php
                    $price = (float) (
                        $i['discount_price'] ?? $i['price']
                    );

                    $itemTotal = $price * (int) $i['quantity'];
                ?>

                <div class="card order-card">

                    <div style="display:flex;gap:15px;align-items:center">

                        <div style="
                            width:75px;
                            height:75px;
                            flex-shrink:0;
                            display:grid;
                            place-items:center;
                            background:#f0f7f2;
                            border-radius:14px;
                            font-size:36px;
                        ">
                            <?= e($i['emoji'] ?: '🛒') ?>
                        </div>

                        <div style="flex:1;min-width:0">

                            <b><?= e($i['name']) ?></b>

                            <div class="muted">
                                <?= e($i['unit']) ?>
                            </div>

                            <div class="price">
                                <?= money($price) ?>
                            </div>

                            <div class="muted">
                                <?= money($itemTotal) ?> total
                            </div>

                        </div>

                    </div>

                    <hr>

                    <div style="
                        display:flex;
                        justify-content:space-between;
                        align-items:center;
                        gap:12px;
                        flex-wrap:wrap;
                    ">

                        <div>

                            <div class="muted">
                                Quantity
                            </div>

                            <div class="actions" style="margin-top:6px">

                                <form method="post">
                                    <?= csrf_field() ?>

                                    <input type="hidden"
                                           name="item_id"
                                           value="<?= (int)$i['id'] ?>">

                                    <button class="btn secondary"
                                            type="submit"
                                            name="action"
                                            value="decrease">
                                        −
                                    </button>
                                </form>

                                <b style="padding:8px 12px">
                                    <?= (int)$i['quantity'] ?>
                                </b>

                                <form method="post">
                                    <?= csrf_field() ?>

                                    <input type="hidden"
                                           name="item_id"
                                           value="<?= (int)$i['id'] ?>">

                                    <button class="btn"
                                            type="submit"
                                            name="action"
                                            value="increase"
                                            <?= (
                                                !$i['active'] ||
                                                (int)$i['quantity'] >=
                                                (int)$i['stock_quantity']
                                            ) ? 'disabled' : '' ?>>
                                        +
                                    </button>
                                </form>

                            </div>

                            <div class="muted" style="margin-top:6px">
                                Stock: <?= (int)$i['stock_quantity'] ?>
                            </div>

                        </div>

                        <form method="post">

                            <?= csrf_field() ?>

                            <input type="hidden"
                                   name="item_id"
                                   value="<?= (int)$i['id'] ?>">

                            <button class="btn danger"
                                    type="submit"
                                    name="action"
                                    value="remove">
                                Remove
                            </button>

                        </form>

                    </div>

                    <?php if (!$i['active']): ?>
                        <div class="notice error">
                            This product is currently unavailable.
                            Remove it before checkout.
                        </div>
                    <?php elseif ((int)$i['stock_quantity'] < (int)$i['quantity']): ?>
                        <div class="notice error">
                            Only <?= (int)$i['stock_quantity'] ?>
                            units are currently available.
                            Reduce the quantity before checkout.
                        </div>
                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        </div>


        <div class="card" style="position:sticky;top:85px">

            <h3 style="margin-top:0">
                Order Summary
            </h3>

            <div style="display:flex;justify-content:space-between;margin:12px 0">
                <span class="muted">Subtotal</span>
                <b><?= money($subtotal) ?></b>
            </div>

            <div style="display:flex;justify-content:space-between;margin:12px 0">
                <span class="muted">Delivery Charge</span>
                <b><?= money($delivery) ?></b>
            </div>

            <hr>

            <div style="
                display:flex;
                justify-content:space-between;
                font-size:19px;
                margin:15px 0;
            ">
                <b>Total</b>
                <b style="color:#12834b">
                    <?= money($total) ?>
                </b>
            </div>

            <?php
                $checkoutAllowed = true;

                foreach ($items as $i) {
                    if (
                        !$i['active'] ||
                        (int)$i['quantity'] >
                        (int)$i['stock_quantity']
                    ) {
                        $checkoutAllowed = false;
                        break;
                    }
                }
            ?>

            <?php if ($checkoutAllowed): ?>

                <a class="btn"
                   style="width:100%;margin-top:10px"
                   href="/customer/checkout.php">
                    Proceed to Checkout →
                </a>

            <?php else: ?>

                <button class="btn" style="width:100%" disabled>
                    Update Cart Before Checkout
                </button>

            <?php endif; ?>

            <p class="muted" style="text-align:center;margin-top:12px">
                Secure checkout · Cash on Delivery
            </p>

        </div>

    </div>

<?php endif; ?>


<nav class="bottom-nav">
    <a href="/">Home</a>
    <a href="/customer/products.php">Categories</a>
    <a href="/customer/cart.php">Cart</a>
    <a href="/customer/orders.php">Orders</a>
    <a href="/customer/profile.php">Profile</a>
</nav>

<?php include __DIR__ . '/../includes/footer.php'; ?>
