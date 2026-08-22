<?php
// API endpoint to get message details
header('Content-Type: application/json');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$isAdmin = (($_SESSION['role'] ?? null) === 'admin') || isset($_SESSION['admin_id']);
if (!$isAdmin) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/../admin/db-config.php';

if (!isset($conn) || $conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

$schemaErrors = ensureRequiredTables($conn, ['contact_messages']);
if (!empty($schemaErrors)) {
    http_response_code(500);
    echo json_encode(['error' => implode(' | ', $schemaErrors)]);
    exit;
}

// Get message ID from request
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid message ID']);
    exit;
}

// Fetch message from database
$stmt = $conn->prepare("SELECT * FROM contact_messages WHERE id = ?");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'Query failed']);
    exit;
}

$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['error' => 'Message not found']);
    $stmt->close();
    exit;
}

$message = $result->fetch_assoc();
$stmt->close();

// Update message status to 'read'
$updateStmt = $conn->prepare("UPDATE contact_messages SET status='read' WHERE id = ?");
if ($updateStmt) {
    $updateStmt->bind_param('i', $id);
    $updateStmt->execute();
    $updateStmt->close();
}

// Format the response
$response = [
    'id' => $message['id'],
    'name' => $message['name'],
    'email' => $message['email'],
    'phone' => $message['phone'],
    'subject' => $message['subject'],
    'message' => $message['message'],
    'created_at' => date('M d, Y \a\t H:i', strtotime($message['created_at'])),
    'status' => $message['status']
];

echo json_encode($response);
$conn->close();
?>
