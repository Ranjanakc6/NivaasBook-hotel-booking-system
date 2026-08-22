<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../admin/db-config.php';

$schemaErrors = ensureRequiredTables($conn, ['client_users']);
if (empty($schemaErrors)) {
    $schemaErrors = ensureRequiredColumns($conn, 'client_users', [
        'last_login_at' => 'DATETIME NULL DEFAULT NULL',
        'login_count' => 'INT NOT NULL DEFAULT 0',
    ]);
}

$errorMessage = '';
$fullName = '';
$email = '';
$phone = '';

$isAdminLoggedIn = (($_SESSION['role'] ?? null) === 'admin') || isset($_SESSION['admin_id']);
$isClientLoggedIn = (($_SESSION['role'] ?? null) === 'client') || isset($_SESSION['client_id']);

if ($isClientLoggedIn) {
    header('Location: ../client/home.php');
    exit;
}

if ($isAdminLoggedIn) {
    header('Location: ../admin/dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if (!empty($schemaErrors)) {
        $errorMessage = implode(' | ', $schemaErrors);
    } elseif ($fullName === '' || $email === '' || $password === '' || $confirmPassword === '') {
        $errorMessage = 'Please fill in all required fields.';
    } elseif (strlen($fullName) < 2 || strlen($fullName) > 100) {
        $errorMessage = 'Full name must be between 2 and 100 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Please enter a valid email address.';
    } elseif ($phone !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
        $errorMessage = 'Phone number format is invalid.';
    } elseif (strlen($password) < 8) {
        $errorMessage = 'Password must be at least 8 characters long.';
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errorMessage = 'Password must include at least one letter and one number.';
    } elseif (!hash_equals($password, $confirmPassword)) {
        $errorMessage = 'Passwords do not match.';
    } else {
        $existsStmt = $conn->prepare('SELECT id FROM client_users WHERE email = ? LIMIT 1');
        if (!$existsStmt) {
            $errorMessage = 'Unable to validate account. Please try again.';
        } else {
            $existsStmt->bind_param('s', $email);
            $existsStmt->execute();
            $existsResult = $existsStmt->get_result();
            $exists = $existsResult instanceof mysqli_result && $existsResult->num_rows > 0;
            $existsStmt->close();

            if ($exists) {
                $errorMessage = 'An account with this email already exists. Please log in.';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $status = 'active';

                $insertStmt = $conn->prepare(
                    'INSERT INTO client_users (full_name, email, phone, password, status, last_login_at, login_count)
                     VALUES (?, ?, ?, ?, ?, NOW(), 1)'
                );

                if (!$insertStmt) {
                    $errorMessage = 'Unable to create account. Please try again.';
                } else {
                    $insertStmt->bind_param('sssss', $fullName, $email, $phone, $passwordHash, $status);
                    $created = $insertStmt->execute();
                    $newClientId = (int) $insertStmt->insert_id;
                    $insertStmt->close();

                    if (!$created || $newClientId <= 0) {
                        $errorMessage = 'Unable to create account. Please try again.';
                    } else {
                        session_regenerate_id(true);
                        $_SESSION['role'] = 'client';
                        $_SESSION['user_id'] = $newClientId;
                        $_SESSION['client_id'] = $newClientId;
                        $_SESSION['user_name'] = $fullName;
                        $_SESSION['user_email'] = $email;
                        unset($_SESSION['admin_id'], $_SESSION['admin_role']);

                        header('Location: ../client/home.php');
                        exit;
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - NivaasBook</title>
    <style>
        :root {
            --blue: #003580;
            --blue-dark: #00295f;
            --bg: #f2f5f9;
            --card: #ffffff;
            --danger-bg: #fee2e2;
            --danger-text: #b42318;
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
            max-width: 480px;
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
            background: var(--danger-bg);
            color: var(--danger-text);
        }

        label {
            display: block;
            margin-bottom: 6px;
            color: #344054;
            font-weight: 600;
            font-size: 14px;
        }

        input {
            width: 100%;
            border: 1px solid #d0d5dd;
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 14px;
            font-size: 14px;
        }

        input:focus {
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
            <h1>Create Client Account</h1>
            <p>Join NivaasBook Rewards and start booking.</p>
        </header>

        <section class="content">
            <?php if (!empty($errorMessage)): ?>
                <div class="alert"><?php echo htmlspecialchars($errorMessage); ?></div>
            <?php endif; ?>

            <form method="post" action="register.php" novalidate>
                <label for="full_name">Full Name</label>
                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    value="<?php echo htmlspecialchars($fullName); ?>"
                    maxlength="100"
                    required
                >

                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?php echo htmlspecialchars($email); ?>"
                    autocomplete="email"
                    required
                >

                <label for="phone">Phone Number (optional)</label>
                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    value="<?php echo htmlspecialchars($phone); ?>"
                    maxlength="20"
                    placeholder="+977-98XXXXXXXX"
                >

                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    required
                >

                <label for="confirm_password">Confirm Password</label>
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    autocomplete="new-password"
                    required
                >

                <button type="submit">Create Free Account</button>
            </form>

            <div class="hint">
                Password rule: minimum 8 characters with at least one letter and one number.
            </div>

            <div class="actions">
                <a href="login.php">Already have an account? Log in</a>
                <a href="../services/services.php">Back to Services</a>
            </div>
        </section>
    </main>
</body>

</html>
