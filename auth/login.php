<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../admin/db-config.php';

$schemaErrors = ensureRequiredTables($conn, ['admin_users', 'client_users']);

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
        ])
    );
}

if (empty($schemaErrors)) {
    seedDefaultUsers($conn);
}

$activeRole = ($_GET['role'] ?? 'client') === 'admin' ? 'admin' : 'client';
$successMessage = trim((string) ($_GET['message'] ?? ''));
$errorMessage = trim((string) ($_GET['error'] ?? ''));

if (isLoggedInAs('admin')) {
    header('Location: ../admin/dashboard.php');
    exit;
}

if (isLoggedInAs('client')) {
    header('Location: ../client/home.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $activeRole = ($_POST['login_role'] ?? 'client') === 'admin' ? 'admin' : 'client';
    $identity = trim((string) ($_POST['identity'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!empty($schemaErrors)) {
        $errorMessage = implode(' | ', $schemaErrors);
    } elseif ($identity === '' || $password === '') {
        $errorMessage = 'Please enter your login credentials.';
    } else {
        $user = fetchAuthUser($conn, $activeRole, $identity);

        if ($user === null) {
            $errorMessage = 'Invalid credentials.';
        } elseif (($user['status'] ?? 'inactive') !== 'active') {
            $errorMessage = 'Your account is currently inactive.';
        } elseif (!verifyAndUpgradePassword($conn, $activeRole, $user, $password)) {
            $errorMessage = 'Invalid credentials.';
        } else {
            updateLoginAudit($conn, $activeRole, (int) $user['id']);
            establishUserSession($activeRole, $user);

            if ($activeRole === 'admin') {
                header('Location: ../admin/dashboard.php');
            } else {
                header('Location: ../client/home.php');
            }
            exit;
        }
    }
}

function isLoggedInAs(string $role): bool
{
    if ($role === 'admin') {
        return (($_SESSION['role'] ?? null) === 'admin') || isset($_SESSION['admin_id']);
    }

    return (($_SESSION['role'] ?? null) === 'client') || isset($_SESSION['client_id']);
}

function seedDefaultUsers(mysqli $conn): void
{
    $adminCountResult = $conn->query('SELECT COUNT(*) AS c FROM admin_users');
    $adminCount = (int) (($adminCountResult ? $adminCountResult->fetch_assoc()['c'] : 0) ?? 0);

    if ($adminCount === 0) {
        $adminPasswordHash = password_hash('Admin@123', PASSWORD_DEFAULT);
        $stmt = $conn->prepare(
            "INSERT INTO admin_users (username, password, email, full_name, role, status)
             VALUES (?, ?, ?, ?, 'admin', 'active')"
        );

        if ($stmt) {
            $username = 'admin';
            $email = 'admin@nivaasbook.local';
            $name = 'System Administrator';
            $stmt->bind_param('ssss', $username, $adminPasswordHash, $email, $name);
            $stmt->execute();
            $stmt->close();
        }
    }

    $clientCountResult = $conn->query('SELECT COUNT(*) AS c FROM client_users');
    $clientCount = (int) (($clientCountResult ? $clientCountResult->fetch_assoc()['c'] : 0) ?? 0);

    if ($clientCount === 0) {
        $clientPasswordHash = password_hash('Client@123', PASSWORD_DEFAULT);
        $stmt = $conn->prepare(
            'INSERT INTO client_users (full_name, email, phone, password, status)
             VALUES (?, ?, ?, ?, ?)'
        );

        if ($stmt) {
            $fullName = 'Demo Client';
            $email = 'client@nivaasbook.local';
            $phone = '+977-9800000000';
            $status = 'active';
            $stmt->bind_param('sssss', $fullName, $email, $phone, $clientPasswordHash, $status);
            $stmt->execute();
            $stmt->close();
        }
    }
}

function fetchAuthUser(mysqli $conn, string $role, string $identity): ?array
{
    if ($role === 'admin') {
        $stmt = $conn->prepare(
            'SELECT id, username, email, full_name, password, role, status
             FROM admin_users
             WHERE email = ? OR username = ?
             LIMIT 1'
        );

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('ss', $identity, $identity);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        return $user ?: null;
    }

    $stmt = $conn->prepare(
        'SELECT id, email, full_name, password, status
         FROM client_users
         WHERE email = ?
         LIMIT 1'
    );

    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('s', $identity);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $user ?: null;
}

function verifyAndUpgradePassword(mysqli $conn, string $role, array $user, string $plainPassword): bool
{
    $storedPassword = (string) ($user['password'] ?? '');
    if ($storedPassword === '') {
        return false;
    }

    $hashInfo = password_get_info($storedPassword);
    $isHashed = ($hashInfo['algo'] ?? null) !== 0 && ($hashInfo['algo'] ?? null) !== null;

    if ($isHashed && password_verify($plainPassword, $storedPassword)) {
        if (password_needs_rehash($storedPassword, PASSWORD_DEFAULT)) {
            $newHash = password_hash($plainPassword, PASSWORD_DEFAULT);
            updatePasswordHash($conn, $role, (int) $user['id'], $newHash);
        }
        return true;
    }

    if (!$isHashed && hash_equals($storedPassword, $plainPassword)) {
        $newHash = password_hash($plainPassword, PASSWORD_DEFAULT);
        updatePasswordHash($conn, $role, (int) $user['id'], $newHash);
        return true;
    }

    return false;
}

function updatePasswordHash(mysqli $conn, string $role, int $userId, string $newHash): void
{
    $table = $role === 'admin' ? 'admin_users' : 'client_users';
    $stmt = $conn->prepare("UPDATE {$table} SET password = ? WHERE id = ?");
    if (!$stmt) {
        return;
    }

    $stmt->bind_param('si', $newHash, $userId);
    $stmt->execute();
    $stmt->close();
}

function establishUserSession(string $role, array $user): void
{
    session_regenerate_id(true);

    $_SESSION['role'] = $role;
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_name'] = (string) ($user['full_name'] ?? '');
    $_SESSION['user_email'] = (string) ($user['email'] ?? '');

    if ($role === 'admin') {
        $_SESSION['admin_id'] = (int) $user['id'];
        $_SESSION['admin_role'] = (string) ($user['role'] ?? 'staff');
        unset($_SESSION['client_id']);
    } else {
        $_SESSION['client_id'] = (int) $user['id'];
        unset($_SESSION['admin_id'], $_SESSION['admin_role']);
    }
}

function updateLoginAudit(mysqli $conn, string $role, int $userId): void
{
    $table = $role === 'admin' ? 'admin_users' : 'client_users';
    $stmt = $conn->prepare(
        "UPDATE {$table}
         SET last_login_at = NOW(), login_count = COALESCE(login_count, 0) + 1
         WHERE id = ?"
    );
    if (!$stmt) {
        return;
    }

    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - NivaasBook</title>
    <style>
        :root {
            --blue: #003580;
            --blue-dark: #00295f;
            --bg: #f2f5f9;
            --card: #ffffff;
            --danger-bg: #fee2e2;
            --danger-text: #b42318;
            --ok-bg: #dcfce7;
            --ok-text: #166534;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 22px;
            background: radial-gradient(circle at top right, #e7efff, #f5f7fb 45%, #edf2f7);
            font-family: Arial, Helvetica, sans-serif;
            color: #111827;
        }

        .card {
            width: 100%;
            max-width: 460px;
            background: var(--card);
            border-radius: 12px;
            box-shadow: 0 14px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, var(--blue), #0059d6);
            color: #fff;
            padding: 20px;
        }

        .header h1 {
            margin: 0;
            font-size: 26px;
        }

        .header p {
            margin: 8px 0 0;
            opacity: 0.95;
        }

        .content {
            padding: 20px;
        }

        .alert {
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 12px;
            font-size: 14px;
        }

        .alert.error {
            background: var(--danger-bg);
            color: var(--danger-text);
        }

        .alert.ok {
            background: var(--ok-bg);
            color: var(--ok-text);
        }

        label {
            display: block;
            margin-bottom: 6px;
            color: #344054;
            font-weight: 600;
            font-size: 14px;
        }

        input,
        select {
            width: 100%;
            border: 1px solid #d0d5dd;
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 14px;
            font-size: 14px;
        }

        input:focus,
        select:focus {
            outline: none;
            border-color: #84adff;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
        }

        button {
            width: 100%;
            border: 0;
            border-radius: 8px;
            padding: 11px 12px;
            background: var(--blue);
            color: #fff;
            cursor: pointer;
            font-size: 15px;
            font-weight: 700;
        }

        button:hover {
            background: var(--blue-dark);
        }

        .hint {
            margin-top: 14px;
            font-size: 13px;
            color: #475467;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 12px;
            line-height: 1.45;
        }

        .actions {
            margin-top: 14px;
            display: flex;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }

        .actions a {
            color: var(--blue);
            text-decoration: none;
            font-size: 14px;
        }
    </style>
</head>

<body>
    <main class="card">
        <header class="header">
            <h1>NivaasBook Login</h1>
            <p>Choose your role and sign in.</p>
        </header>

        <section class="content">
            <?php if (!empty($errorMessage)): ?>
                <div class="alert error"><?php echo htmlspecialchars($errorMessage); ?></div>
            <?php endif; ?>

            <?php if (!empty($successMessage)): ?>
                <div class="alert ok"><?php echo htmlspecialchars($successMessage); ?></div>
            <?php endif; ?>

            <form method="post" action="login.php">
                <label for="login_role">Login As</label>
                <select id="login_role" name="login_role" required>
                    <option value="client" <?php echo $activeRole === 'client' ? 'selected' : ''; ?>>Client</option>
                    <option value="admin" <?php echo $activeRole === 'admin' ? 'selected' : ''; ?>>Admin / Staff</option>
                </select>

                <label for="identity">Email (or username for admin)</label>
                <input
                    type="text"
                    id="identity"
                    name="identity"
                    placeholder="Enter email or username"
                    autocomplete="username"
                    required
                >

                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter password"
                    autocomplete="current-password"
                    required
                >

                <button type="submit">Log In</button>
            </form>

            <div class="hint">
                Demo accounts (auto-created if user tables are empty):<br>
                Admin: <strong>admin</strong> / <strong>Admin@123</strong><br>
                Client: <strong>client@nivaasbook.local</strong> / <strong>Client@123</strong>
            </div>

            <div class="actions">
                <a href="register.php">Create Client Account</a>
                <a href="../index.php">Back to Website</a>
                <a href="../contact/contact.php">Contact Us</a>
            </div>
        </section>
    </main>
</body>

</html>
