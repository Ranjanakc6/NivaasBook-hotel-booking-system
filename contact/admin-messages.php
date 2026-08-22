<?php
require_once __DIR__ . '/../admin/check-session.php';
require_once __DIR__ . '/../admin/db-config.php';

$schemaErrors = ensureRequiredTables($conn, ['contact_messages']);

// Mark message as read when viewing
if (isset($_GET['view_id']) && empty($schemaErrors)) {
    $view_id = (int) $_GET['view_id'];
    $updateStmt = $conn->prepare("UPDATE contact_messages SET status='read' WHERE id = ?");
    if ($updateStmt) {
        $updateStmt->bind_param('i', $view_id);
        $updateStmt->execute();
        $updateStmt->close();
    }
}

// Delete message
if (isset($_GET['delete_id']) && empty($schemaErrors)) {
    $delete_id = (int) $_GET['delete_id'];
    $deleteStmt = $conn->prepare("DELETE FROM contact_messages WHERE id = ?");
    if ($deleteStmt) {
        $deleteStmt->bind_param('i', $delete_id);
        $deleteStmt->execute();
        $deleteStmt->close();
        header("Location: admin-messages.php");
        exit();
    }
}

// Get all contact messages
$sql = "SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 100";
$result = empty($schemaErrors) ? $conn->query($sql) : false;

if (!$result) {
    if (empty($schemaErrors)) {
        die("Query error: " . $conn->error);
    }
}

