<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
include 'db.php';

// Fetch all inquiries from the database
$result = $conn->query("SELECT * FROM inquiries ORDER BY submitted_at DESC");
$inquiries = [];
if ($result) {
    while($row = $result->fetch_assoc()) {
        $inquiries[] = $row;
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Inquiries - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { margin: 0; font-family: 'Segoe UI', sans-serif; background: linear-gradient(135deg, #e8f0ff, #fde7f9); transition: background 0.3s ease; padding: 1rem; box-sizing: border-box; min-height:100vh; }
        body.dark-mode { background: linear-gradient(135deg, #0f0f0f, #2e1a2b); }
        .page-container { max-width: 1200px; margin: auto; padding: 1.5rem; border-radius: 16px; background: #ffffff; box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1); color: #1e1e2f; }
        body.dark-mode .page-container { background: #1e1e2f; color: #f0f0f0; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem; }
        .page-header h2 { margin: 0; font-size: 1.8rem; }
        .header-actions { display: flex; gap: 1rem; align-items: center; }
        .btn { padding: 0.7rem 1.2rem; border-radius: 6px; text-decoration: none; font-weight: bold; border: none; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; gap: 0.5rem; }
        .btn-back { background: #1e1e2f; color: white; }
        .btn-mode { background: #1e1e2f; color: white; }
        body.dark-mode .btn-back { background: #4a4a5e; }
        body.dark-mode .btn-mode { background: #f0f0f0; color: #1e1e2f; }
        .inquiries-table { width: 100%; border-collapse: collapse; }
        .inquiries-table th, .inquiries-table td { padding: 1rem; text-align: left; border-bottom: 1px solid #e0e0e0; }
        body.dark-mode .inquiries-table th, body.dark-mode .inquiries-table td { border-bottom-color: #444; }
        .inquiries-table thead { font-size: 0.9rem; text-transform: uppercase; color: #555; }
        body.dark-mode .inquiries-table thead { color: #bbb; }

        @media (max-width: 900px) {
            body { padding: 0.5rem; }
            .page-container { padding: 1rem; }
            .page-header { flex-direction: column; align-items: flex-start; gap: 1rem; }
            .header-actions { width: 100%; flex-direction: column; align-items: stretch; }
            .header-actions .btn { justify-content: center; }
            .inquiries-table { display: block; width: 100%; }
            .inquiries-table thead, .inquiries-table tbody, .inquiries-table tr { display: block; }
            .inquiries-table thead { display: none; }
            .inquiries-table tr { border-bottom: 1px solid #ddd; margin-bottom: 1rem; padding-bottom: 1rem; }
            body.dark-mode .inquiries-table tr { border-bottom-color: #444; }
            .inquiries-table td { display: flex; justify-content: space-between; align-items: center; padding: 0.5rem 0; text-align: right !important; border-bottom: none; }
            .inquiries-table td::before { content: attr(data-label); font-weight: bold; text-align: left; padding-right: 1rem; }
        }
    </style>
</head>
<body class="admin-page">
    <div class="page-container">
        <header class="page-header">
            <h2>🔔 Customer Inquiries</h2>
            <div class="header-actions">
                <a href="dashboard.php" class="btn btn-back">⬅ Back</a>
                <button class="btn btn-mode" onclick="toggleDarkMode()">🌓 Mode</button>
            </div>
        </header>

        <main>
            <table class="inquiries-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Customer Name</th>
                        <th>Contact</th>
                        <th>Interested In</th>
                        <th>Home Loan?</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($inquiries)): ?>
                        <?php foreach($inquiries as $inquiry): ?>
                            <tr>
                                <td data-label="Date"><?= date("M d, Y", strtotime($inquiry['submitted_at'])) ?></td>
                                <td data-label="Customer"><?= htmlspecialchars($inquiry['name']) ?></td>
                                <td data-label="Contact">
                                    <?= htmlspecialchars($inquiry['phone']) ?><br>
                                    <?= htmlspecialchars($inquiry['email']) ?>
                                </td>
                                <td data-label="Property">
                                    <strong><?= htmlspecialchars($inquiry['property_name']) ?></strong><br>
                                    <small>Interests: <?= htmlspecialchars($inquiry['configurations_interested'] ?: 'N/A') ?></small>
                                </td>
                                <td data-label="Home Loan?"><?= $inquiry['wants_home_loan'] ? 'Yes' : 'No' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align:center; padding: 2rem;">No inquiries have been received yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </main>
    </div>

    <script>
      function toggleDarkMode() { document.body.classList.toggle('dark-mode'); localStorage.setItem('theme', document.body.classList.contains('dark-mode') ? 'dark' : 'light'); }
      window.onload = () => { if (localStorage.getItem('theme') === 'dark') { document.body.classList.add('dark-mode'); } };
    </script>
</body>
</html>