<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$isClient = (($_SESSION['role'] ?? null) === 'client') || isset($_SESSION['client_id']);
if (!$isClient) {
    header('Location: ../auth/login.php?error=' . urlencode('Please log in with a client account.'));
    exit;
}

require_once __DIR__ . '/../admin/db-config.php';

$schemaErrors = ensureRequiredTables($conn, ['hotel_bookings']);
$schemaErrors = array_merge(
    $schemaErrors,
    ensureRequiredColumns($conn, 'hotel_bookings', [
        'client_id' => 'INT NULL DEFAULT NULL',
    ])
);
$clientName = trim((string) ($_SESSION['user_name'] ?? 'Client'));
$clientEmail = trim((string) ($_SESSION['user_email'] ?? ''));
$clientId = (int) ($_SESSION['client_id'] ?? $_SESSION['user_id'] ?? 0);

$bookings = [];
if (empty($schemaErrors)) {
    $stmt = null;

    if ($clientId > 0 && $clientEmail !== '') {
        $stmt = $conn->prepare(
            'SELECT booking_id, hotel_name, room_type, check_in_date, check_out_date, total_price, status, created_at
             FROM hotel_bookings
             WHERE client_id = ? OR email = ?
             ORDER BY created_at DESC
             LIMIT 20'
        );
        if ($stmt) {
            $stmt->bind_param('is', $clientId, $clientEmail);
        }
    } elseif ($clientId > 0) {
        $stmt = $conn->prepare(
            'SELECT booking_id, hotel_name, room_type, check_in_date, check_out_date, total_price, status, created_at
             FROM hotel_bookings
             WHERE client_id = ?
             ORDER BY created_at DESC
             LIMIT 20'
        );
        if ($stmt) {
            $stmt->bind_param('i', $clientId);
        }
    } elseif ($clientEmail !== '') {
        $stmt = $conn->prepare(
            'SELECT booking_id, hotel_name, room_type, check_in_date, check_out_date, total_price, status, created_at
             FROM hotel_bookings
             WHERE email = ?
             ORDER BY created_at DESC
             LIMIT 20'
        );
        if ($stmt) {
            $stmt->bind_param('s', $clientEmail);
        }
    }

    if ($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result instanceof mysqli_result) {
            while ($row = $result->fetch_assoc()) {
                $bookings[] = $row;
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Home - NivaasBook</title>
    <style>
        :root {
            --blue: #003580;
            --bg: #f4f6f8;
            --card: #ffffff;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: var(--bg);
            color: #1f2937;
        }

        .header {
            background: linear-gradient(135deg, var(--blue), #0059d6);
            color: #fff;
            padding: 24px 18px;
        }

        .header-row {
            max-width: 1100px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .header h1 {
            margin: 0;
            font-size: 28px;
        }

        .header p {
            margin: 8px 0 0;
            opacity: 0.95;
        }

        .header a {
            color: #fff;
            text-decoration: none;
            border: 1px solid rgba(255, 255, 255, 0.45);
            border-radius: 6px;
            padding: 8px 12px;
            margin-left: 8px;
            display: inline-block;
        }

        .container {
            max-width: 1100px;
            margin: 20px auto;
            padding: 0 18px 24px;
        }

        .notice {
            background: #fee2e2;
            color: #991b1b;
            border-radius: 8px;
            padding: 12px 14px;
            margin-bottom: 15px;
        }

        .card {
            background: var(--card);
            border-radius: 10px;
            padding: 16px 18px;
            box-shadow: 0 2px 8px rgba(16, 24, 40, 0.08);
        }

        .card h2 {
            margin: 0 0 12px;
            color: var(--blue);
        }

        .muted {
            color: #475467;
            margin: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            font-size: 14px;
        }

        th,
        td {
            padding: 10px 8px;
            border-bottom: 1px solid #e5e7eb;
            text-align: left;
        }

        th {
            color: var(--blue);
            background: #f8fafc;
        }
    </style>
</head>

<body>
    <header class="header">
        <div class="header-row">
            <div>
                <h1>My Home</h1>
                <p>Welcome, <?php echo htmlspecialchars($clientName); ?></p>
            </div>
            <div>
                <a href="../index.php">Book Hotels</a>
                <a href="../admin/logout.php">Logout</a>
            </div>
        </div>
    </header>

    <main class="container">
        <?php if (!empty($schemaErrors)): ?>
            <div class="notice"><?php echo htmlspecialchars(implode(' | ', $schemaErrors)); ?></div>
        <?php endif; ?>

        <section class="card">
            <h2>My Recent Bookings</h2>

            <?php if (empty($bookings)): ?>
                <p class="muted">No bookings found for <?php echo htmlspecialchars($clientEmail ?: 'your account'); ?>.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Hotel</th>
                            <th>Room</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): ?>
                            <tr>
                                <td><?php echo htmlspecialchars((string) $booking['booking_id']); ?></td>
                                <td><?php echo htmlspecialchars((string) $booking['hotel_name']); ?></td>
                                <td><?php echo htmlspecialchars((string) $booking['room_type']); ?></td>
                                <td><?php echo htmlspecialchars((string) $booking['check_in_date']); ?></td>
                                <td><?php echo htmlspecialchars((string) $booking['check_out_date']); ?></td>
                                <td>Rs. <?php echo number_format((float) $booking['total_price'], 2); ?></td>
                                <td><?php echo htmlspecialchars(ucfirst((string) $booking['status'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
    </main>
</body>

</html>
