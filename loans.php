<?php
require_once 'db.php';
requireLogin();

$conn = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Return Action
    if ($action === 'return' && canBorrowReturn()) {
        $loanId = (int)($_POST['loan_id'] ?? 0);
        $stmt = $conn->prepare("SELECT CopyID FROM loan WHERE LoanID = ? AND ReturnDate IS NULL");
        $stmt->bind_param("i", $loanId);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows > 0) {
            $loan = $res->fetch_assoc();
            $copyId = $loan['CopyID'];

            $conn->begin_transaction();
            try {
                $retStmt = $conn->prepare("UPDATE loan SET ReturnDate = CURDATE() WHERE LoanID = ?");
                $retStmt->bind_param("i", $loanId);
                $retStmt->execute();

                $cpStmt = $conn->prepare("UPDATE book_copy SET CopyStatus = 'Available' WHERE CopyID = ?");
                $cpStmt->bind_param("i", $copyId);
                $cpStmt->execute();

                $conn->commit();
                setFlash('success', "Book Copy #$copyId successfully processed as returned.");
            } catch (Exception $e) {
                $conn->rollback();
                setFlash('error', "Error processing return: " . $e->getMessage());
            }
        }
        header('Location: loans.php');
        exit;
    }

    // Borrow Action
    if ($action === 'borrow' && canBorrowReturn()) {
        $memberId = (int)($_POST['member_id'] ?? 0);
        $copyId = (int)($_POST['copy_id'] ?? 0);
        $borrowDate = trim($_POST['borrow_date'] ?? date('Y-m-d'));
        $dueDate = trim($_POST['due_date'] ?? date('Y-m-d', strtotime('+14 days')));

        if (empty($memberId) || empty($copyId) || empty($borrowDate) || empty($dueDate)) {
            setFlash('error', 'All borrowing fields (Member, Copy, Borrow Date, Due Date) are required.');
        } else {
            $checkCopy = $conn->prepare("SELECT CopyStatus FROM book_copy WHERE CopyID = ?");
            $checkCopy->bind_param("i", $copyId);
            $checkCopy->execute();
            $cpRes = $checkCopy->get_result();

            if ($cpRes->num_rows === 0) {
                setFlash('error', 'Selected book copy was not found.');
            } else {
                $cp = $cpRes->fetch_assoc();
                if ($cp['CopyStatus'] !== 'Available') {
                    setFlash('error', 'Selected book copy is currently unavailable (already borrowed).');
                } else {
                    $conn->begin_transaction();
                    try {
                        $loanInsert = $conn->prepare("INSERT INTO loan (CopyID, MemberID, BorrowDate, DueDate, ReturnDate) VALUES (?, ?, ?, ?, NULL)");
                        $loanInsert->bind_param("iiss", $copyId, $memberId, $borrowDate, $dueDate);
                        $loanInsert->execute();

                        $updateCopy = $conn->prepare("UPDATE book_copy SET CopyStatus = 'Borrowed' WHERE CopyID = ?");
                        $updateCopy->bind_param("i", $copyId);
                        $updateCopy->execute();

                        $conn->commit();
                        setFlash('success', 'Book successfully issued on loan to member.');
                    } catch (Exception $e) {
                        $conn->rollback();
                        setFlash('error', 'Failed to issue loan: ' . $e->getMessage());
                    }
                }
            }
        }
        header('Location: loans.php');
        exit;
    }
}

