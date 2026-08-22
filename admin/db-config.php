<?php
declare(strict_types=1);

if (!function_exists('nivaasGetDbConfig')) {
    function nivaasGetDbConfig(): array
    {
        return [
            'host' => getenv('DB_HOST') ?: 'localhost',
            'user' => getenv('DB_USER') ?: 'root',
            'pass' => getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '',
            'name' => getenv('DB_NAME') ?: 'nivaas_book',
            'port' => (int) (getenv('DB_PORT') ?: 3306),
        ];
    }
}

if (!function_exists('nivaasEscapeIdentifier')) {
    function nivaasEscapeIdentifier(string $identifier): string
    {
        // Allow only safe SQL identifier characters and wrap with backticks.
        $clean = preg_replace('/[^A-Za-z0-9_]/', '', $identifier);
        return '`' . ($clean ?? '') . '`';
    }
}

$dbConfig = nivaasGetDbConfig();
if (function_exists('mysqli_report')) {
    // Prevent uncaught mysqli_sql_exception on connection/query failures.
    mysqli_report(MYSQLI_REPORT_OFF);
}

$hosts = [$dbConfig['host']];
if ($dbConfig['host'] === 'localhost') {
    $hosts[] = '127.0.0.1';
} elseif ($dbConfig['host'] === '127.0.0.1') {
    $hosts[] = 'localhost';
}
$hosts = array_values(array_unique($hosts));

$ports = [$dbConfig['port']];
if ($dbConfig['port'] === 3306) {
    $ports[] = 3307;
}
$ports = array_values(array_unique(array_filter($ports, static fn ($port): bool => $port > 0)));

$conn = null;
$connectionErrors = [];

foreach ($hosts as $host) {
    foreach ($ports as $port) {
        $candidate = mysqli_init();
        if (!($candidate instanceof mysqli)) {
            $connectionErrors[] = "{$host}:{$port} (Unable to initialize MySQL client)";
            continue;
        }

        $candidate->options(MYSQLI_OPT_CONNECT_TIMEOUT, 2);
        $connected = @$candidate->real_connect(
            $host,
            $dbConfig['user'],
            $dbConfig['pass'],
            '',
            $port
        );

        if ($connected) {
            $conn = $candidate;
            break 2;
        }

        $errorMessage = 'Unknown MySQL connection error';
        if ($candidate->connect_error !== '') {
            $errorMessage = $candidate->connect_error;
        } elseif ($candidate->error !== '') {
            $errorMessage = $candidate->error;
        }

        $connectionErrors[] = "{$host}:{$port} ({$errorMessage})";
        $candidate->close();
    }
}

if (!($conn instanceof mysqli)) {
    http_response_code(500);
    $attempts = implode(' | ', $connectionErrors);
    die(
        'Database connection failed. Start MySQL in XAMPP and verify DB_HOST/DB_PORT. ' .
        'Attempted: ' . $attempts
    );
}

$conn->set_charset('utf8mb4');
$dbNameEscaped = nivaasEscapeIdentifier($dbConfig['name']);

if (!$conn->query(
    "CREATE DATABASE IF NOT EXISTS {$dbNameEscaped} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
)) {
    http_response_code(500);
    die('Unable to ensure database exists: ' . $conn->error);
}

if (!$conn->select_db($dbConfig['name'])) {
    http_response_code(500);
    die('Unable to select database: ' . $conn->error);
}

