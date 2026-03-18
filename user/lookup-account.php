<?php
/**
 * lookup-account.php
 * Returns JSON — called via fetch() in transfer.php
 * to preview the recipient name before submitting.
 */
require_once '../includes/db.php';
redirectIfNotLoggedIn();

header('Content-Type: application/json');

$account = sanitize($conn, $_GET['account'] ?? '');

if (strlen($account) !== 10) {
    echo json_encode(['found' => false]);
    exit();
}

$stmt = $conn->prepare("SELECT first_name, last_name, account_type, status FROM users WHERE account_number = ?");
$stmt->bind_param("s", $account);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user || $user['status'] !== 'Active') {
    echo json_encode(['found' => false]);
    exit();
}

$name     = $user['first_name'] . ' ' . $user['last_name'];
$initials = strtoupper(substr($user['first_name'],0,1) . substr($user['last_name'],0,1));

echo json_encode([
    'found'    => true,
    'name'     => htmlspecialchars($name),
    'initials' => $initials,
    'type'     => htmlspecialchars($user['account_type']),
]);
