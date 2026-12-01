<?php
require_once 'db.php';
requireLogin();

$conn = getDB();
$search = trim($_GET['search'] ?? '');
$viewMemberId = (int)($_GET['view'] ?? 0);

// Handle Member Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Add Member
    if ($action === 'add' && canAdd()) {
        $name = trim($_POST['member_name'] ?? '');
        if (empty($name)) {
            setFlash('error', 'Member full name is required.');
        } else {
            $stmt = $conn->prepare("INSERT INTO member (MemberName) VALUES (?)");
            $stmt->bind_param("s", $name);
            if ($stmt->execute()) {
                setFlash('success', "Member '$name' registered successfully.");
            } else {
                setFlash('error', 'Failed to add member: ' . $conn->error);
            }
            $stmt->close();
        }
        header('Location: members.php');
        exit;
    }

    // Update Member
    if ($action === 'update' && canEdit()) {
        $id = (int)($_POST['member_id'] ?? 0);
        $name = trim($_POST['member_name'] ?? '');
        if (empty($name) || $id <= 0) {
            setFlash('error', 'Valid member ID and name are required.');
        } else {
            $stmt = $conn->prepare("UPDATE member SET MemberName = ? WHERE MemberID = ?");
            $stmt->bind_param("si", $name, $id);
            if ($stmt->execute()) {
                setFlash('success', "Member #$id updated successfully.");
            } else {
                setFlash('error', 'Failed to update member: ' . $conn->error);
            }
            $stmt->close();
        }
        header('Location: members.php');
        exit;
    }

    // Delete Member
    if ($action === 'delete' && canDelete()) {
        $id = (int)($_POST['member_id'] ?? 0);
        if ($id <= 0) {
            setFlash('error', 'Invalid member ID.');
        } else {
            // Check active borrowed loans
            $check = $conn->query("SELECT COUNT(*) AS cnt FROM loan WHERE MemberID = $id AND ReturnDate IS NULL");
            $activeCount = ($check && $r = $check->fetch_assoc()) ? (int)$r['cnt'] : 0;

            if ($activeCount > 0) {
                setFlash('error', "Cannot delete member. Member currently holds $activeCount active borrowed book(s).");
            } else {
                $conn->begin_transaction();
                try {
                    // Remove completed loan logs for this member
                    $conn->query("DELETE FROM loan WHERE MemberID = $id");
                    // Remove member
                    $delStmt = $conn->prepare("DELETE FROM member WHERE MemberID = ?");
                    $delStmt->bind_param("i", $id);
                    $delStmt->execute();
                    $delStmt->close();

                    $conn->commit();
                    setFlash('success', 'Member deleted successfully.');
                } catch (Exception $e) {
                    $conn->rollback();
                    setFlash('error', 'Failed to delete member: ' . $e->getMessage());
                }
            }
        }
        header('Location: members.php');
        exit;
    }
}

// Fetch Members List
$sql = "
    SELECT 
        m.MemberID, 
        m.MemberName,
        SUM(CASE WHEN l.ReturnDate IS NULL AND l.LoanID IS NOT NULL THEN 1 ELSE 0 END) AS ActiveLoans,
        COUNT(l.LoanID) AS TotalLoans
    FROM member m
    LEFT JOIN loan l ON m.MemberID = l.MemberID
    WHERE 1=1
";
if (!empty($search)) {
    $sql .= " AND m.MemberName LIKE '%" . $conn->real_escape_string($search) . "%'";
}
$sql .= " GROUP BY m.MemberID ORDER BY m.MemberName ASC";
$membersRes = $conn->query($sql);

