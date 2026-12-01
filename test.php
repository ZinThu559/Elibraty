<?php
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Page</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            background: #f8fafc;
            color: #1e293b;
        }
        .card {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            text-align: center;
            max-width: 400px;
            width: 100%;
        }
        .badge {
            display: inline-block;
            background: #dcfce7;
            color: #166534;
            font-size: 0.875rem;
            font-weight: 600;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            margin-bottom: 1rem;
        }
        h1 {
            font-size: 1.5rem;
            margin: 0 0 0.5rem;
        }
        p {
            color: #64748b;
            font-size: 0.95rem;
            margin: 0.5rem 0;
        }
    </style>
</head>
<body>
    <div class="card">
        <span class="badge">✓ Working</span>
        <h1>XAMPP Test Page</h1>
        <p>File created successfully in <code>New folder/</code></p>
        <p><small>PHP Version: <?php echo phpversion(); ?> | Server Time: <?php echo date('Y-m-d H:i:s'); ?></small></p>
    </div>
</body>
</html>
