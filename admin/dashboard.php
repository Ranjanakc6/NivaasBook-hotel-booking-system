<?php
declare(strict_types=1);

require_once __DIR__ . '/check-session.php';
require_once __DIR__ . '/db-config.php';

function dashboardRedirect(array $params = []): void
{
    $filtered = array_filter(
        $params,
        static fn ($value): bool => $value !== null && $value !== ''
    );
    $query = $filtered ? ('?' . http_build_query($filtered)) : '';
    header("Location: dashboard.php{$query}");
    exit;
}

function sanitizeSection(?string $section): string
{
    $allowed = ['bookings', 'users', 'hotels'];
    $section = trim((string) $section);
    return in_array($section, $allowed, true) ? $section : '';
}

function normalizeBookingStatus(?string $status): string
{
    $status = strtolower(trim((string) $status));
    $allowed = ['confirmed', 'pending', 'cancelled'];
    return in_array($status, $allowed, true) ? $status : 'pending';
}

function normalizeAvailability(?string $availability): string
{
    $availability = strtolower(trim((string) $availability));
    return $availability === 'unavailable' ? 'unavailable' : 'available';
}

function fetchRows(mysqli $conn, string $sql): array
{
    $result = $conn->query($sql);
    if (!$result instanceof mysqli_result) {
        return [];
    }

    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    return $rows;
}

function countByTable(mysqli $conn, string $tableName): int
{
    $escapedTable = nivaasEscapeIdentifier($tableName);
    $result = $conn->query("SELECT COUNT(*) AS c FROM {$escapedTable}");
    if (!$result instanceof mysqli_result) {
        return 0;
    }
    $row = $result->fetch_assoc();
    return (int) ($row['c'] ?? 0);
}

function normalizeHotelPayload(array $input): array
{
    $name = trim((string) ($input['name'] ?? ''));
    $location = trim((string) ($input['location'] ?? ''));
    $description = trim((string) ($input['description'] ?? ''));
    $priceRange = trim((string) ($input['price_range'] ?? ''));
    $rating = (float) ($input['rating'] ?? 0);
    $reviews = (int) ($input['reviews'] ?? 0);
    $imageUrl = trim((string) ($input['image_url'] ?? ''));
    $address = trim((string) ($input['address'] ?? ''));
    $phone = trim((string) ($input['phone'] ?? ''));
    $email = trim((string) ($input['email'] ?? ''));
    $availability = normalizeAvailability((string) ($input['availability'] ?? 'available'));
    $status = $availability === 'available' ? 'active' : 'inactive';

    if ($name === '' || $location === '') {
        return [null, 'Hotel name and location are required.'];
    }

    if ($rating < 0 || $rating > 5) {
        return [null, 'Rating must be between 0 and 5.'];
    }

    if ($reviews < 0) {
        return [null, 'Reviews count cannot be negative.'];
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return [null, 'Hotel email is not valid.'];
    }

    if ($description === '') {
        $description = 'No description provided.';
    }

    return [[
        'name' => $name,
        'location' => $location,
        'description' => $description,
        'price_range' => $priceRange,
        'rating' => $rating,
        'reviews' => $reviews,
        'image_url' => $imageUrl,
        'address' => $address,
        'phone' => $phone,
        'email' => $email,
        'availability' => $availability,
        'status' => $status,
    ], ''];
}

function normalizeUploadError(int $errorCode): string
{
    return match ($errorCode) {
        UPLOAD_ERR_OK => '',
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Uploaded image is too large.',
        UPLOAD_ERR_PARTIAL => 'Image upload was interrupted. Please try again.',
        UPLOAD_ERR_NO_FILE => '',
        default => 'Image upload failed. Please try again.',
    };
}

function storeHotelImageUpload(?array $file, string $hotelName): array
{
    if (!is_array($file) || !isset($file['error'])) {
        return ['', ''];
    }

    $errorCode = (int) $file['error'];
    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return ['', ''];
    }

    $uploadError = normalizeUploadError($errorCode);
    if ($uploadError !== '') {
        return ['', $uploadError];
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['', 'Uploaded image could not be verified.'];
    }

    $maxBytes = 8 * 1024 * 1024;
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        return ['', 'Image size must be between 1 byte and 8 MB.'];
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'image/avif' => 'avif',
    ];
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'];

    $mime = '';
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower((string) $finfo->file($tmpName));
    }
    $originalName = strtolower((string) ($file['name'] ?? ''));
    $originalExt = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $extFromMime = $allowedMimes[$mime] ?? '';

    if ($extFromMime === '' && !in_array($originalExt, $allowedExts, true)) {
        return ['', 'Only image files are allowed (png, jpg, jpeg, webp, gif, avif).'];
    }

    $finalExt = $extFromMime !== '' ? $extFromMime : ($originalExt === 'jpeg' ? 'jpg' : $originalExt);
    if ($finalExt === '') {
        $finalExt = 'jpg';
    }

    $uploadDirRelative = 'admin/images/hotels';
    $uploadDirAbsolute = dirname(__DIR__) . DIRECTORY_SEPARATOR . $uploadDirRelative;
    if (!is_dir($uploadDirAbsolute) && !mkdir($uploadDirAbsolute, 0755, true) && !is_dir($uploadDirAbsolute)) {
        return ['', 'Failed to create hotel image upload directory.'];
    }

    $safeBase = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $hotelName), '-'));
    if ($safeBase === '') {
        $safeBase = 'hotel';
    }

    $fileName = $safeBase . '-' . date('YmdHis') . '-' . random_int(1000, 9999) . '.' . $finalExt;
    $targetAbsolute = $uploadDirAbsolute . DIRECTORY_SEPARATOR . $fileName;

    if (!move_uploaded_file($tmpName, $targetAbsolute)) {
        return ['', 'Could not save uploaded image file.'];
    }

    $relativePath = $uploadDirRelative . '/' . $fileName;
    return [$relativePath, ''];
}

