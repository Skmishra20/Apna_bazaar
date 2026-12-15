<?php
require_once __DIR__ . '/includes/auth.php';

$pdo = db();

$name = 'Apna Bazaar Admin';
$email = 'admin@apnabazaar.local';
$phone = '8530082142';
$password = 'Aadmin@20';

$q = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$q->execute([$email]);

if ($q->fetch()) {
    exit('Admin account already exists.');
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$q = $pdo->prepare("
    INSERT INTO users
    (name, email, phone, password_hash, role, status)
    VALUES (?, ?, ?, ?, 'ADMIN', 'ACTIVE')
");

$q->execute([
    $name,
    $email,
    $phone,
    $hash
]);

echo "Admin account created successfully.";
