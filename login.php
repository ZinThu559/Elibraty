<?php
require_once 'db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } elseif (isset($SYSTEM_USERS[$username]) && $SYSTEM_USERS[$username]['password'] === $password) {
        // Successful login
        $_SESSION['user'] = $SYSTEM_USERS[$username];
        setFlash('success', 'Welcome back, ' . $SYSTEM_USERS[$username]['name'] . '! Logged in as ' . $SYSTEM_USERS[$username]['role'] . '.');
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Invalid username or password. Please check your credentials.';
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - E-Library Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-body">

<div class="login-card">
    <div class="login-header">
        <div style="display: flex; justify-content: center; margin-bottom: 12px;">
            <img src="logo.jpg" alt="E-Library Owl Logo" style="width: 76px; height: 76px; border-radius: 50%; border: 3px solid #3b82f6; box-shadow: 0 4px 12px rgba(0,0,0,0.4); object-fit: cover; background: #ffffff;">
        </div>
        <div class="login-brand">
            E-<span>LIBRARY</span>
        </div>
        <div class="login-desc">University Library Management & Circulation System</div>
    </div>

    <div class="login-content">
        <?php if ($flash): ?>
            <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?>">
                <div class="alert-content">
                    <span><?php echo htmlspecialchars($flash['message']); ?></span>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <div class="alert-content">
                    <span>&#10006; <?php echo htmlspecialchars($error); ?></span>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="form-group">
                <label class="form-label" for="username">Username</label>
                <input type="text" id="username" name="username" class="form-control" placeholder="Enter username (e.g. admin)" required autofocus value="<?php echo htmlspecialchars($_POST['username'] ?? 'admin'); ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Enter password (e.g. admin123)" required value="<?php echo htmlspecialchars($_POST['password'] ?? 'admin123'); ?>">
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 10px; font-size: 14px; margin-top: 8px;">
                Sign In to Library Portal
            </button>
        </form>

        <div class="demo-box">
            <div class="demo-title">Quick Demo Login Accounts:</div>
            <div class="demo-chips">
                <button type="button" class="chip" onclick="fillLogin('admin', 'admin123')">
                    &#128081; <strong>Administrator</strong> (admin / admin123)
                </button>
                <button type="button" class="chip" onclick="fillLogin('librarian', 'lib123')">
                    &#128214; <strong>Librarian</strong> (librarian / lib123)
                </button>
                <button type="button" class="chip" onclick="fillLogin('staff', 'staff123')">
                    &#128100; <strong>Staff</strong> (staff / staff123)
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function fillLogin(u, p) {
    document.getElementById('username').value = u;
    document.getElementById('password').value = p;
}
</script>

</body>
</html>
