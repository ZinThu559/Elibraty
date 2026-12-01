<?php
// Prevent duplicate inclusion
if (!defined('ELIBRARY_APP')) {
    define('ELIBRARY_APP', true);
}

// Start PHP session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'elibrary');

/**
 * Get MySQLi Database Connection
 */
function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die("<div style='font-family:sans-serif;padding:30px;max-width:600px;margin:50px auto;background:#fee2e2;border:1px solid #f87171;border-radius:8px;color:#991b1b;'>
                <h2 style='margin-top:0;'>Database Connection Error</h2>
                <p>Could not connect to MySQL database <strong>" . htmlspecialchars(DB_NAME) . "</strong>.</p>
                <p style='font-size:12px;background:#fff;padding:10px;border-radius:4px;border:1px solid #fca5a5;'><strong>Details:</strong> " . htmlspecialchars($conn->connect_error) . "</p>
                <p>Please make sure MySQL is running in XAMPP and the database <code>elibrary</code> exists.</p>
            </div>");
        }
        $conn->set_charset("utf8mb4");
    }
    return $conn;
}

// Predefined Application Roles & Users
$SYSTEM_USERS = [
    'admin' => [
        'username' => 'admin',
        'password' => 'admin123',
        'name' => 'Zin Thu\'s Library',
        'role' => 'Administrator',
        'status' => 'Active'
    ],
    'librarian' => [
        'username' => 'librarian',
        'password' => 'lib123',
        'name' => 'Head Librarian',
        'role' => 'Librarian',
        'status' => 'Active'
    ],
    'staff' => [
        'username' => 'staff',
        'password' => 'staff123',
        'name' => 'Library Assistant',
        'role' => 'Staff',
        'status' => 'Active'
    ]
];

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user']) && !empty($_SESSION['user']['username']);
}

/**
 * Require login to access page
 */
function requireLogin() {
    if (!isLoggedIn()) {
        setFlash('warning', 'Please log in to access the E-Library system.');
        header('Location: login.php');
        exit;
    }
}

/**
 * Get current logged in user
 */
function getCurrentUser() {
    return $_SESSION['user'] ?? [
        'username' => 'guest',
        'name' => 'Guest User',
        'role' => 'Guest',
        'status' => 'Inactive'
    ];
}

/**
 * Check role permissions
 */
function canDelete() {
    $user = getCurrentUser();
    return $user['role'] === 'Administrator';
}

function canEdit() {
    $user = getCurrentUser();
    return in_array($user['role'], ['Administrator', 'Librarian']);
}

function canAdd() {
    $user = getCurrentUser();
    return in_array($user['role'], ['Administrator', 'Librarian']);
}

function canBorrowReturn() {
    $user = getCurrentUser();
    return in_array($user['role'], ['Administrator', 'Librarian', 'Staff']);
}

/**
 * Flash message helpers
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type, // success, error, warning, info
        'message' => $message
    ];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Auto-seed sample library data if tables are empty
 */
