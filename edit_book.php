<?php
require_once 'db.php';
requireLogin();

if (!canEdit()) {
    setFlash('error', 'Access denied. You do not have permission to edit books.');
    header('Location: books.php');
    exit;
}

$conn = getDB();
$bookId = (int)($_GET['id'] ?? 0);

if ($bookId <= 0) {
    setFlash('error', 'Invalid book ID.');
    header('Location: books.php');
    exit;
}

$stmt = $conn->prepare("SELECT * FROM book WHERE BookID = ?");
$stmt->bind_param("i", $bookId);
$stmt->execute();
$bookRes = $stmt->get_result();

if ($bookRes->num_rows === 0) {
    setFlash('error', 'Book not found.');
    header('Location: books.php');
    exit;
}

$book = $bookRes->fetch_assoc();
$stmt->close();

$error = '';
$title = $book['Title'];
$isbn = $book['ISBN'];
$year = $book['PublicationYear'];
$authorId = (int)$book['AuthorID'];
$genreId = (int)$book['GenreID'];
$publisherId = (int)$book['PublisherID'];

// Handle update form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'update';

    if ($action === 'add_copy') {
        $copyStmt = $conn->prepare("INSERT INTO book_copy (BookID, CopyStatus) VALUES (?, 'Available')");
        $copyStmt->bind_param("i", $bookId);
        $copyStmt->execute();
        $copyStmt->close();
        setFlash('success', 'New physical copy added to inventory.');
        header("Location: edit_book.php?id=$bookId");
        exit;
    }

    if ($action === 'update') {
        $title = trim($_POST['title'] ?? '');
        $isbn = trim($_POST['isbn'] ?? '');
        $year = (int)($_POST['year'] ?? 0);
        $authorId = (int)($_POST['author_id'] ?? 0);
        $genreId = (int)($_POST['genre_id'] ?? 0);
        $publisherId = (int)($_POST['publisher_id'] ?? 0);

        if (empty($title) || empty($isbn) || empty($year) || empty($authorId) || empty($genreId) || empty($publisherId)) {
            $error = 'All fields marked with an asterisk (*) are required.';
        } elseif ($year < 1500 || $year > (int)date('Y') + 1) {
            $error = 'Please enter a valid 4-digit publication year.';
        } else {
            // Check unique ISBN excluding current book
            $check = $conn->prepare("SELECT BookID FROM book WHERE ISBN = ? AND BookID != ?");
            $check->bind_param("si", $isbn, $bookId);
            $check->execute();
            $checkRes = $check->get_result();

            if ($checkRes->num_rows > 0) {
                $error = "Another book is already registered with ISBN '$isbn'.";
            } else {
                $update = $conn->prepare("UPDATE book SET ISBN = ?, Title = ?, PublicationYear = ?, AuthorID = ?, GenreID = ?, PublisherID = ? WHERE BookID = ?");
                $update->bind_param("ssiiiii", $isbn, $title, $year, $authorId, $genreId, $publisherId, $bookId);
                
                if ($update->execute()) {
                    setFlash('success', "Book details for '$title' updated successfully.");
                    header('Location: books.php');
                    exit;
                } else {
                    $error = 'Database update error: ' . $conn->error;
                }
                $update->close();
            }
            $check->close();
        }
    }
}

// Fetch copies for this book
$copiesRes = $conn->query("SELECT * FROM book_copy WHERE BookID = $bookId ORDER BY CopyID ASC");

$authors = $conn->query("SELECT AuthorID, AuthorName FROM author ORDER BY AuthorName ASC");
$genres = $conn->query("SELECT GenreID, GenreName FROM genre ORDER BY GenreName ASC");
$publishers = $conn->query("SELECT PublisherID, PublisherName FROM publisher ORDER BY PublisherName ASC");

renderHeader('Update Book', 'books');
?>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px;">
    
    <!-- Edit Form -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">&#9998; Update Book #<?php echo $bookId; ?></h2>
            <a href="books.php" class="btn btn-outline btn-sm">&larr; Back to Catalog</a>
        </div>

        <form method="POST" action="edit_book.php?id=<?php echo $bookId; ?>">
            <input type="hidden" name="action" value="update">
            <div class="card-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error">
                        <div class="alert-content">
                            <span>&#10006; <?php echo htmlspecialchars($error); ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label" for="isbn">ISBN <span class="required">*</span></label>
                        <input type="text" id="isbn" name="isbn" class="form-control" required value="<?php echo htmlspecialchars($isbn); ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="year">Publication Year <span class="required">*</span></label>
                        <input type="number" id="year" name="year" class="form-control" min="1500" max="<?php echo date('Y')+1; ?>" required value="<?php echo htmlspecialchars($year); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="title">Book Title <span class="required">*</span></label>
                    <input type="text" id="title" name="title" class="form-control" required value="<?php echo htmlspecialchars($title); ?>">
                </div>

                <div class="form-grid-3">
                    <div class="form-group">
                        <label class="form-label" for="author_id">Author <span class="required">*</span></label>
                        <select id="author_id" name="author_id" class="form-select" required>
                            <?php if ($authors): ?>
                                <?php while ($a = $authors->fetch_assoc()): ?>
                                    <option value="<?php echo $a['AuthorID']; ?>" <?php echo ($authorId === (int)$a['AuthorID']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($a['AuthorName']); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="genre_id">Genre <span class="required">*</span></label>
                        <select id="genre_id" name="genre_id" class="form-select" required>
                            <?php if ($genres): ?>
                                <?php while ($g = $genres->fetch_assoc()): ?>
                                    <option value="<?php echo $g['GenreID']; ?>" <?php echo ($genreId === (int)$g['GenreID']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($g['GenreName']); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="publisher_id">Publisher <span class="required">*</span></label>
                        <select id="publisher_id" name="publisher_id" class="form-select" required>
                            <?php if ($publishers): ?>
                                <?php while ($p = $publishers->fetch_assoc()): ?>
                                    <option value="<?php echo $p['PublisherID']; ?>" <?php echo ($publisherId === (int)$p['PublisherID']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($p['PublisherName']); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="card-footer">
                <a href="books.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">&#10004; Update Book Information</button>
            </div>
        </form>
    </div>

    <!-- Copies Management Panel -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">&#128218; Inventory Copies (<?php echo $copiesRes ? $copiesRes->num_rows : 0; ?>)</h2>
        </div>
        <div class="card-body">
            <table class="data-table" style="margin-bottom: 16px;">
                <thead>
                    <tr>
                        <th>Copy ID</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($copiesRes && $copiesRes->num_rows > 0): ?>
                        <?php while ($cp = $copiesRes->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?php echo $cp['CopyID']; ?></strong></td>
                                <td>
                                    <span class="badge <?php echo ($cp['CopyStatus'] === 'Available') ? 'badge-available' : 'badge-borrowed'; ?>">
                                        <?php echo htmlspecialchars($cp['CopyStatus']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="2" style="color:#64748b;">No physical copies found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <form method="POST" action="edit_book.php?id=<?php echo $bookId; ?>">
                <input type="hidden" name="action" value="add_copy">
                <button type="submit" class="btn btn-secondary" style="width: 100%;">
                    &#10133; Add New Physical Copy
                </button>
            </form>
        </div>
    </div>

</div>

<?php renderFooter(); ?>
