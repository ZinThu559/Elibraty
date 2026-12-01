<?php
require_once 'db.php';
requireLogin();

if (!canDelete()) {
    setFlash('error', 'Access denied. Only Administrators have permission to delete books.');
    header('Location: books.php');
    exit;
}

$conn = getDB();
$bookId = (int)($_GET['id'] ?? 0);

if ($bookId <= 0) {
    setFlash('error', 'Invalid book identifier.');
    header('Location: books.php');
    exit;
}

// Fetch book details
$stmt = $conn->prepare("
    SELECT 
        b.*, 
        a.AuthorName, 
        g.GenreName, 
        p.PublisherName,
        COUNT(bc.CopyID) AS TotalCopies,
        SUM(CASE WHEN bc.CopyStatus = 'Borrowed' THEN 1 ELSE 0 END) AS BorrowedCopies
    FROM book b
    JOIN author a ON b.AuthorID = a.AuthorID
    JOIN genre g ON b.GenreID = g.GenreID
    JOIN publisher p ON b.PublisherID = p.PublisherID
    LEFT JOIN book_copy bc ON b.BookID = bc.BookID
    WHERE b.BookID = ?
    GROUP BY b.BookID
");
$stmt->bind_param("i", $bookId);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    setFlash('error', 'Book not found.');
    header('Location: books.php');
    exit;
}

$book = $res->fetch_assoc();
$stmt->close();

$hasActiveLoans = ((int)$book['BorrowedCopies'] > 0);

// Check past loan records linked to any copy of this book
$pastLoansCheck = $conn->query("
    SELECT COUNT(l.LoanID) AS cnt 
    FROM loan l 
    JOIN book_copy bc ON l.CopyID = bc.CopyID 
    WHERE bc.BookID = $bookId
");
$pastLoansCount = ($pastLoansCheck && $row = $pastLoansCheck->fetch_assoc()) ? (int)$row['cnt'] : 0;

// Process deletion upon confirmation POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    if ($hasActiveLoans) {
        setFlash('error', 'Cannot delete book while physical copies are currently borrowed out on loan.');
        header("Location: books.php");
        exit;
    }

    $conn->begin_transaction();
    try {
        // Remove past returned loans linked to copies of this book if any
        $conn->query("DELETE l FROM loan l INNER JOIN book_copy bc ON l.CopyID = bc.CopyID WHERE bc.BookID = $bookId");
        
        // Remove book copies
        $conn->query("DELETE FROM book_copy WHERE BookID = $bookId");

        // Remove book
        $delStmt = $conn->prepare("DELETE FROM book WHERE BookID = ?");
        $delStmt->bind_param("i", $bookId);
        $delStmt->execute();
        $delStmt->close();

        $conn->commit();
        setFlash('success', "Book '{$book['Title']}' and its copies have been permanently deleted.");
        header('Location: books.php');
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        setFlash('error', "Failed to delete book: " . $e->getMessage());
        header('Location: books.php');
        exit;
    }
}

renderHeader('Confirm Delete Book', 'books');
?>

<div style="display: flex; justify-content: center; padding: 40px 16px;">
    <div class="confirm-modal-box" style="box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1), 0 8px 10px -6px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; width: 100%; max-width: 520px;">
        <div class="confirm-modal-icon">!</div>
        
        <h2 class="confirm-modal-title">Are you sure you want to delete this book?</h2>
        
        <p class="confirm-modal-desc">
            All current book copies, catalog details, and records for <strong>"<?php echo htmlspecialchars($book['Title']); ?>"</strong> (ISBN: <code><?php echo htmlspecialchars($book['ISBN']); ?></code>) will be permanently deleted from the database.
        </p>

        <?php if ($hasActiveLoans): ?>
            <div class="alert alert-error" style="text-align: left; margin-bottom: 24px;">
                <div class="alert-content">
                    <strong>Cannot Delete:</strong>
                    <span>This book has <strong><?php echo $book['BorrowedCopies']; ?></strong> physical copy/copies currently on active loan. You must process their return before deleting.</span>
                </div>
            </div>
            <div class="confirm-modal-actions">
                <a href="loans.php" class="btn btn-primary" style="border-radius: 9999px; padding: 10px 28px;">&#128260; Go to Circulation / Returns</a>
                <a href="books.php" class="btn-modal-cancel">No, go back</a>
            </div>
        <?php else: ?>
            <form method="POST" action="delete_book.php?id=<?php echo $bookId; ?>">
                <input type="hidden" name="confirm_delete" value="1">
                <div class="confirm-modal-actions">
                    <button type="submit" class="btn-modal-danger">Yes, continue</button>
                    <a href="books.php" class="btn-modal-cancel">No, go back</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php renderFooter(); ?>
