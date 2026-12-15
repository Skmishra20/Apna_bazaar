<?php

require_once __DIR__.'/../includes/auth.php';
require_role('SHOPKEEPER');

$pdo = db();
$userId = (int)user()['id'];

// Get shop
$q = $pdo->prepare("
    SELECT id, shop_name
    FROM shops
    WHERE owner_id = ?
    LIMIT 1
");
$q->execute([$userId]);
$shop = $q->fetch();

if (!$shop) {
    exit('No shop found for this shopkeeper.');
}

$shopId = (int)$shop['id'];
// Get available delivery partners
$partnerQuery = $pdo->query("
    SELECT dp.id, u.name, dp.vehicle_type
    FROM delivery_partners dp
    JOIN users u ON u.id = dp.id
    WHERE dp.availability = 'AVAILABLE'
      AND u.role = 'DELIVERY_PARTNER'
      AND u.status = 'ACTIVE'
    ORDER BY u.name
");
$availablePartners = $partnerQuery->fetchAll();

// Order statistics
$st = $pdo->prepare("
    SELECT o.status, COUNT(DISTINCT o.id) AS n
    FROM orders o
    JOIN order_items oi ON oi.order_id = o.id
    JOIN products p ON p.id = oi.product_id
    WHERE p.shop_id = ?
    GROUP BY o.status
");
$st->execute([$shopId]);

$stats = [];
foreach ($st as $r) {
    $stats[$r['status']] = (int)$r['n'];
}

// Recent orders with customer and address details
$q = $pdo->prepare("
    SELECT
        o.id,
        o.order_number,
        o.status,
        o.total,
        o.created_at,
        u.name AS customer_name,
        u.phone AS customer_phone,
        a.name AS address_name,
        a.mobile AS address_mobile,
        a.village,
        a.address_line,
        a.landmark,
        a.pincode,
        (
            SELECT COALESCE(SUM(oi2.quantity * oi2.purchase_price), 0)
            FROM order_items oi2
            JOIN products p2 ON p2.id = oi2.product_id
            WHERE oi2.order_id = o.id
              AND p2.shop_id = ?
        ) AS shop_total
    FROM orders o
    JOIN users u ON u.id = o.user_id
    LEFT JOIN addresses a ON a.id = o.address_id
    WHERE EXISTS (
        SELECT 1
        FROM order_items oi
        JOIN products p ON p.id = oi.product_id
        WHERE oi.order_id = o.id
          AND p.shop_id = ?
    )
    ORDER BY o.id DESC
    LIMIT 30
");

$q->execute([$shopId, $shopId]);
$orders = $q->fetchAll();

// Fetch product details for each order
$itemQuery = $pdo->prepare("
    SELECT
        oi.product_name,
        oi.unit,
        oi.quantity,
        oi.purchase_price
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    WHERE oi.order_id = ?
      AND p.shop_id = ?
");

$title = 'Shopkeeper';
include __DIR__.'/../includes/header.php';
?>

<div class="section-head">
    <div>
        <h2><?=e($shop['shop_name'])?></h2>
        <p class="muted">Order management</p>
    </div>

    <a class="btn secondary"
       href="/shopkeeper/products.php">
        Products
    </a>
</div>

<div class="stats">
    <div class="stat">
        <b><?=array_sum($stats)?></b>
        <span>Orders</span>
    </div>

    <div class="stat">
        <b><?=$stats['PLACED'] ?? 0?></b>
        <span>New</span>
    </div>

    <div class="stat">
        <b><?=$stats['PREPARING'] ?? 0?></b>
        <span>Preparing</span>
    </div>

    <div class="stat">
        <b><?=$stats['READY_FOR_PICKUP'] ?? 0?></b>
        <span>Ready</span>
    </div>
</div>

<div class="section-head">
    <h2>Recent orders</h2>
</div>

<?php if (!$orders): ?>

    <div class="card">
        <p class="muted">No orders yet.</p>
    </div>

<?php else: ?>

    <?php foreach ($orders as $o): ?>

        <?php
        $itemQuery->execute([$o['id'], $shopId]);
        $items = $itemQuery->fetchAll();

        $next = [
            'PLACED' => 'SHOP_ACCEPTED',
            'SHOP_ACCEPTED' => 'PREPARING',
            'PREPARING' => 'READY_FOR_PICKUP'
        ][$o['status']] ?? null;

        $buttonText = [
            'SHOP_ACCEPTED' => 'Accept',
            'PREPARING' => 'Prepare',
            'READY_FOR_PICKUP' => 'Mark ready'
        ][$next ?? ''] ?? '';
        ?>

        <div class="card" style="margin-bottom:18px">

            <div class="section-head">
                <div>
                    <h3><?=e($o['order_number'])?></h3>
                    <p class="muted">
                        <?=e($o['created_at'])?>
                    </p>
                </div>

                <span class="badge">
                    <?=e(order_status_label($o['status']))?>
                </span>
            </div>

            <hr>

            <h4>Customer details</h4>

            <p>
                <b><?=e($o['customer_name'])?></b>
            </p>

            <p>
                Mobile:
                <?=e($o['address_mobile'] ?: ($o['customer_phone'] ?? 'Not available'))?>
            </p>

            <h4>Delivery address</h4>

            <p>
                <?=e($o['address_name'] ?? '')?><br>
                <?=e($o['village'] ?? '')?>,
                <?=e($o['address_line'] ?? '')?><br>
                Landmark: <?=e($o['landmark'] ?? 'N/A')?><br>
                PIN: <?=e($o['pincode'] ?? '')?>
            </p>

            <hr>

            <h4>Ordered products</h4>

            <div class="table-wrap">
                <table class="table">
                    <tr>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Amount</th>
                    </tr>

                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <?=e($item['product_name'])?>
                            </td>
                            <td>
                                <?=e((string)$item['quantity'])?>
                                <?=e($item['unit'])?>
                            </td>
                            <td>
                                <?=money((float)$item['purchase_price'])?>
                            </td>
                            <td>
                                <?=money(
                                    (float)$item['purchase_price']
                                    * (int)$item['quantity']
                                )?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>

            <div style="text-align:right;margin-top:12px">
                <b>
                    Shop items total:
                    <?=money((float)$o['shop_total'])?>
                </b>
            </div>
            <?php if ($o['status'] === 'READY_FOR_PICKUP'): ?>

    <hr>
    <h4>Assign delivery partner</h4>

    <?php if ($availablePartners): ?>

        <form method="post"
              action="/api/orders/assign.php">

            <?=csrf_field()?>

            <input type="hidden"
                   name="order_id"
                   value="<?=e((string)$o['id'])?>">

            <select name="delivery_partner_id"
                    class="input"
                    required>
                <option value="">Select delivery partner</option>

                <?php foreach ($availablePartners as $partner): ?>
                    <option value="<?=e((string)$partner['id'])?>">
                        <?=e($partner['name'])?>
                        (<?=e($partner['vehicle_type'] ?? 'Vehicle not set')?>)
                    </option>
                <?php endforeach; ?>

            </select>

            <button class="btn" type="submit" style="margin-top:10px">
                Assign Delivery
            </button>
        </form>

    <?php else: ?>

        <p class="muted">No available delivery partners.</p>

    <?php endif; ?>

<?php endif; ?>
            <?php if ($next): ?>

                <form
                    method="post"
                    action="/api/orders/status.php"
                    style="margin-top:15px"
                >
                    <?=csrf_field()?>

                    <input type="hidden"
                           name="order_id"
                           value="<?=e((string)$o['id'])?>">

                    <input type="hidden"
                           name="to_status"
                           value="<?=e($next)?>">

                    <button class="btn" type="submit">
                        <?=$buttonText?>
                    </button>
                </form>

            <?php
         endif;
          ?>

        </div>

    <?php
     endforeach;
     ?>

<?php
 endif;
 ?>

<?php
 include __DIR__.'/../includes/footer.php';
 ?>
