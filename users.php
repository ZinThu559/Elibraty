<?php
require_once 'db.php';
requireLogin();

// Switch active user role simulation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['switch_user'])) {
    $targetUsername = $_POST['switch_user'];
    if (isset($SYSTEM_USERS[$targetUsername])) {
        $_SESSION['user'] = $SYSTEM_USERS[$targetUsername];
        setFlash('success', 'Switched active session to user: ' . $SYSTEM_USERS[$targetUsername]['name'] . ' (' . $SYSTEM_USERS[$targetUsername]['role'] . ').');
        header('Location: users.php');
        exit;
    }
}

$currentUser = getCurrentUser();
renderHeader('User Roles & Permissions', 'users');
?>

<!-- Current Active Session Card -->
<div class="card" style="margin-bottom: 24px; border: 2px solid #3b82f6;">
    <div class="card-header" style="background-color: #eff6ff;">
        <h2 class="card-title" style="color: #1e3a8a;">&#128100; Current Active User Session</h2>
        <span class="badge <?php 
            echo ($currentUser['role'] === 'Administrator') ? 'badge-admin' : (($currentUser['role'] === 'Librarian') ? 'badge-librarian' : 'badge-staff'); 
        ?>">
            Active: <?php echo htmlspecialchars($currentUser['role']); ?>
        </span>
    </div>
    <div class="card-body">
        <div class="details-grid">
            <div class="detail-item">
                <div class="detail-label">Full Name</div>
                <div class="detail-val"><?php echo htmlspecialchars($currentUser['name']); ?></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Username</div>
                <div class="detail-val"><code><?php echo htmlspecialchars($currentUser['username']); ?></code></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">System Role</div>
                <div class="detail-val"><?php echo htmlspecialchars($currentUser['role']); ?></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Account Status</div>
                <div class="detail-val" style="color: #15803d;">&#9679; Active</div>
            </div>
        </div>
    </div>
</div>

<!-- System User Accounts Table -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">&#128272; Registered System Users & Roles</h2>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>User Name</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Actions / Switch Account</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($SYSTEM_USERS as $u): ?>
                    <?php $isCurrent = ($currentUser['username'] === $u['username']); ?>
                    <tr style="<?php echo $isCurrent ? 'background-color: #eff6ff;' : ''; ?>">
                        <td>
                            <strong><?php echo htmlspecialchars($u['name']); ?></strong>
                            <?php if ($isCurrent): ?>
                                <span style="font-size: 11px; color: #2563eb; font-weight: 700; margin-left: 6px;">(You)</span>
                            <?php endif; ?>
                        </td>
                        <td><code><?php echo htmlspecialchars($u['username']); ?></code></td>
                        <td>
                            <span class="badge <?php 
                                echo ($u['role'] === 'Administrator') ? 'badge-admin' : (($u['role'] === 'Librarian') ? 'badge-librarian' : 'badge-staff'); 
                            ?>">
                                <?php echo htmlspecialchars($u['role']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-available">&#9679; <?php echo htmlspecialchars($u['status']); ?></span>
                        </td>
                        <td>
                            <?php if (!$isCurrent): ?>
                                <form method="POST" action="users.php" style="display:inline;">
                                    <input type="hidden" name="switch_user" value="<?php echo $u['username']; ?>">
                                    <button type="submit" class="btn btn-secondary btn-sm">
                                        &#128260; Switch to this Role
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="badge badge-primary">Current Active Session</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Role Permissions Matrix -->
<div class="card" style="margin-top: 24px;">
    <div class="card-header">
        <h2 class="card-title">&#128203; Role Access Control Matrix</h2>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Feature / Operation</th>
                    <th style="text-align: center;">Administrator</th>
                    <th style="text-align: center;">Librarian</th>
                    <th style="text-align: center;">Staff</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>View & Search Books / Catalog</strong></td>
                    <td style="text-align:center; color:#15803d; font-weight:700;">&#10004; Allowed</td>
                    <td style="text-align:center; color:#15803d; font-weight:700;">&#10004; Allowed</td>
                    <td style="text-align:center; color:#15803d; font-weight:700;">&#10004; Allowed</td>
                </tr>
                <tr>
                    <td><strong>Add New Books & Physical Copies</strong></td>
                    <td style="text-align:center; color:#15803d; font-weight:700;">&#10004; Allowed</td>
                    <td style="text-align:center; color:#15803d; font-weight:700;">&#10004; Allowed</td>
                    <td style="text-align:center; color:#dc2626;">&#10006; Restricted</td>
                </tr>
                <tr>
                    <td><strong>Update / Edit Books & Catalog Info</strong></td>
                    <td style="text-align:center; color:#15803d; font-weight:700;">&#10004; Allowed</td>
                    <td style="text-align:center; color:#15803d; font-weight:700;">&#10004; Allowed</td>
                    <td style="text-align:center; color:#dc2626;">&#10006; Restricted</td>
                </tr>
                <tr>
                    <td><strong>Delete Books & Catalog Entities</strong></td>
                    <td style="text-align:center; color:#15803d; font-weight:700;">&#10004; Allowed</td>
                    <td style="text-align:center; color:#dc2626;">&#10006; Restricted</td>
                    <td style="text-align:center; color:#dc2626;">&#10006; Restricted</td>
                </tr>
                <tr>
                    <td><strong>Issue Loans & Process Returns (Circulation)</strong></td>
                    <td style="text-align:center; color:#15803d; font-weight:700;">&#10004; Allowed</td>
                    <td style="text-align:center; color:#15803d; font-weight:700;">&#10004; Allowed</td>
                    <td style="text-align:center; color:#15803d; font-weight:700;">&#10004; Allowed</td>
                </tr>
                <tr>
                    <td><strong>Manage Authors, Genres & Publishers</strong></td>
                    <td style="text-align:center; color:#15803d; font-weight:700;">&#10004; Full Access</td>
                    <td style="text-align:center; color:#15803d; font-weight:700;">&#10004; Add / Edit</td>
                    <td style="text-align:center; color:#64748b;">View Only</td>
                </tr>
                <tr>
                    <td><strong>View Reports & Overdue Analytics</strong></td>
                    <td style="text-align:center; color:#15803d; font-weight:700;">&#10004; Allowed</td>
                    <td style="text-align:center; color:#15803d; font-weight:700;">&#10004; Allowed</td>
                    <td style="text-align:center; color:#15803d; font-weight:700;">&#10004; Allowed</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php renderFooter(); ?>
