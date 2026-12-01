<?php
require_once 'db.php';

header('Content-Type: text/html; charset=utf-8');
$conn = getDB();

$tables = ['author', 'genre', 'publisher', 'book', 'book_copy', 'member', 'loan'];
$statusResults = [];
$totalRows = 0;

foreach ($tables as $t) {
    $res = $conn->query("SELECT COUNT(*) AS cnt FROM `$t`");
    if ($res && $row = $res->fetch_assoc()) {
        $count = (int)$row['cnt'];
        $totalRows += $count;
        $statusResults[$t] = [
            'status' => 'OK',
            'count' => $count
        ];
    } else {
        $statusResults[$t] = [
            'status' => 'ERROR: ' . $conn->error,
            'count' => 0
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Database Connection Diagnostic - E-Library</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f8fafc; padding: 40px 20px; color: #0f172a; }
        .diag-card { max-width: 650px; margin: 0 auto; background: #fff; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); padding: 28px; border: 1px solid #e2e8f0; }
        .badge-success { background: #dcfce7; color: #166534; padding: 4px 10px; border-radius: 9999px; font-weight: 700; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 18px; }
        th, td { padding: 10px 14px; text-align: left; border-bottom: 1px solid #e2e8f0; font-size: 13.5px; }
        th { background: #f1f5f9; color: #475569; }
    </style>
</head>
<body>
<div class="diag-card">
    <div style="display:flex; align-items:center; justify-content:space-between;">
        <h2 style="margin:0; color:#1e3a8a;">&#128218; E-Library Connection Test</h2>
        <span class="badge-success">&#10004; CONNECTED</span>
    </div>
    <hr style="margin: 16px 0; border: 0; border-top: 1px solid #e2e8f0;">
    
    <p><strong>MySQL Host:</strong> <code><?php echo htmlspecialchars(DB_HOST); ?></code></p>
    <p><strong>MySQL Database:</strong> <code><?php echo htmlspecialchars(DB_NAME); ?></code> (phpMyAdmin)</p>
    <p><strong>MySQL User:</strong> <code><?php echo htmlspecialchars(DB_USER); ?></code></p>
    <p><strong>Server Version:</strong> <code><?php echo htmlspecialchars($conn->server_info); ?></code></p>
    <p><strong>Connection Status:</strong> <code><?php echo htmlspecialchars($conn->stat()); ?></code></p>

    <h3 style="margin-top: 24px; color:#1e3a8a;">Table Verification Status</h3>
    <table>
        <thead>
            <tr>
                <th>Table Name</th>
                <th>Status</th>
                <th>Records in phpMyAdmin</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($statusResults as $tbl => $data): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($tbl); ?></strong></td>
                    <td><span class="badge-success">&#10004; <?php echo htmlspecialchars($data['status']); ?></span></td>
                    <td><strong><?php echo $data['count']; ?></strong> records</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div style="margin-top: 24px; text-align: right;">
        <a href="dashboard.php" style="background:#1e3a8a; color:#fff; padding:8px 18px; border-radius:6px; text-decoration:none; font-weight:600;">Go to Dashboard &rarr;</a>
    </div>
</div>
</body>
</html>