// Active Loans Query
$activeLoans = $conn->query("
    SELECT 
        l.LoanID, l.BorrowDate, l.DueDate,
        bc.CopyID, b.Title, b.ISBN,
        m.MemberID, m.MemberName,
        DATEDIFF(CURDATE(), l.DueDate) AS DaysOverdue
    FROM loan l
    JOIN book_copy bc ON l.CopyID = bc.CopyID
    JOIN book b ON bc.BookID = b.BookID
    JOIN member m ON l.MemberID = m.MemberID
    WHERE l.ReturnDate IS NULL
    ORDER BY l.DueDate ASC
");

// Returned Loans History Query
$historyLoans = $conn->query("
    SELECT 
        l.LoanID, l.BorrowDate, l.DueDate, l.ReturnDate,
        bc.CopyID, b.Title, b.ISBN,
        m.MemberName
    FROM loan l
    JOIN book_copy bc ON l.CopyID = bc.CopyID
    JOIN book b ON bc.BookID = b.BookID
    JOIN member m ON l.MemberID = m.MemberID
    WHERE l.ReturnDate IS NOT NULL
    ORDER BY l.ReturnDate DESC
    LIMIT 15
");

// Available Copies Dropdown
$availableCopies = $conn->query("
    SELECT bc.CopyID, b.Title, b.ISBN, a.AuthorName
    FROM book_copy bc
    JOIN book b ON bc.BookID = b.BookID
    JOIN author a ON b.AuthorID = a.AuthorID
    WHERE bc.CopyStatus = 'Available'
    ORDER BY b.Title ASC
");

$membersList = $conn->query("SELECT MemberID, MemberName FROM member ORDER BY MemberName ASC");

renderHeader('Circulation: Borrow & Return', 'loans');
?>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 24px;">
    
    <!-- Issue Loan Form -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">&#128260; Borrow Book</h2>
        </div>
        <form method="POST" action="loans.php">
            <input type="hidden" name="action" value="borrow">
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label" for="member_id">Select Member <span class="required">*</span></label>
                    <select id="member_id" name="member_id" class="form-select" required>
                        <option value="">Choose Borrower...</option>
                        <?php if ($membersList): ?>
                            <?php while ($m = $membersList->fetch_assoc()): ?>
                                <option value="<?php echo $m['MemberID']; ?>">
                                    <?php echo htmlspecialchars($m['MemberName']); ?> (ID #<?php echo $m['MemberID']; ?>)
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="copy_id">Select Available Book Copy <span class="required">*</span></label>
                    <select id="copy_id" name="copy_id" class="form-select" required>
                        <option value="">Choose Available Copy...</option>
                        <?php if ($availableCopies && $availableCopies->num_rows > 0): ?>
                            <?php while ($c = $availableCopies->fetch_assoc()): ?>
                                <option value="<?php echo $c['CopyID']; ?>">
                                    <?php echo htmlspecialchars($c['Title']); ?> &bull; Copy #<?php echo $c['CopyID']; ?> (<?php echo htmlspecialchars($c['AuthorName']); ?>)
                                </option>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <option value="" disabled>No copies currently available in inventory</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="borrow_date">Borrow Date <span class="required">*</span></label>
                    <input type="date" id="borrow_date" name="borrow_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="due_date">Due Date <span class="required">*</span></label>
                    <input type="date" id="due_date" name="due_date" class="form-control" value="<?php echo date('Y-m-d', strtotime('+14 days')); ?>" required>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary" style="width: 100%;">&#128214; Issue Book Loan</button>
            </div>
        </form>
    </div>

    <!-- Active Loan List -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">&#128214; Active Loans List (<?php echo $activeLoans ? $activeLoans->num_rows : 0; ?>)</h2>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Copy & Book</th>
                        <th>Member</th>
                        <th>Borrowed</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Return</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($activeLoans && $activeLoans->num_rows > 0): ?>
                        <?php while ($l = $activeLoans->fetch_assoc()): ?>
                            <?php $isOverdue = $l['DaysOverdue'] > 0; ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($l['Title']); ?></strong>
                                    <div style="font-size: 11px; color:#64748b;">Copy #<?php echo $l['CopyID']; ?> &bull; ISBN: <?php echo htmlspecialchars($l['ISBN']); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($l['MemberName']); ?></td>
                                <td><?php echo htmlspecialchars($l['BorrowDate']); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($l['DueDate']); ?>
                                    <?php if ($isOverdue): ?>
                                        <div style="font-size: 11px; color: #b91c1c; font-weight: 700;"><?php echo $l['DaysOverdue']; ?> days late</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($isOverdue): ?>
                                        <span class="badge badge-overdue">&#9888; Overdue</span>
                                    <?php else: ?>
                                        <span class="badge badge-borrowed">&#128214; On Loan</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" action="loans.php" style="display:inline;">
                                        <input type="hidden" name="action" value="return">
                                        <input type="hidden" name="loan_id" value="<?php echo $l['LoanID']; ?>">
                                        <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Confirm return for Copy #<?php echo $l['CopyID']; ?>?');">
                                            Return
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #64748b; padding: 24px;">No active loans currently issued.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Borrowing & Return History -->
<div class="card" style="margin-top: 24px;">
    <div class="card-header">
        <h2 class="card-title">&#9989; Completed Return History</h2>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Loan #</th>
                    <th>Book Title</th>
                    <th>Member</th>
                    <th>Borrow Date</th>
                    <th>Due Date</th>
                    <th>Returned On</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($historyLoans && $historyLoans->num_rows > 0): ?>
                    <?php while ($h = $historyLoans->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo $h['LoanID']; ?></td>
                            <td><?php echo htmlspecialchars($h['Title']); ?> (Copy #<?php echo $h['CopyID']; ?>)</td>
                            <td><?php echo htmlspecialchars($h['MemberName']); ?></td>
                            <td><?php echo htmlspecialchars($h['BorrowDate']); ?></td>
                            <td><?php echo htmlspecialchars($h['DueDate']); ?></td>
                            <td><?php echo htmlspecialchars($h['ReturnDate']); ?></td>
                            <td><span class="badge badge-returned">&#10004; Returned</span></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align:center; color:#64748b; padding:20px;">No return history found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php renderFooter(); ?>