function seedDemoDataIfEmpty($conn) {
    $check = $conn->query("SELECT COUNT(*) AS cnt FROM book");
    if ($check && $row = $check->fetch_assoc()) {
        if ($row['cnt'] > 0) {
            return; // Already populated
        }
    }

    // Insert Genres
    $genres = ['Computer Science', 'Data Structures', 'Database Systems', 'Artificial Intelligence', 'Software Engineering', 'Literature & Fiction'];
    foreach ($genres as $g) {
        $stmt = $conn->prepare("INSERT IGNORE INTO genre (GenreName) VALUES (?)");
        $stmt->bind_param("s", $g);
        $stmt->execute();
        $stmt->close();
    }

    // Insert Authors
    $authors = ['Min Min', 'Thu Thu', 'Aye', 'Tun Aye', 'Win Win'];
    foreach ($authors as $a) {
        $stmt = $conn->prepare("INSERT INTO author (AuthorName) VALUES (?)");
        $stmt->bind_param("s", $a);
        $stmt->execute();
        $stmt->close();
    }

    // Insert Publishers
    $publishers = ['McGraw-Hill Education', 'Prentice Hall', 'MIT Press', 'Pearson Education', 'O\'Reilly Media', 'Addison-Wesley'];
    foreach ($publishers as $p) {
        $stmt = $conn->prepare("INSERT INTO publisher (PublisherName) VALUES (?)");
        $stmt->bind_param("s", $p);
        $stmt->execute();
        $stmt->close();
    }

    // Insert Members
    $members = ['Min Min', 'Thu Thu', 'Aye', 'Tun Aye', 'Win Win', 'Khin Khin'];
    foreach ($members as $m) {
        $stmt = $conn->prepare("INSERT INTO member (MemberName) VALUES (?)");
        $stmt->bind_param("s", $m);
        $stmt->execute();
        $stmt->close();
    }

    // Insert Books (10 Books)
    $sampleBooks = [
        ['978-0078022159', 'Database System Concepts', 2019, 1, 3, 1, 4],
        ['978-0132350884', 'Clean Code: A Handbook of Agile Software', 2008, 2, 5, 2, 3],
        ['978-0134610993', 'Artificial Intelligence: A Modern Approach', 2020, 3, 4, 4, 3],
        ['978-0262033848', 'Introduction to Algorithms', 2009, 5, 2, 3, 5],
        ['978-0201633610', 'Refactoring: Improving the Design of Existing Code', 2018, 6, 5, 6, 3],
        ['978-0201896831', 'The Art of Computer Programming', 2011, 4, 1, 6, 2],
        ['978-0133591620', 'Modern Operating Systems', 2014, 7, 8, 4, 4],
        ['978-0132126953', 'Computer Networks', 2011, 7, 7, 4, 3],
        ['978-0131103627', 'The C Programming Language', 1988, 8, 1, 2, 3],
        ['978-0321125217', 'Domain-Driven Design: Tackling Complexity in Software', 2003, 9, 5, 6, 3]
    ];

    foreach ($sampleBooks as $b) {
        $stmt = $conn->prepare("INSERT INTO book (ISBN, Title, PublicationYear, AuthorID, GenreID, PublisherID) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssiiii", $b[0], $b[1], $b[2], $b[3], $b[4], $b[5]);
        $stmt->execute();
        $bookId = $stmt->insert_id;
        $stmt->close();

        // Create copies
        $copyCount = $b[6];
        for ($i = 0; $i < $copyCount; $i++) {
            $status = 'Available';
            $conn->query("INSERT INTO book_copy (BookID, CopyStatus) VALUES ($bookId, '$status')");
        }
    }

    // Seed sample loans
    $conn->query("UPDATE book_copy SET CopyStatus = 'Borrowed' WHERE CopyID = 1");
    $conn->query("INSERT INTO loan (CopyID, MemberID, BorrowDate, DueDate, ReturnDate) VALUES (1, 1, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 6 DAY), NULL)");

    $conn->query("UPDATE book_copy SET CopyStatus = 'Borrowed' WHERE CopyID = 2");
    $conn->query("INSERT INTO loan (CopyID, MemberID, BorrowDate, DueDate, ReturnDate) VALUES (2, 2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 9 DAY), NULL)");

    $conn->query("INSERT INTO loan (CopyID, MemberID, BorrowDate, DueDate, ReturnDate) VALUES (5, 3, DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 16 DAY), DATE_SUB(CURDATE(), INTERVAL 18 DAY))");
}

// Seed on load
$db = getDB();
seedDemoDataIfEmpty($db);

/**
 * Render Header and Sidebar Navigation
 */