// If viewing a member's loan history
$memberDetails = null;
$memberLoans = null;
if ($viewMemberId > 0) {
    $mStmt = $conn->prepare("SELECT * FROM member WHERE MemberID = ?");
    $mStmt->bind_param("i", $viewMemberId);
    $mStmt->execute();
    $memberDetails = $mStmt->get_result()->fetch_assoc();
    $mStmt->close();

    if ($memberDetails) {
        $mlStmt = $conn->prepare("
            SELECT l.*, bc.CopyID, b.Title, b.ISBN 
            FROM loan l
            JOIN book_copy bc ON l.CopyID = bc.CopyID
            JOIN book b ON bc.BookID = b.BookID
            WHERE l.MemberID = ?
            ORDER BY (l.ReturnDate IS NULL) DESC, l.BorrowDate DESC
        ");
        $mlStmt->bind_param("i", $viewMemberId);
        $mlStmt->execute();
        $memberLoans = $mlStmt->get_result();
        $mlStmt->close();
    }
}

renderHeader('Library Members Management', 'members');
?>

<?php if ($memberDetails): ?>
    <!-- Member View Detail Panel -->
    <div class="card" style="border: 2px solid #3b82f6; margin-bottom: 24px;">
        <div class="card-header" style="background-color: #eff6ff;">
            <h2 class="card-title" style="color: #1e3a8a;">
                &#128101; Member Profile: <?php echo htmlspecialchars($memberDetails['MemberName']); ?> (ID #<?php echo $memberDetails['MemberID']; ?>)
            </h2>
            <a href="members.php" class="btn btn-outline btn-sm">&times; Close Member Profile</a>
        </div>
        <div class="card-body">
            <h3 style="font-size: 14px; margin-bottom: 12px; font-weight: 700;">Circulation & Borrowing Records:</h3>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Book Title</th>
                            <th>Copy ID</th>
                            <th>Borrow Date</th>
                            <th>Due Date</th>
                            <th>Return Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($memberLoans && $memberLoans->num_rows > 0): ?>
                            <?php while ($ml = $memberLoans->fetch_assoc()): ?>
                                <?php 
                                    $isRet = !empty($ml['ReturnDate']);
                                    $isLate = !$isRet && (strtotime($ml['DueDate']) < strtotime(date('Y-m-d')));
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($ml['Title']); ?></strong></td>
                                    <td>Copy #<?php echo $ml['CopyID']; ?></td>
                                    <td><?php echo htmlspecialchars($ml['BorrowDate']); ?></td>
                                    <td><?php echo htmlspecialchars($ml['DueDate']); ?></td>
                                    <td><?php echo $isRet ? htmlspecialchars($ml['ReturnDate']) : '<em>Active</em>'; ?></td>
                                    <td>
                                        <?php if ($isRet): ?>
                                            <span class="badge badge-returned">&#10004; Returned</span>
                                        <?php elseif ($isLate): ?>
                                            <span class="badge badge-overdue">&#9888; Overdue</span>
                                        <?php else: ?>
                                            <span class="badge badge-borrowed">&#128214; On Loan</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" style="text-align:center; color:#64748b; padding:16px;">This member has no recorded loans.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 24px;">
    
    <!-- Add Member Card -->
    <?php if (canAdd()): ?>
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">&#128100; Register New Member</h2>
            </div>
            <form method="POST" action="members.php">
                <input type="hidden" name="action" value="add">
                <div class="card-body">
                    <div class="form-group">
                        <label class="form-label" for="member_name">Member Full Name <span class="required">*</span></label>
                        <input type="text" id="member_name" name="member_name" class="form-control" placeholder="e.g. Alex Johnson" required>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary" style="width: 100%;">&#10004; Register Member</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- Members List Table -->
    <div class="card" style="<?php echo !canAdd() ? 'grid-column: span 2;' : ''; ?>">
        <div class="card-header">
            <h2 class="card-title">&#128101; Registered Members (<?php echo $membersRes ? $membersRes->num_rows : 0; ?>)</h2>
        </div>

        <form method="GET" action="members.php" class="filter-bar" style="margin: 16px 20px 0;">
            <div class="search-wrap">
                <input type="text" name="search" class="form-control search-input" placeholder="Search member by name..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <button type="submit" class="btn btn-secondary">Search</button>
            <?php if (!empty($search)): ?>
                <a href="members.php" class="btn btn-outline">Clear</a>
            <?php endif; ?>
        </form>

        <div class="table-responsive" style="padding: 16px 20px;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 70px;">ID</th>
                        <th>Member Name</th>
                        <th>Active Loans</th>
                        <th>Total History</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($membersRes && $membersRes->num_rows > 0): ?>
                        <?php while ($m = $membersRes->fetch_assoc()): ?>
                            <?php $active = (int)$m['ActiveLoans']; ?>
                            <tr>
                                <td><strong>#<?php echo $m['MemberID']; ?></strong></td>
                                <td>
                                    <a href="members.php?view=<?php echo $m['MemberID']; ?>" style="font-weight: 700;">
                                        <?php echo htmlspecialchars($m['MemberName']); ?>
                                    </a>
                                </td>
                                <td>
                                    <span class="badge <?php echo ($active > 0) ? 'badge-borrowed' : 'badge-available'; ?>">
                                        <?php echo $active; ?> Active
                                    </span>
                                </td>
                                <td>
                                    <span style="color: #64748b;"><?php echo $m['TotalLoans']; ?> total loans</span>
                                </td>
                                <td style="text-align: right;">
                                    <div class="action-group" style="justify-content: flex-end;">
                                        <a href="members.php?view=<?php echo $m['MemberID']; ?>" class="btn btn-outline btn-sm" title="View Member History">
                                            &#128065; View
                                        </a>
                                        <?php if (canEdit()): ?>
                                            <button type="button" class="btn btn-secondary btn-sm" onclick="editMember(<?php echo $m['MemberID']; ?>, '<?php echo addslashes($m['MemberName']); ?>')">
                                                &#9998; Edit
                                            </button>
                                        <?php endif; ?>
                                        <?php if (canDelete()): ?>
                                            <form method="POST" action="members.php" id="delMemForm_<?php echo $m['MemberID']; ?>" style="display:inline;">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="member_id" value="<?php echo $m['MemberID']; ?>">
                                                <button type="button" class="btn btn-danger btn-sm" onclick="showDeleteConfirm('Are you sure you want to delete this member?', 'Member &quot;<?php echo htmlspecialchars(addslashes($m['MemberName'])); ?>&quot; will be permanently deleted from the system.', document.getElementById('delMemForm_<?php echo $m['MemberID']; ?>'));">
                                                    &#128465; Delete
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: #64748b; padding: 24px;">No library members found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Edit Member Script -->
<script>
function editMember(id, name) {
    const newName = prompt("Update Member Full Name for ID #" + id + ":", name);
    if (newName !== null && newName.trim() !== "") {
        const form = document.createElement("form");
        form.method = "POST";
        form.action = "members.php";

        const actInput = document.createElement("input");
        actInput.type = "hidden";
        actInput.name = "action";
        actInput.value = "update";
        form.appendChild(actInput);

        const idInput = document.createElement("input");
        idInput.type = "hidden";
        idInput.name = "member_id";
        idInput.value = id;
        form.appendChild(idInput);

        const nameInput = document.createElement("input");
        nameInput.type = "hidden";
        nameInput.name = "member_name";
        nameInput.value = newName.trim();
        form.appendChild(nameInput);

        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php renderFooter(); ?>