function deleteManagedHotelImage(string $imagePath): void
{
    $imagePath = ltrim(trim($imagePath), '/');
    $managedPrefix = 'admin/images/hotels/';
    if ($imagePath === '' || strncmp($imagePath, $managedPrefix, strlen($managedPrefix)) !== 0) {
        return;
    }

    $absolutePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $imagePath);
    if (is_file($absolutePath)) {
        @unlink($absolutePath);
    }
}

function dashboardImageSrc(string $imagePath): string
{
    $imagePath = trim($imagePath);
    if ($imagePath === '') {
        return '';
    }

    if (preg_match('/^(https?:)?\/\//i', $imagePath) === 1 || str_starts_with($imagePath, 'data:image/')) {
        return $imagePath;
    }

    return '../' . ltrim($imagePath, '/');
}

function seedDefaultHotels(mysqli $conn): void
{
    $count = countByTable($conn, 'hotels');
    if ($count > 0) {
        return;
    }

    $defaults = [
        [
            'name' => 'Vingreli village resort',
            'location' => 'Dang, Nepal',
            'description' => 'Traditional resort set in the heart of Dang Valley.',
            'rating' => 4.5,
            'reviews' => 245,
            'image_url' => 'admin/images/vigreli.jpeg',
            'price_range' => 'Rs.1500-4500 / night',
        ],
        [
            'name' => 'Hotel Mala Inn',
            'location' => 'Kathmandu, Nepal',
            'description' => 'Modern comfort with local hospitality.',
            'rating' => 3.5,
            'reviews' => 189,
            'image_url' => 'admin/images/malaan.jpg',
            'price_range' => 'Rs.5000-6500 / night',
        ],
        [
            'name' => 'Aloft Hotel',
            'location' => 'Kathmandu, Nepal',
            'description' => 'Contemporary luxury hotel with premium amenities.',
            'rating' => 4.0,
            'reviews' => 367,
            'image_url' => 'admin/images/Aloft.jpg',
            'price_range' => 'Rs.20,000+ / night',
        ],
        [
            'name' => 'Pokhara Grande Hotel',
            'location' => 'Pokhara, Nepal',
            'description' => 'Lakeside hotel with mountain views.',
            'rating' => 4.6,
            'reviews' => 412,
            'image_url' => 'admin/images/Pokhara Grande.jpg',
            'price_range' => 'Rs.9000+ / night',
        ],
        [
            'name' => 'Hotel Mystic Mountain',
            'location' => 'Nagarkot, Nepal',
            'description' => 'Panoramic Himalayan retreat.',
            'rating' => 4.0,
            'reviews' => 213,
            'image_url' => 'admin/images/Mystic.jpg',
            'price_range' => 'Rs.13000+ / night',
        ],
        [
            'name' => 'Pauwa hotel',
            'location' => 'Chitwan, Nepal',
            'description' => 'Jungle lodge with safari access.',
            'rating' => 3.8,
            'reviews' => 156,
            'image_url' => 'admin/images/pauwa.jpeg',
            'price_range' => 'Rs.1500-2000 / night',
        ],
        [
            'name' => 'Lumbini green hotel',
            'location' => 'Rupandehi, Nepal',
            'description' => 'Luxury hotel near Lumbini.',
            'rating' => 5.0,
            'reviews' => 298,
            'image_url' => 'admin/images/lumbini.webp',
            'price_range' => 'Rs.5000-7000 / night',
        ],
        [
            'name' => 'Sarangkot Mountain Lodge',
            'location' => 'Pokhara, Nepal',
            'description' => 'Premium mountain lodge with sunrise view.',
            'rating' => 5.0,
            'reviews' => 189,
            'image_url' => 'admin/images/sarangkot-mountain-lodge.jpg',
            'price_range' => 'Rs.28000+ / night',
        ],
    ];

    $stmt = $conn->prepare(
        "INSERT INTO hotels
        (name, location, description, rating, reviews, image_url, address, phone, email, price_range, availability, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );

    if (!$stmt) {
        return;
    }

    foreach ($defaults as $hotel) {
        $name = $hotel['name'];
        $location = $hotel['location'];
        $description = $hotel['description'];
        $rating = (float) $hotel['rating'];
        $reviews = (int) $hotel['reviews'];
        $imageUrl = $hotel['image_url'];
        $address = '';
        $phone = '';
        $email = '';
        $priceRange = $hotel['price_range'];
        $availability = 'available';
        $status = 'active';

        $stmt->bind_param(
            'sssdisssssss',
            $name,
            $location,
            $description,
            $rating,
            $reviews,
            $imageUrl,
            $address,
            $phone,
            $email,
            $priceRange,
            $availability,
            $status
        );
        $stmt->execute();
    }

    $stmt->close();
}

function fmtDate(?string $dateTime): string
{
    $dateTime = trim((string) $dateTime);
    if ($dateTime === '' || $dateTime === '0000-00-00 00:00:00') {
        return 'Never';
    }
    $timestamp = strtotime($dateTime);
    if ($timestamp === false) {
        return $dateTime;
    }
    return date('Y-m-d H:i', $timestamp);
}

$schemaErrors = ensureRequiredTables($conn, ['hotel_bookings', 'client_users', 'admin_users', 'hotels']);

if (empty($schemaErrors)) {
    $schemaErrors = array_merge(
        $schemaErrors,
        ensureRequiredColumns($conn, 'admin_users', [
            'last_login_at' => 'DATETIME NULL DEFAULT NULL',
            'login_count' => 'INT NOT NULL DEFAULT 0',
        ]),
        ensureRequiredColumns($conn, 'client_users', [
            'last_login_at' => 'DATETIME NULL DEFAULT NULL',
            'login_count' => 'INT NOT NULL DEFAULT 0',
        ]),
        ensureRequiredColumns($conn, 'hotel_bookings', [
            'client_id' => 'INT NULL DEFAULT NULL',
        ]),
        ensureRequiredColumns($conn, 'hotels', [
            'price_range' => "VARCHAR(120) DEFAULT ''",
            'availability' => "ENUM('available', 'unavailable') DEFAULT 'available'",
        ])
    );
}

if (empty($schemaErrors)) {
    seedDefaultHotels($conn);
}

$noticeMessage = trim((string) ($_GET['notice'] ?? ''));
$errorMessage = trim((string) ($_GET['error'] ?? ''));
$activeSection = sanitizeSection((string) ($_GET['section'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($schemaErrors)) {
    $action = trim((string) ($_POST['action'] ?? ''));
    $redirectSection = sanitizeSection((string) ($_POST['redirect_section'] ?? ''));
    $redirectParams = [];
    if ($redirectSection !== '') {
        $redirectParams['section'] = $redirectSection;
    }

    if ($action === 'update_booking_status') {
        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $status = normalizeBookingStatus((string) ($_POST['status'] ?? 'pending'));

        if ($bookingId <= 0) {
            $redirectParams['error'] = 'Invalid booking selected.';
            dashboardRedirect($redirectParams);
        }

        $stmt = $conn->prepare('UPDATE hotel_bookings SET status = ? WHERE id = ?');
        if (!$stmt) {
            $redirectParams['error'] = 'Could not prepare booking update.';
            dashboardRedirect($redirectParams);
        }
        $stmt->bind_param('si', $status, $bookingId);
        $ok = $stmt->execute();
        $stmt->close();

        $redirectParams[$ok ? 'notice' : 'error'] = $ok ? 'Booking status updated.' : 'Unable to update booking status.';
        dashboardRedirect($redirectParams);
    }

    if ($action === 'create_hotel') {
        [$payload, $validationError] = normalizeHotelPayload($_POST);
        if ($payload === null) {
            $redirectParams['error'] = $validationError;
            dashboardRedirect($redirectParams);
        }

        [$uploadedImagePath, $uploadError] = storeHotelImageUpload($_FILES['hotel_image_file'] ?? null, $payload['name']);
        if ($uploadError !== '') {
            $redirectParams['error'] = $uploadError;
            dashboardRedirect($redirectParams);
        }
        if ($uploadedImagePath !== '') {
            $payload['image_url'] = $uploadedImagePath;
        }
        if ($payload['image_url'] === '') {
            $redirectParams['error'] = 'Please choose an image file from your device or enter image path.';
            dashboardRedirect($redirectParams);
        }

        $stmt = $conn->prepare(
            "INSERT INTO hotels
            (name, location, description, rating, reviews, image_url, address, phone, email, price_range, availability, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        if (!$stmt) {
            $redirectParams['error'] = 'Could not prepare hotel create query.';
            dashboardRedirect($redirectParams);
        }

        $stmt->bind_param(
            'sssdisssssss',
            $payload['name'],
            $payload['location'],
            $payload['description'],
            $payload['rating'],
            $payload['reviews'],
            $payload['image_url'],
            $payload['address'],
            $payload['phone'],
            $payload['email'],
            $payload['price_range'],
            $payload['availability'],
            $payload['status']
        );
        $ok = $stmt->execute();
        $stmt->close();

        $redirectParams[$ok ? 'notice' : 'error'] = $ok ? 'Hotel added successfully.' : 'Unable to add hotel.';
        dashboardRedirect($redirectParams);
    }

    if ($action === 'update_hotel') {
        $hotelId = (int) ($_POST['hotel_id'] ?? 0);
        [$payload, $validationError] = normalizeHotelPayload($_POST);
        $existingImageUrl = trim((string) ($_POST['existing_image_url'] ?? ''));

        if ($hotelId <= 0) {
            $redirectParams['error'] = 'Invalid hotel selected for update.';
            dashboardRedirect($redirectParams);
        }
        if ($payload === null) {
            $redirectParams['error'] = $validationError;
            $redirectParams['edit_hotel'] = $hotelId;
            dashboardRedirect($redirectParams);
        }

        [$uploadedImagePath, $uploadError] = storeHotelImageUpload($_FILES['hotel_image_file'] ?? null, $payload['name']);
        if ($uploadError !== '') {
            $redirectParams['error'] = $uploadError;
            $redirectParams['edit_hotel'] = $hotelId;
            dashboardRedirect($redirectParams);
        }

        if ($uploadedImagePath !== '') {
            deleteManagedHotelImage($existingImageUrl);
            $payload['image_url'] = $uploadedImagePath;
        } elseif ($payload['image_url'] === '') {
            $payload['image_url'] = $existingImageUrl;
        }

        $stmt = $conn->prepare(
            "UPDATE hotels
             SET name = ?, location = ?, description = ?, rating = ?, reviews = ?, image_url = ?, address = ?,
                 phone = ?, email = ?, price_range = ?, availability = ?, status = ?
             WHERE id = ?"
        );

        if (!$stmt) {
            $redirectParams['error'] = 'Could not prepare hotel update query.';
            dashboardRedirect($redirectParams);
        }

        $stmt->bind_param(
            'sssdisssssssi',
            $payload['name'],
            $payload['location'],
            $payload['description'],
            $payload['rating'],
            $payload['reviews'],
            $payload['image_url'],
            $payload['address'],
            $payload['phone'],
            $payload['email'],
            $payload['price_range'],
            $payload['availability'],
            $payload['status'],
            $hotelId
        );
        $ok = $stmt->execute();
        $stmt->close();

        $redirectParams[$ok ? 'notice' : 'error'] = $ok ? 'Hotel updated successfully.' : 'Unable to update hotel.';
        dashboardRedirect($redirectParams);
    }

    if ($action === 'update_hotel_availability') {
        $hotelId = (int) ($_POST['hotel_id'] ?? 0);
        $availability = normalizeAvailability((string) ($_POST['availability'] ?? 'available'));
        $status = $availability === 'available' ? 'active' : 'inactive';

        if ($hotelId <= 0) {
            $redirectParams['error'] = 'Invalid hotel selected.';
            dashboardRedirect($redirectParams);
        }

        $stmt = $conn->prepare('UPDATE hotels SET availability = ?, status = ? WHERE id = ?');
        if (!$stmt) {
            $redirectParams['error'] = 'Could not prepare availability update.';
            dashboardRedirect($redirectParams);
        }
        $stmt->bind_param('ssi', $availability, $status, $hotelId);
        $ok = $stmt->execute();
        $stmt->close();

        $redirectParams[$ok ? 'notice' : 'error'] = $ok ? 'Hotel availability updated.' : 'Unable to update availability.';
        dashboardRedirect($redirectParams);
    }

    if ($action === 'delete_hotel') {
        $hotelId = (int) ($_POST['hotel_id'] ?? 0);
        if ($hotelId <= 0) {
            $redirectParams['error'] = 'Invalid hotel selected for delete.';
            dashboardRedirect($redirectParams);
        }

        $imageToDelete = '';
        $imageStmt = $conn->prepare('SELECT image_url FROM hotels WHERE id = ? LIMIT 1');
        if ($imageStmt) {
            $imageStmt->bind_param('i', $hotelId);
            $imageStmt->execute();
            $imageResult = $imageStmt->get_result();
            $imageRow = $imageResult instanceof mysqli_result ? $imageResult->fetch_assoc() : null;
            $imageToDelete = trim((string) ($imageRow['image_url'] ?? ''));
            $imageStmt->close();
        }

        $stmt = $conn->prepare('DELETE FROM hotels WHERE id = ?');
        if (!$stmt) {
            $redirectParams['error'] = 'Could not prepare hotel delete query.';
            dashboardRedirect($redirectParams);
        }
        $stmt->bind_param('i', $hotelId);
        $ok = $stmt->execute();
        $stmt->close();

        if ($ok && $imageToDelete !== '') {
            deleteManagedHotelImage($imageToDelete);
        }

        $redirectParams[$ok ? 'notice' : 'error'] = $ok ? 'Hotel deleted successfully.' : 'Unable to delete hotel.';
        dashboardRedirect($redirectParams);
    }
}

$editingHotel = null;
$editHotelId = (int) ($_GET['edit_hotel'] ?? 0);
if ($editHotelId > 0 && empty($schemaErrors)) {
    $stmt = $conn->prepare('SELECT * FROM hotels WHERE id = ? LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('i', $editHotelId);
        $stmt->execute();
        $result = $stmt->get_result();
        $editingHotel = $result instanceof mysqli_result ? $result->fetch_assoc() : null;
        $stmt->close();
    }
}

$stats = [
    'bookings' => empty($schemaErrors) ? countByTable($conn, 'hotel_bookings') : 0,
    'clients' => empty($schemaErrors) ? countByTable($conn, 'client_users') : 0,
    'admins' => empty($schemaErrors) ? countByTable($conn, 'admin_users') : 0,
    'hotels' => empty($schemaErrors) ? countByTable($conn, 'hotels') : 0,
];

$bookings = empty($schemaErrors)
    ? fetchRows($conn, 'SELECT id, booking_id, guest_name, email, hotel_name, check_in_date, check_out_date, total_price, status, created_at FROM hotel_bookings ORDER BY created_at DESC LIMIT 300')
    : [];

$clientUsers = empty($schemaErrors)
    ? fetchRows($conn, 'SELECT id, full_name, email, phone, status, created_at, last_login_at, login_count FROM client_users ORDER BY created_at DESC LIMIT 300')
    : [];

$adminUsers = empty($schemaErrors)
    ? fetchRows($conn, 'SELECT id, username, full_name, email, role, status, created_at, last_login_at, login_count FROM admin_users ORDER BY created_at DESC LIMIT 100')
    : [];

$hotels = empty($schemaErrors)
    ? fetchRows($conn, 'SELECT id, name, image_url, location, price_range, rating, reviews, availability, status, updated_at FROM hotels ORDER BY id DESC LIMIT 500')
    : [];

$adminName = trim((string) ($_SESSION['user_name'] ?? 'Admin'));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - NivaasBook</title>
    <style>
        :root {
            --blue: #003580;
            --blue-dark: #002857;
            --bg: #f5f7fb;
            --card: #ffffff;
            --line: #e4e7ec;
            --green: #027a48;
            --red: #b42318;
            --orange: #b54708;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: var(--bg);
            color: #1d2939;
        }

        .topbar {
            background: linear-gradient(135deg, var(--blue), #0056c7);
            color: #fff;
            padding: 22px 18px;
        }

        .topbar-row {
            max-width: 1300px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .topbar h1 {
            margin: 0;
            font-size: 28px;
        }

        .topbar p {
            margin: 6px 0 0;
            opacity: 0.95;
        }

        .top-links a {
            text-decoration: none;
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.45);
            border-radius: 6px;
            padding: 8px 12px;
            margin-left: 8px;
            display: inline-block;
        }

        .container {
            max-width: 1300px;
            margin: 18px auto;
            padding: 0 18px 28px;
        }

        .notice,
        .error {
            border-radius: 8px;
            padding: 12px 14px;
            margin-bottom: 14px;
        }

        .notice {
            color: #065f46;
            background: #d1fae5;
        }

        .error {
            color: #991b1b;
            background: #fee2e2;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }

        .stat {
            background: var(--card);
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(16, 24, 40, 0.08);
            padding: 18px;
            border: 1px solid #edf0f4;
        }

        .stat .label {
            color: #475467;
            margin-bottom: 8px;
        }

        .stat .value {
            font-size: 30px;
            color: var(--blue-dark);
            font-weight: 700;
        }

        .nav-tabs {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 15px;
        }

        .nav-tabs a {
            text-decoration: none;
            color: var(--blue);
            background: #e9f1ff;
            border-radius: 20px;
            padding: 8px 14px;
            font-size: 14px;
            font-weight: 700;
        }

        .section-card {
            background: var(--card);
            border-radius: 12px;
            border: 1px solid #edf0f4;
            box-shadow: 0 2px 10px rgba(16, 24, 40, 0.08);
            padding: 16px;
            margin-bottom: 18px;
        }

        .section-card h2 {
            margin: 0 0 10px;
            color: var(--blue-dark);
        }

        .section-note {
            margin: 0 0 14px;
            color: #475467;
            font-size: 14px;
        }

        .table-wrap {
            overflow: auto;
            border: 1px solid var(--line);
            border-radius: 8px;
        }

        table {
            width: 100%;
            min-width: 980px;
            border-collapse: collapse;
            background: #fff;
            font-size: 14px;
        }

        th,
        td {
            border-bottom: 1px solid var(--line);
            padding: 9px 8px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #f8fafc;
            color: var(--blue-dark);
            position: sticky;
            top: 0;
            z-index: 1;
        }

        .pill {
            display: inline-block;
            border-radius: 999px;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 700;
            text-transform: capitalize;
        }

        .pill.confirmed,
        .pill.available,
        .pill.active {
            color: #065f46;
            background: #d1fae5;
        }

        .pill.cancelled,
        .pill.unavailable,
        .pill.inactive {
            color: #991b1b;
            background: #fee2e2;
        }

        .pill.pending {
            color: #7c2d12;
            background: #ffedd5;
        }

        .inline-form {
            display: flex;
            gap: 6px;
            align-items: center;
            flex-wrap: wrap;
        }

        .inline-form select,
        .inline-form button {
            font-size: 13px;
            padding: 6px 8px;
            border-radius: 6px;
            border: 1px solid #cfd4dc;
        }

        .inline-form button {
            cursor: pointer;
            background: #fff;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 10px;
        }

        .hotel-form {
            border: 1px solid var(--line);
            border-radius: 10px;
            padding: 14px;
            background: #fbfdff;
            margin-bottom: 14px;
        }

        .hotel-form h3 {
            margin: 0 0 12px;
            color: var(--blue);
        }

        .hotel-form label {
            display: block;
            margin: 0 0 5px;
            color: #344054;
            font-size: 13px;
            font-weight: 700;
        }

        .hotel-form input,
        .hotel-form select,
        .hotel-form textarea {
            width: 100%;
            border: 1px solid #cfd4dc;
            border-radius: 8px;
            padding: 9px 10px;
            margin-bottom: 9px;
            font-size: 14px;
            font-family: inherit;
        }

        .hotel-form textarea {
            min-height: 92px;
            resize: vertical;
        }

        .image-preview-wrap {
            margin: 4px 0 12px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #475467;
            font-size: 13px;
        }

        .hotel-thumb {
            width: 74px;
            height: 52px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid #d0d5dd;
            background: #f8fafc;
            display: block;
        }

        .btn-row {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn {
            border: 0;
            padding: 9px 12px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 700;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: var(--blue);
            color: #fff;
        }

        .btn-muted {
            background: #eef2f7;
            color: #344054;
        }

        .btn-danger {
            background: #ef4444;
            color: #fff;
        }

        .inline-form .btn-danger {
            background: #dc2626;
            color: #fff;
            border-color: #b91c1c;
        }

        .inline-form .btn-danger:hover {
            background: #b91c1c;
            border-color: #991b1b;
        }

        .small-link {
            color: var(--blue);
            text-decoration: none;
            font-weight: 700;
        }

        @media (max-width: 920px) {
            .grid-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <header class="topbar">
        <div class="topbar-row">
            <div>
                <h1>Admin Dashboard</h1>
                <p>Welcome, <?php echo htmlspecialchars($adminName); ?></p>
            </div>
            <div class="top-links">
                <a href="../index.php">Website Home</a>
                <a href="../contact/admin-messages.php">Contact Messages</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </header>

    <main class="container">
        <?php if (!empty($schemaErrors)): ?>
            <div class="error"><?php echo htmlspecialchars(implode(' | ', $schemaErrors)); ?></div>
        <?php endif; ?>

        <?php if ($noticeMessage !== ''): ?>
            <div class="notice"><?php echo htmlspecialchars($noticeMessage); ?></div>
        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>
            <div class="error"><?php echo htmlspecialchars($errorMessage); ?></div>
        <?php endif; ?>

        <section class="stats">
            <article class="stat">
                <div class="label">Total Bookings</div>
                <div class="value"><?php echo $stats['bookings']; ?></div>
            </article>
            <article class="stat">
                <div class="label">Client Users</div>
                <div class="value"><?php echo $stats['clients']; ?></div>
            </article>
            <article class="stat">
                <div class="label">Admin Users</div>
                <div class="value"><?php echo $stats['admins']; ?></div>
            </article>
            <article class="stat">
                <div class="label">Hotel List</div>
                <div class="value"><?php echo $stats['hotels']; ?></div>
            </article>
        </section>

        <nav class="nav-tabs">
            <a href="#bookings">Bookings</a>
            <a href="#users">Users Login Details</a>
            <a href="#hotels">Hotel Manage</a>
        </nav>

        <section id="bookings" class="section-card">
            <h2>Client Bookings</h2>
            <p class="section-note">Set booking status to confirmed, pending, or cancelled.</p>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Booking ID</th>
                            <th>Guest</th>
                            <th>Email</th>
                            <th>Hotel</th>
                            <th>Check-In</th>
                            <th>Check-Out</th>
                            <th>Total Price</th>
                            <th>Status</th>
                            <th>Created At</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($bookings)): ?>
                            <tr>
                                <td colspan="11">No bookings found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($bookings as $row): ?>
                                <tr>
                                    <td><?php echo (int) $row['id']; ?></td>
                                    <td><?php echo htmlspecialchars((string) $row['booking_id']); ?></td>
                                    <td><?php echo htmlspecialchars((string) $row['guest_name']); ?></td>
                                    <td><?php echo htmlspecialchars((string) $row['email']); ?></td>
                                    <td><?php echo htmlspecialchars((string) $row['hotel_name']); ?></td>
                                    <td><?php echo htmlspecialchars((string) $row['check_in_date']); ?></td>
                                    <td><?php echo htmlspecialchars((string) $row['check_out_date']); ?></td>
                                    <td>Rs. <?php echo number_format((float) $row['total_price'], 2); ?></td>
                                    <td><span class="pill <?php echo htmlspecialchars((string) $row['status']); ?>"><?php echo htmlspecialchars(ucfirst((string) $row['status'])); ?></span></td>
                                    <td><?php echo fmtDate((string) $row['created_at']); ?></td>
                                    <td>
                                        <form method="post" class="inline-form">
                                            <input type="hidden" name="action" value="update_booking_status">
                                            <input type="hidden" name="redirect_section" value="bookings">
                                            <input type="hidden" name="booking_id" value="<?php echo (int) $row['id']; ?>">
                                            <select name="status" required>
                                                <option value="confirmed" <?php echo $row['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                <option value="pending" <?php echo $row['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="cancelled" <?php echo $row['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                            </select>
                                            <button type="submit">Save</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="users" class="section-card">
            <h2>Users Login Details</h2>
            <p class="section-note">View client and admin account information including last login and login count.</p>

            <h3 style="margin:0 0 10px;color:#003580;">Client Users</h3>
            <div class="table-wrap" style="margin-bottom:14px;">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Created At</th>
                            <th>Last Login</th>
                            <th>Login Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($clientUsers)): ?>
                            <tr>
                                <td colspan="8">No client users found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($clientUsers as $user): ?>
                                <tr>
                                    <td><?php echo (int) $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars((string) $user['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars((string) $user['email']); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($user['phone'] ?? '')); ?></td>
                                    <td><span class="pill <?php echo htmlspecialchars((string) $user['status']); ?>"><?php echo htmlspecialchars(ucfirst((string) $user['status'])); ?></span></td>
                                    <td><?php echo fmtDate((string) $user['created_at']); ?></td>
                                    <td><?php echo fmtDate((string) ($user['last_login_at'] ?? '')); ?></td>
                                    <td><?php echo (int) ($user['login_count'] ?? 0); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <h3 style="margin:0 0 10px;color:#003580;">Admin / Staff Users</h3>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Created At</th>
                            <th>Last Login</th>
                            <th>Login Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($adminUsers)): ?>
                            <tr>
                                <td colspan="9">No admin users found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($adminUsers as $user): ?>
                                <tr>
                                    <td><?php echo (int) $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars((string) $user['username']); ?></td>
                                    <td><?php echo htmlspecialchars((string) $user['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars((string) $user['email']); ?></td>
                                    <td><?php echo htmlspecialchars(ucfirst((string) $user['role'])); ?></td>
                                    <td><span class="pill <?php echo htmlspecialchars((string) $user['status']); ?>"><?php echo htmlspecialchars(ucfirst((string) $user['status'])); ?></span></td>
                                    <td><?php echo fmtDate((string) $user['created_at']); ?></td>
                                    <td><?php echo fmtDate((string) ($user['last_login_at'] ?? '')); ?></td>
                                    <td><?php echo (int) ($user['login_count'] ?? 0); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="hotels" class="section-card">
            <h2>Hotel List Manage</h2>
            <p class="section-note">Admin can add/update/delete hotels, set Available / Unavailable, and upload local image files (png, jpg, jpeg, webp, gif, avif).</p>

            <form method="post" enctype="multipart/form-data" class="hotel-form">
                <h3><?php echo $editingHotel ? 'Update Hotel' : 'Add New Hotel'; ?></h3>
                <input type="hidden" name="action" value="<?php echo $editingHotel ? 'update_hotel' : 'create_hotel'; ?>">
                <input type="hidden" name="redirect_section" value="hotels">
                <?php if ($editingHotel): ?>
                    <input type="hidden" name="hotel_id" value="<?php echo (int) $editingHotel['id']; ?>">
                    <input type="hidden" name="existing_image_url" value="<?php echo htmlspecialchars((string) ($editingHotel['image_url'] ?? '')); ?>">
                <?php endif; ?>

                <div class="grid-2">
                    <div>
                        <label for="hotel_name">Hotel Name *</label>
                        <input id="hotel_name" name="name" required value="<?php echo htmlspecialchars((string) ($editingHotel['name'] ?? '')); ?>">
                    </div>
                    <div>
                        <label for="hotel_location">Location *</label>
                        <input id="hotel_location" name="location" required value="<?php echo htmlspecialchars((string) ($editingHotel['location'] ?? '')); ?>">
                    </div>
                    <div>
                        <label for="hotel_price_range">Price Range</label>
                        <input id="hotel_price_range" name="price_range" value="<?php echo htmlspecialchars((string) ($editingHotel['price_range'] ?? '')); ?>" placeholder="Rs.5000-7000 / night">
                    </div>
                    <div>
                        <label for="hotel_rating">Rating (0 - 5)</label>
                        <input id="hotel_rating" type="number" name="rating" min="0" max="5" step="0.1" value="<?php echo htmlspecialchars((string) ($editingHotel['rating'] ?? '0')); ?>">
                    </div>
                    <div>
                        <label for="hotel_reviews">Reviews</label>
                        <input id="hotel_reviews" type="number" name="reviews" min="0" value="<?php echo htmlspecialchars((string) ($editingHotel['reviews'] ?? '0')); ?>">
                    </div>
                    <div>
                        <label for="hotel_availability">Availability</label>
                        <select id="hotel_availability" name="availability">
                            <?php $availability = (string) ($editingHotel['availability'] ?? 'available'); ?>
                            <option value="available" <?php echo $availability === 'available' ? 'selected' : ''; ?>>Available</option>
                            <option value="unavailable" <?php echo $availability === 'unavailable' ? 'selected' : ''; ?>>Unavailable</option>
                        </select>
                    </div>
                </div>

                <label for="hotel_image_file">Upload Image (png, jpg, jpeg, webp, gif, avif)</label>
                <input id="hotel_image_file" type="file" name="hotel_image_file" accept=".png,.jpg,.jpeg,.webp,.gif,.avif,image/*">

                <label for="hotel_image_url">Or Image URL / Path (optional)</label>
                <input id="hotel_image_url" name="image_url" value="<?php echo htmlspecialchars((string) ($editingHotel['image_url'] ?? '')); ?>" placeholder="admin/images/example.jpg">
                <?php if (!empty($editingHotel['image_url'])): ?>
                    <?php $currentImageSrc = dashboardImageSrc((string) $editingHotel['image_url']); ?>
                    <?php if ($currentImageSrc !== ''): ?>
                        <div class="image-preview-wrap">
                            <span>Current image:</span>
                            <img src="<?php echo htmlspecialchars($currentImageSrc); ?>" alt="Current hotel image" class="hotel-thumb">
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <div class="grid-2">
                    <div>
                        <label for="hotel_phone">Phone</label>
                        <input id="hotel_phone" name="phone" value="<?php echo htmlspecialchars((string) ($editingHotel['phone'] ?? '')); ?>">
                    </div>
                    <div>
                        <label for="hotel_email">Email</label>
                        <input id="hotel_email" name="email" value="<?php echo htmlspecialchars((string) ($editingHotel['email'] ?? '')); ?>">
                    </div>
                </div>

                <label for="hotel_address">Address</label>
                <input id="hotel_address" name="address" value="<?php echo htmlspecialchars((string) ($editingHotel['address'] ?? '')); ?>">

                <label for="hotel_description">Description</label>
                <textarea id="hotel_description" name="description"><?php echo htmlspecialchars((string) ($editingHotel['description'] ?? '')); ?></textarea>

                <div class="btn-row">
                    <button type="submit" class="btn btn-primary"><?php echo $editingHotel ? 'Update Hotel' : 'Add Hotel'; ?></button>
                    <?php if ($editingHotel): ?>
                        <a class="btn btn-muted" href="dashboard.php?section=hotels#hotels">Cancel Edit</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Hotel Name</th>
                            <th>Image</th>
                            <th>Location</th>
                            <th>Price Range</th>
                            <th>Rating</th>
                            <th>Reviews</th>
                            <th>Availability</th>
                            <th>Status</th>
                            <th>Updated At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($hotels)): ?>
                            <tr>
                                <td colspan="11">No hotels found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($hotels as $hotel): ?>
                                <tr>
                                    <td><?php echo (int) $hotel['id']; ?></td>
                                    <td><?php echo htmlspecialchars((string) $hotel['name']); ?></td>
                                    <td>
                                        <?php $listImageSrc = dashboardImageSrc((string) ($hotel['image_url'] ?? '')); ?>
                                        <?php if ($listImageSrc !== ''): ?>
                                            <img src="<?php echo htmlspecialchars($listImageSrc); ?>" alt="<?php echo htmlspecialchars((string) $hotel['name']); ?>" class="hotel-thumb">
                                        <?php else: ?>
                                            <span style="color:#667085;">No image</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars((string) $hotel['location']); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($hotel['price_range'] ?? '')); ?></td>
                                    <td><?php echo htmlspecialchars((string) $hotel['rating']); ?></td>
                                    <td><?php echo (int) $hotel['reviews']; ?></td>
                                    <td>
                                        <form method="post" class="inline-form">
                                            <input type="hidden" name="action" value="update_hotel_availability">
                                            <input type="hidden" name="redirect_section" value="hotels">
                                            <input type="hidden" name="hotel_id" value="<?php echo (int) $hotel['id']; ?>">
                                            <select name="availability">
                                                <option value="available" <?php echo $hotel['availability'] === 'available' ? 'selected' : ''; ?>>Available</option>
                                                <option value="unavailable" <?php echo $hotel['availability'] === 'unavailable' ? 'selected' : ''; ?>>Unavailable</option>
                                            </select>
                                            <button type="submit">Update</button>
                                        </form>
                                    </td>
                                    <td><span class="pill <?php echo htmlspecialchars((string) $hotel['status']); ?>"><?php echo htmlspecialchars((string) $hotel['status']); ?></span></td>
                                    <td><?php echo fmtDate((string) $hotel['updated_at']); ?></td>
                                    <td>
                                        <a class="small-link" href="dashboard.php?edit_hotel=<?php echo (int) $hotel['id']; ?>&section=hotels#hotels">Edit</a>
                                        <form method="post" class="inline-form" style="margin-top:6px;">
                                            <input type="hidden" name="action" value="delete_hotel">
                                            <input type="hidden" name="redirect_section" value="hotels">
                                            <input type="hidden" name="hotel_id" value="<?php echo (int) $hotel['id']; ?>">
                                            <button type="submit" class="btn btn-danger" onclick="return confirm('Delete this hotel?');">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <?php if ($activeSection !== ''): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const section = document.getElementById('<?php echo htmlspecialchars($activeSection); ?>');
                if (section) {
                    section.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        </script>
    <?php endif; ?>
</body>

</html>
