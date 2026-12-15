<?php
declare(strict_types=1);

function e(?string $v): string
{
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}

function money(float $v): string
{
    return '₹' . number_format($v, 2);
}

function redirect(string $url): never
{
    header("Location: $url");
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Invalid CSRF token');
    }
}

function require_login(): void
{
    if (empty($_SESSION['user'])) {
        redirect('/login.php');
    }
}

function require_role(string $role): void
{
    require_login();

    if ($_SESSION['user']['role'] !== $role) {
        http_response_code(403);
        exit('Forbidden');
    }
}

function user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function status_class(string $s): string
{
    return strtolower(str_replace('_', '-', $s));
}

function order_status_label(string $s): string
{
    return ucwords(strtolower(str_replace('_', ' ', $s)));
}

function allowed_transition(string $role, string $from, string $to): bool
{
    $map = [
        'SHOPKEEPER' => [
            'PLACED' => 'SHOP_ACCEPTED',
            'SHOP_ACCEPTED' => 'PREPARING',
            'PREPARING' => 'READY_FOR_PICKUP'
        ],

        'DELIVERY_PARTNER' => [
            'DELIVERY_ASSIGNED' => 'PICKED_UP',
            'PICKED_UP' => 'OUT_FOR_DELIVERY',
            'OUT_FOR_DELIVERY' => 'DELIVERED'
        ],

        'ADMIN' => [
            'PLACED' => 'SHOP_ACCEPTED',
            'SHOP_ACCEPTED' => 'PREPARING',
            'PREPARING' => 'READY_FOR_PICKUP',
            'READY_FOR_PICKUP' => 'DELIVERY_ASSIGNED',
            'DELIVERY_ASSIGNED' => 'PICKED_UP',
            'PICKED_UP' => 'OUT_FOR_DELIVERY',
            'OUT_FOR_DELIVERY' => 'DELIVERED'
        ]
    ];

    return isset($map[$role][$from]) && $map[$role][$from] === $to;
}

function add_status(PDO $pdo, int $orderId, string $status, ?int $userId): void
{
    $pdo->prepare("
        INSERT INTO order_status_history(order_id, status, changed_by)
        VALUES (?, ?, ?)
    ")->execute([$orderId, $status, $userId]);

    $pdo->prepare("
        UPDATE orders
        SET status = ?, updated_at = NOW()
        WHERE id = ?
    ")->execute([$status, $orderId]);
}

function cart_count(PDO $pdo, int $userId): int
{
    $q = $pdo->prepare("
        SELECT COALESCE(SUM(quantity), 0)
        FROM cart_items ci
        JOIN carts c ON c.id = ci.cart_id
        WHERE c.user_id = ?
    ");

    $q->execute([$userId]);

    return (int) $q->fetchColumn();
}