function renderHeader($pageTitle, $activeMenu = '', $extraActions = '') {
    $user = getCurrentUser();
    $flash = getFlash();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> - E-Library System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app-container">
    <!-- Sidebar Navigation -->
    <aside class="app-sidebar">
        <div class="sidebar-header">
            <img src="logo.jpg" alt="E-Library Owl Logo" style="width: 38px; height: 38px; border-radius: 50%; object-fit: cover; border: 2px solid #3b82f6; box-shadow: 0 2px 5px rgba(0,0,0,0.3); background:#fff;">
            <div class="sidebar-title">E-<span>LIBRARY</span></div>
        </div>

        <ul class="sidebar-menu">
            <li class="menu-category">Main Menu</li>
            <li class="menu-item">
                <a href="dashboard.php" class="menu-link <?php echo ($activeMenu === 'dashboard') ? 'active' : ''; ?>">
                    <span class="icon">&#128202;</span>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="books.php" class="menu-link <?php echo ($activeMenu === 'books') ? 'active' : ''; ?>">
                    <span class="icon">&#128214;</span>
                    <span>Books</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="authors.php" class="menu-link <?php echo ($activeMenu === 'authors') ? 'active' : ''; ?>">
                    <span class="icon">&#9997;&#65039;</span>
                    <span>Authors</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="genres.php" class="menu-link <?php echo ($activeMenu === 'genres') ? 'active' : ''; ?>">
                    <span class="icon">&#127991;&#65039;</span>
                    <span>Genres</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="publishers.php" class="menu-link <?php echo ($activeMenu === 'publishers') ? 'active' : ''; ?>">
                    <span class="icon">&#127970;</span>
                    <span>Publishers</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="members.php" class="menu-link <?php echo ($activeMenu === 'members') ? 'active' : ''; ?>">
                    <span class="icon">&#128101;</span>
                    <span>Members</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="loans.php" class="menu-link <?php echo ($activeMenu === 'loans') ? 'active' : ''; ?>">
                    <span class="icon">&#128260;</span>
                    <span>Borrow / Return</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="reports.php" class="menu-link <?php echo ($activeMenu === 'reports') ? 'active' : ''; ?>">
                    <span class="icon">&#128196;</span>
                    <span>Reports</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="users.php" class="menu-link <?php echo ($activeMenu === 'users') ? 'active' : ''; ?>">
                    <span class="icon">&#128272;</span>
                    <span>Users</span>
                </a>
            </li>
        </ul>

        <div class="sidebar-footer">
            <div class="user-snippet">
                <div class="user-avatar"><?php echo strtoupper(substr($user['name'], 0, 1)); ?></div>
                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($user['name']); ?></div>
                    <div class="user-role"><?php echo htmlspecialchars($user['role']); ?></div>
                </div>
                <a href="logout.php" title="Logout" style="color:#ef4444;font-size:18px;text-decoration:none;padding:4px;">&#x274C;</a>
            </div>
        </div>
    </aside>

    <!-- Main Content Area -->
    <main class="app-main">
        <header class="app-header">
            <div class="header-left">
                <div>
                    <h1 class="page-title"><?php echo htmlspecialchars($pageTitle); ?></h1>
                    <div class="page-subtitle">E-Library Management & Circulation System</div>
                </div>
            </div>
            <div class="header-right">
                <?php if (!empty($extraActions)): ?>
                    <?php echo $extraActions; ?>
                <?php endif; ?>
                <span class="badge <?php 
                    echo ($user['role'] === 'Administrator') ? 'badge-admin' : (($user['role'] === 'Librarian') ? 'badge-librarian' : 'badge-staff'); 
                ?>">
                    &#9679; <?php echo htmlspecialchars($user['role']); ?>
                </span>
                <a href="logout.php" class="btn btn-outline btn-sm">&#128682; Logout</a>
            </div>
        </header>

        <div class="app-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?>">
                    <div class="alert-content">
                        <strong>
                            <?php 
                            if ($flash['type'] === 'success') echo '&#10004; Success:';
                            elseif ($flash['type'] === 'error' || $flash['type'] === 'danger') echo '&#10006; Error:';
                            elseif ($flash['type'] === 'warning') echo '&#9888; Warning:';
                            else echo '&#8505; Info:';
                            ?>
                        </strong>
                        <span><?php echo htmlspecialchars($flash['message']); ?></span>
                    </div>
                    <button type="button" class="alert-close" onclick="this.parentElement.style.display='none';">&times;</button>
                </div>
            <?php endif; ?>
    <?php
}

/**
 * Render Footer Layout
 */
function renderFooter() {
    ?>
        </div>
    </main>
</div>

<!-- Universal Delete Confirmation Modal (Matching Reference Design) -->
<div id="universalDeleteModal" class="confirm-modal-overlay" style="display: none;" onclick="if(event.target===this) closeDeleteModal();">
    <div class="confirm-modal-box">
        <div class="confirm-modal-icon">!</div>
        <h3 id="deleteModalTitle" class="confirm-modal-title">Are you sure you want to delete this?</h3>
        <p id="deleteModalDesc" class="confirm-modal-desc">All current records and data will be permanently deleted from the database.</p>
        <div class="confirm-modal-actions">
            <button type="button" id="confirmDeleteSubmitBtn" class="btn-modal-danger">Yes, continue</button>
            <button type="button" onclick="closeDeleteModal()" class="btn-modal-cancel">No, go back</button>
        </div>
    </div>
</div>

<script>
let activeDeleteCallback = null;

function showDeleteConfirm(title, description, onConfirm) {
    document.getElementById('deleteModalTitle').innerText = title || "Are you sure you want to delete this item?";
    document.getElementById('deleteModalDesc').innerText = description || "All associated records and data will be permanently deleted from the database.";
    activeDeleteCallback = onConfirm;
    document.getElementById('universalDeleteModal').style.display = 'flex';
}

function closeDeleteModal() {
    document.getElementById('universalDeleteModal').style.display = 'none';
    activeDeleteCallback = null;
}

document.getElementById('confirmDeleteSubmitBtn').addEventListener('click', function() {
    if (typeof activeDeleteCallback === 'function') {
        activeDeleteCallback();
    } else if (activeDeleteCallback && activeDeleteCallback.submit) {
        activeDeleteCallback.submit();
    }
    closeDeleteModal();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeDeleteModal();
});
</script>
</body>
</html>
    <?php
}
