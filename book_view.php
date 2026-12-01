<?php
require_once 'db.php';
requireLogin();

$conn = getDB();
$bookId = (int)($_GET['id'] ?? 0);

if ($bookId <= 0) {
    setFlash('error', 'Invalid book ID specified.');
    header('Location: books.php');
    exit;
}

$stmt = $conn->prepare("
    SELECT 
        b.*, 
        a.AuthorName, 
        g.GenreName, 
        p.PublisherName
    FROM book b
    JOIN author a ON b.AuthorID = a.AuthorID
    JOIN genre g ON b.GenreID = g.GenreID
    JOIN publisher p ON b.PublisherID = p.PublisherID
    WHERE b.BookID = ?
");
$stmt->bind_param("i", $bookId);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    setFlash('error', 'Book details could not be found.');
    header('Location: books.php');
    exit;
}

$book = $res->fetch_assoc();
$stmt->close();

// Fetch all physical copies
$copiesStmt = $conn->prepare("SELECT * FROM book_copy WHERE BookID = ? ORDER BY CopyID ASC");
$copiesStmt->bind_param("i", $bookId);
$copiesStmt->execute();
$copiesRes = $copiesStmt->get_result();

// Fetch loan history for this book
$loansStmt = $conn->prepare("
    SELECT 
        l.LoanID, 
        l.CopyID, 
        l.BorrowDate, 
        l.DueDate, 
        l.ReturnDate,
        m.MemberName
    FROM loan l
    JOIN book_copy bc ON l.CopyID = bc.CopyID
    JOIN member m ON l.MemberID = m.MemberID
    WHERE bc.BookID = ?
    ORDER BY (l.ReturnDate IS NULL) DESC, l.BorrowDate DESC
");
$loansStmt->bind_param("i", $bookId);
$loansStmt->execute();
$loansRes = $loansStmt->get_result();

$extraActions = '';
if (canEdit()) {
    $extraActions .= '<a href="edit_book.php?id='.$bookId.'" class="btn btn-accent btn-sm">&#9998; Edit Book</a> ';
}
if (canDelete()) {
    $extraActions .= '<a href="delete_book.php?id='.$bookId.'" class="btn btn-danger btn-sm">&#128465; Delete</a> ';
}

renderHeader('Book Details: ' . $book['Title'], 'books', $extraActions);
?>

<!-- Book Specification Header Card -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">&#128214; Book Specification Details</h2>
        <a href="books.php" class="btn btn-outline btn-sm">&larr; Back to Catalog</a>
    </div>
    <div class="card-body">
        <div class="details-grid">
            <div class="detail-item">
                <div class="detail-label">Book ID</div>
                <div class="detail-val">#<?php echo $book['BookID']; ?></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">ISBN</div>
                <div class="detail-val"><code><?php echo htmlspecialchars($book['ISBN']); ?></code></div>
            </div>
            <div class="detail-item" style="grid-column: span 2;">
                <div class="detail-label">Book Title</div>
                <div class="detail-val" style="font-size: 16px; color: #1e3a8a;"><?php echo htmlspecialchars($book['Title']); ?></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Author</div>
                <div class="detail-val"><?php echo htmlspecialchars($book['AuthorName']); ?></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Genre</div>
                <div class="detail-val">
                    <span class="badge badge-primary"><?php echo htmlspecialchars($book['GenreName']); ?></span>
                </div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Publisher</div>
                <div class="detail-val"><?php echo htmlspecialchars($book['PublisherName']); ?></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Publication Year</div>
                <div class="detail-val"><?php echo htmlspecialchars($book['PublicationYear']); ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Physical Copies & Inventory Status -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">&#128218; Physical Book Copies in Inventory (<?php echo $copiesRes ? $copiesRes->num_rows : 0; ?> Total)</h2>
        <?php if (canEdit()): ?>
            <a href="edit_book.php?id=<?php echo $bookId; ?>" class="btn btn-primary btn-sm">&#10133; Add Copy</a>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 100px;">Copy ID</th>
                    <th>Book Title</th>
                    <th>Status</th>
                    <th>Current Circulation</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($copiesRes && $copiesRes->num_rows > 0): ?>
                    <?php while ($cp = $copiesRes->fetch_assoc()): ?>
                        <?php 
                            // Check who currently holds this copy if borrowed
                            $currLoan = $conn->query("SELECT l.*, m.MemberName FROM loan l JOIN member m ON l.MemberID = m.MemberID WHERE l.CopyID = {$cp['CopyID']} AND l.ReturnDate IS NULL LIMIT 1");
                            $activeHolding = ($currLoan && $currLoan->num_rows > 0) ? $currLoan->fetch_assoc() : null;
                        ?>
                        <tr>
                            <td><strong>Copy #<?php echo $cp['CopyID']; ?></strong></td>
                            <td><?php echo htmlspecialchars($book['Title']); ?></td>
                            <td>
                                <span class="badge <?php echo ($cp['CopyStatus'] === 'Available') ? 'badge-available' : 'badge-borrowed'; ?>">
                                    <?php echo ($cp['CopyStatus'] === 'Available') ? '&#9989; Available' : '&#128214; Borrowed'; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($activeHolding): ?>
                                    <span>Borrowed by <strong><?php echo htmlspecialchars($activeHolding['MemberName']); ?></strong> (Due: <?php echo htmlspecialchars($activeHolding['DueDate']); ?>)</span>
                                <?php else: ?>
                                    <span style="color: #64748b;">Ready on shelf to be loaned</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align:center; color:#64748b; padding:20px;">No physical copies found for this book.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Loan History for this book -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">&#128260; Circulation & Borrowing History</h2>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Loan ID</th>
                    <th>Copy #</th>
                    <th>Borrower Member</th>
                    <th>Borrow Date</th>
                    <th>Due Date</th>
                    <th>Return Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($loansRes && $loansRes->num_rows > 0): ?>
                    <?php while ($ln = $loansRes->fetch_assoc()): ?>
                        <?php 
                            $isRet = !empty($ln['ReturnDate']);
                            $isLate = !$isRet && (strtotime($ln['DueDate']) < strtotime(date('Y-m-d')));
                        ?>
                        <tr>
                            <td>#<?php echo $ln['LoanID']; ?></td>
                            <td>Copy #<?php echo $ln['CopyID']; ?></td>
                            <td><strong><?php echo htmlspecialchars($ln['MemberName']); ?></strong></td>
                            <td><?php echo htmlspecialchars($ln['BorrowDate']); ?></td>
                            <td><?php echo htmlspecialchars($ln['DueDate']); ?></td>
                            <td><?php echo $isRet ? htmlspecialchars($ln['ReturnDate']) : '<span style="color:#64748b;">Not Returned</span>'; ?></td>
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
                    <tr>
                        <td colspan="7" style="text-align:center; color:#64748b; padding:20px;">No loans recorded yet for this book.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php renderFooter(); ?>
