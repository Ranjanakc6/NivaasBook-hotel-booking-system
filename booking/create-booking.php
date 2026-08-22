<?php
header('Content-Type: application/json');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../admin/db-config.php';

$schemaErrors = ensureRequiredTables($conn, ['hotel_bookings']);
$schemaErrors = array_merge(
    $schemaErrors,
    ensureRequiredColumns($conn, 'hotel_bookings', [
        'client_id' => 'INT NULL DEFAULT NULL',
    ])
);

if (!empty($schemaErrors)) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => implode(' | ', $schemaErrors),
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed',
    ]);
    exit;
}

$rawInput = file_get_contents('php://input');
$payload = json_decode($rawInput, true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$guestName = trim($payload['name'] ?? '');
$email = trim($payload['email'] ?? '');
$phone = trim($payload['phone'] ?? '');
$hotelName = trim($payload['hotel'] ?? '');
$roomType = trim($payload['roomType'] ?? '');
$checkInDate = trim($payload['checkin'] ?? '');
$checkOutDate = trim($payload['checkout'] ?? '');
$adults = (int) ($payload['adults'] ?? 0);
$children = (int) ($payload['children'] ?? 0);
$rooms = (int) ($payload['rooms'] ?? 0);
$totalPrice = (float) ($payload['totalPrice'] ?? 0);
$paymentMethod = trim($payload['paymentMethod'] ?? '');
$clientId = 0;

$sessionRole = $_SESSION['role'] ?? null;
$isClientSession = ($sessionRole === 'client') || isset($_SESSION['client_id']);
if ($isClientSession) {
    $clientId = (int) ($_SESSION['client_id'] ?? $_SESSION['user_id'] ?? 0);
    $sessionEmail = trim((string) ($_SESSION['user_email'] ?? ''));
    $sessionName = trim((string) ($_SESSION['user_name'] ?? ''));

    if ($sessionEmail !== '') {
        $email = $sessionEmail;
    }

    if ($guestName === '' && $sessionName !== '') {
        $guestName = $sessionName;
    }
}

if (
    $guestName === '' ||
    $email === '' ||
    $phone === '' ||
    $hotelName === '' ||
    $roomType === '' ||
    $checkInDate === '' ||
    $checkOutDate === '' ||
    $paymentMethod === ''
) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Missing required booking fields.',
    ]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid email address.',
    ]);
    exit;
}

if ($adults < 1 || $rooms < 1 || $children < 0 || $totalPrice <= 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid guest, room, or pricing values.',
    ]);
    exit;
}

$checkInTimestamp = strtotime($checkInDate);
$checkOutTimestamp = strtotime($checkOutDate);
if ($checkInTimestamp === false || $checkOutTimestamp === false || $checkOutTimestamp <= $checkInTimestamp) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid check-in/check-out dates.',
    ]);
    exit;
}

function generateBookingId(): string
{
    return 'BKG' . date('YmdHis') . random_int(1000, 9999);
}

$bookingId = generateBookingId();
$status = 'confirmed';
$totalGuests = $adults + $children;

$stmt = $conn->prepare(
    "INSERT INTO hotel_bookings (
        booking_id,
        client_id,
        guest_name,
        email,
        phone,
        hotel_name,
        room_type,
        check_in_date,
        check_out_date,
        number_of_guests,
        number_of_rooms,
        number_of_children,
        total_price,
        payment_method,
        status
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Booking insert statement could not be prepared.',
    ]);
    exit;
}

$stmt->bind_param(
    'sisssssssiiidss',
    $bookingId,
    $clientId,
    $guestName,
    $email,
    $phone,
    $hotelName,
    $roomType,
    $checkInDate,
    $checkOutDate,
    $totalGuests,
    $rooms,
    $children,
    $totalPrice,
    $paymentMethod,
    $status
);

if (!$stmt->execute()) {
    $stmt->close();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Unable to save booking right now.',
    ]);
    exit;
}

$stmt->close();

echo json_encode([
    'success' => true,
    'booking_id' => $bookingId,
    'status' => $status,
    'message' => 'Booking saved successfully.',
]);