if (!function_exists('nivaasTableDefinitions')) {
    function nivaasTableDefinitions(): array
    {
        return [
            'contact_messages' => "CREATE TABLE IF NOT EXISTS contact_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                email VARCHAR(100) NOT NULL,
                phone VARCHAR(20) NOT NULL,
                subject VARCHAR(200) NOT NULL,
                message LONGTEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                status ENUM('new', 'read', 'replied') DEFAULT 'new',
                INDEX idx_email (email),
                INDEX idx_created_at (created_at),
                INDEX idx_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'hotel_bookings' => "CREATE TABLE IF NOT EXISTS hotel_bookings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                booking_id VARCHAR(50) UNIQUE NOT NULL,
                client_id INT NULL DEFAULT NULL,
                guest_name VARCHAR(100) NOT NULL,
                email VARCHAR(100) NOT NULL,
                phone VARCHAR(20) NOT NULL,
                hotel_name VARCHAR(150) NOT NULL,
                room_type VARCHAR(50) NOT NULL,
                check_in_date DATE NOT NULL,
                check_out_date DATE NOT NULL,
                number_of_guests INT NOT NULL,
                number_of_rooms INT NOT NULL,
                number_of_children INT DEFAULT 0,
                total_price DECIMAL(10, 2) NOT NULL,
                payment_method VARCHAR(50) NOT NULL,
                status ENUM('confirmed', 'pending', 'cancelled') DEFAULT 'confirmed',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_booking_id (booking_id),
                INDEX idx_client_id (client_id),
                INDEX idx_email (email),
                INDEX idx_check_in_date (check_in_date),
                INDEX idx_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'admin_users' => "CREATE TABLE IF NOT EXISTS admin_users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(50) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                email VARCHAR(100) UNIQUE NOT NULL,
                full_name VARCHAR(100) NOT NULL,
                role ENUM('admin', 'staff') DEFAULT 'staff',
                status ENUM('active', 'inactive') DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_username (username),
                INDEX idx_email (email)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'client_users' => "CREATE TABLE IF NOT EXISTS client_users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                full_name VARCHAR(100) NOT NULL,
                email VARCHAR(100) UNIQUE NOT NULL,
                phone VARCHAR(20),
                password VARCHAR(255) NOT NULL,
                status ENUM('active', 'inactive') DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_client_email (email),
                INDEX idx_client_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'hotels' => "CREATE TABLE IF NOT EXISTS hotels (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(150) NOT NULL,
                location VARCHAR(100) NOT NULL,
                description LONGTEXT NOT NULL,
                rating DECIMAL(3, 1) NOT NULL DEFAULT 0.0,
                reviews INT DEFAULT 0,
                image_url VARCHAR(255),
                facilities JSON,
                address VARCHAR(255),
                phone VARCHAR(20),
                email VARCHAR(100),
                price_range VARCHAR(120) DEFAULT '',
                availability ENUM('available', 'unavailable') DEFAULT 'available',
                status ENUM('active', 'inactive') DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_location (location),
                INDEX idx_rating (rating),
                INDEX idx_status (status),
                INDEX idx_availability (availability)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];
    }
}

if (!function_exists('nivaasTableExists')) {
    function nivaasTableExists(mysqli $conn, string $tableName): bool
    {
        $stmt = $conn->prepare(
            'SELECT 1
             FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
             LIMIT 1'
        );
        if (!$stmt) {
            return false;
        }

        $stmt->bind_param('s', $tableName);
        $stmt->execute();
        $result = $stmt->get_result();
        $exists = $result instanceof mysqli_result && $result->num_rows > 0;
        $stmt->close();

        return $exists;
    }
}

if (!function_exists('ensureRequiredTables')) {
    function ensureRequiredTables(mysqli $conn, array $requiredTables): array
    {
        $errors = [];
        $definitions = nivaasTableDefinitions();

        foreach ($requiredTables as $tableName) {
            $tableName = trim((string) $tableName);
            if ($tableName === '') {
                continue;
            }

            if (nivaasTableExists($conn, $tableName)) {
                continue;
            }

            if (!isset($definitions[$tableName])) {
                $errors[] = "Missing required table {$tableName}.";
                continue;
            }

            if (!$conn->query($definitions[$tableName])) {
                $errors[] = "Unable to create {$tableName}: {$conn->error}";
            }
        }

        return $errors;
    }
}

if (!function_exists('nivaasColumnExists')) {
    function nivaasColumnExists(mysqli $conn, string $tableName, string $columnName): bool
    {
        $stmt = $conn->prepare(
            'SELECT 1
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?
             LIMIT 1'
        );
        if (!$stmt) {
            return false;
        }

        $stmt->bind_param('ss', $tableName, $columnName);
        $stmt->execute();
        $result = $stmt->get_result();
        $exists = $result instanceof mysqli_result && $result->num_rows > 0;
        $stmt->close();

        return $exists;
    }
}

if (!function_exists('ensureRequiredColumns')) {
    function ensureRequiredColumns(mysqli $conn, string $tableName, array $columns): array
    {
        $errors = [];

        if (!nivaasTableExists($conn, $tableName)) {
            $errors[] = "Required table {$tableName} is missing.";
            return $errors;
        }

        foreach ($columns as $columnName => $columnDefinition) {
            $columnName = trim((string) $columnName);
            $columnDefinition = trim((string) $columnDefinition);
            if ($columnName === '' || $columnDefinition === '') {
                continue;
            }

            if (nivaasColumnExists($conn, $tableName, $columnName)) {
                continue;
            }

            $escapedTable = nivaasEscapeIdentifier($tableName);
            $escapedColumn = nivaasEscapeIdentifier($columnName);
            $sql = "ALTER TABLE {$escapedTable} ADD COLUMN {$escapedColumn} {$columnDefinition}";
            if (!$conn->query($sql)) {
                $errors[] = "Unable to add {$columnName} to {$tableName}: {$conn->error}";
            }
        }

        return $errors;
    }
}