// Count statistics
$new_count = 0;
$total_count = 0;
if (empty($schemaErrors)) {
    $new_count = (int) ($conn->query("SELECT COUNT(*) as count FROM contact_messages WHERE status='new'")->fetch_assoc()['count'] ?? 0);
    $total_count = (int) ($conn->query("SELECT COUNT(*) as count FROM contact_messages")->fetch_assoc()['count'] ?? 0);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Contact Messages</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            color: #333;
        }

        .admin-header {
            background: linear-gradient(135deg, #003580 0%, #004fa3 100%);
            color: white;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .admin-header h1 {
            font-size: 1.8em;
            margin-bottom: 10px;
        }

        .admin-header p {
            opacity: 0.9;
            font-size: 0.95em;
        }

        .header-actions a {
            display: inline-block;
            color: white;
            text-decoration: none;
            border: 1px solid rgba(255, 255, 255, 0.45);
            border-radius: 6px;
            padding: 7px 11px;
            font-size: 0.9em;
            margin-left: 8px;
        }

        .header-actions a:hover {
            background: rgba(255, 255, 255, 0.18);
        }

        .admin-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .stats-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .stat-card .number {
            font-size: 2em;
            font-weight: bold;
            color: #003580;
            margin: 10px 0;
        }

        .stat-card .label {
            color: #666;
            font-size: 0.9em;
        }

        .messages-section {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .messages-section h2 {
            margin-bottom: 20px;
            color: #003580;
        }

        .message-table {
            width: 100%;
            border-collapse: collapse;
        }

        .message-table th {
            background: #f5f7fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #003580;
            border-bottom: 2px solid #003580;
        }

        .message-table td {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }

        .message-table tr:hover {
            background: #f9f9f9;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.85em;
            font-weight: 600;
        }

        .status-new {
            background: #fff3cd;
            color: #856404;
        }

        .status-read {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-replied {
            background: #d4edda;
            color: #155724;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.85em;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-view {
            background: #003580;
            color: white;
        }

        .btn-view:hover {
            background: #004fa3;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        .btn-delete:hover {
            background: #c82333;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .modal-content {
            background-color: white;
            margin: 10% auto;
            padding: 30px;
            border: 1px solid #888;
            border-radius: 8px;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .modal-header {
            font-size: 1.3em;
            font-weight: bold;
            margin-bottom: 15px;
            color: #003580;
        }

        .modal-info {
            margin: 10px 0;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }

        .modal-info strong {
            color: #003580;
            width: 100px;
            display: inline-block;
        }

        .modal-message {
            background: #f5f7fa;
            padding: 15px;
            border-radius: 4px;
            margin: 15px 0;
            min-height: 100px;
            white-space: pre-wrap;
            word-wrap: break-word;
        }

        .modal-close {
            float: right;
            font-size: 1.5em;
            font-weight: bold;
            color: #aaa;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .modal-close:hover {
            color: #000;
        }

        .modal-button {
            margin-top: 20px;
            padding: 10px 15px;
            background: #003580;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.95em;
        }

        .modal-button:hover {
            background: #004fa3;
        }

        .no-data {
            text-align: center;
            padding: 40px 20px;
            color: #666;
        }

        .no-data i {
            font-size: 3em;
            color: #ccc;
            margin-bottom: 15px;
        }

        @media (max-width: 768px) {
            .header-actions a {
                margin-left: 0;
                margin-right: 8px;
                margin-top: 8px;
            }

            .message-table {
                font-size: 0.9em;
            }

            .message-table th,
            .message-table td {
                padding: 8px;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>

<body>

    <!-- Admin Header -->
    <div class="admin-header">
        <div class="header-row">
            <div>
                <h1><i class="fa-solid fa-envelope"></i> Contact Messages</h1>
                <p>Manage all customer inquiries and messages</p>
            </div>
            <div class="header-actions">
                <a href="../admin/dashboard.php">Dashboard</a>
                <a href="../admin/logout.php" onclick="return confirm('Logout now?');">Logout</a>
            </div>
        </div>
    </div>

    <!-- Admin Container -->
    <div class="admin-container">

        <!-- Statistics -->
        <div class="stats-section">
            <div class="stat-card">
                <i class="fa-solid fa-envelope" style="color: #003580; font-size: 1.8em;"></i>
                <div class="number"><?php echo $new_count; ?></div>
                <div class="label">New Messages</div>
            </div>
            <div class="stat-card">
                <i class="fa-solid fa-inbox" style="color: #004fa3; font-size: 1.8em;"></i>
                <div class="number"><?php echo $total_count; ?></div>
                <div class="label">Total Messages</div>
            </div>
        </div>

        <!-- Messages Table -->
        <div class="messages-section">
            <h2>Recent Messages</h2>

            <?php if (!empty($schemaErrors)): ?>
                <div class="no-data">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <h3>Schema Setup Issue</h3>
                    <p><?php echo htmlspecialchars(implode(' | ', $schemaErrors)); ?></p>
                </div>
            <?php elseif ($result && $result->num_rows > 0): ?>
                <table class="message-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Subject</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo htmlspecialchars($row['email']); ?></td>
                                <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                <td><?php echo htmlspecialchars($row['subject']); ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $row['status']; ?>">
                                        <?php echo ucfirst($row['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-view" onclick="viewMessage(<?php echo $row['id']; ?>)">
                                            <i class="fa-solid fa-eye"></i> View
                                        </button>
                                        <a href="?delete_id=<?php echo $row['id']; ?>" class="btn btn-delete" onclick="return confirm('Are you sure?')">
                                            <i class="fa-solid fa-trash"></i> Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <i class="fa-solid fa-inbox"></i>
                    <h3>No Messages Yet</h3>
                    <p>There are no contact messages at this time.</p>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <!-- Message Modal -->
    <div id="messageModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal()">&times;</span>
            <div class="modal-header">Message Details</div>
            <div id="modalBody"></div>
            <button class="modal-button" onclick="closeModal()">Close</button>
        </div>
    </div>

    <script>
        function viewMessage(id) {
            // Fetch message details via AJAX
            fetch(`get-message.php?id=${encodeURIComponent(id)}`)
                .then(async response => {
                    const data = await response.json();
                    if (!response.ok) {
                        throw new Error(data.error || 'Unable to fetch message.');
                    }
                    return data;
                })
                .then(data => {
                    const modalBody = document.getElementById('modalBody');
                    modalBody.innerHTML = `
                        <div class="modal-info">
                            <strong>From:</strong> ${escapeHtml(data.name)}
                        </div>
                        <div class="modal-info">
                            <strong>Email:</strong> <a href="mailto:${escapeHtml(data.email)}">${escapeHtml(data.email)}</a>
                        </div>
                        <div class="modal-info">
                            <strong>Phone:</strong> <a href="tel:${escapeHtml(data.phone)}">${escapeHtml(data.phone)}</a>
                        </div>
                        <div class="modal-info">
                            <strong>Subject:</strong> ${escapeHtml(data.subject)}
                        </div>
                        <div class="modal-info">
                            <strong>Date:</strong> ${data.created_at}
                        </div>
                        <div class="modal-info">
                            <strong>Status:</strong> ${data.status}
                        </div>
                        <div style="margin-top: 20px;">
                            <strong>Message:</strong>
                            <div class="modal-message">${escapeHtml(data.message)}</div>
                        </div>
                    `;
                    document.getElementById('messageModal').style.display = 'block';
                })
                .catch(error => {
                    alert(error.message || 'Unable to load message.');
                });
        }

        function closeModal() {
            document.getElementById('messageModal').style.display = 'none';
        }

        function escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return String(text ?? '').replace(/[&<>"']/g, m => map[m]);
        }

        // Close modal when clicking outside
        window.onclick = function (event) {
            const modal = document.getElementById('messageModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>

</body>

</html>

<?php
$conn->close();
?>
