<?php
require_once 'db.php';
requireLogin();

if (!canAdd()) {
    setFlash('error', 'Access denied. Only Administrators and Librarians can add new books.');
    header('Location: books.php');
    exit;
}

$conn = getDB();
$error = '';
$title = '';
$isbn = '';
$year = date('Y');
$authorId = 0;
$genreId = 0;
$publisherId = 0;
$copies = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $isbn = trim($_POST['isbn'] ?? '');
    $year = (int)($_POST['year'] ?? 0);
    $authorId = (int)($_POST['author_id'] ?? 0);
    $genreId = (int)($_POST['genre_id'] ?? 0);
    $publisherId = (int)($_POST['publisher_id'] ?? 0);
    $copies = max(1, min(20, (int)($_POST['copies'] ?? 1)));

    if (empty($title) || empty($isbn) || empty($year) || empty($authorId) || empty($genreId) || empty($publisherId)) {
        $error = 'All required fields marked with an asterisk (*) must be filled.';
    } elseif ($year < 1500 || $year > (int)date('Y') + 1) {
        $error = 'Please enter a valid 4-digit publication year.';
    } else {
        $checkStmt = $conn->prepare("SELECT BookID FROM book WHERE ISBN = ?");
        $checkStmt->bind_param("s", $isbn);
        $checkStmt->execute();
        $checkRes = $checkStmt->get_result();
        
        if ($checkRes->num_rows > 0) {
            $error = "A book with ISBN '$isbn' already exists in the database. ISBN must be unique.";
        } else {
            $conn->begin_transaction();
            try {
                $insertStmt = $conn->prepare("INSERT INTO book (ISBN, Title, PublicationYear, AuthorID, GenreID, PublisherID) VALUES (?, ?, ?, ?, ?, ?)");
                $insertStmt->bind_param("ssiiii", $isbn, $title, $year, $authorId, $genreId, $publisherId);
                $insertStmt->execute();
                $newBookId = $insertStmt->insert_id;
                $insertStmt->close();

                $copyStmt = $conn->prepare("INSERT INTO book_copy (BookID, CopyStatus) VALUES (?, 'Available')");
                for ($i = 0; $i < $copies; $i++) {
                    $copyStmt->bind_param("i", $newBookId);
                    $copyStmt->execute();
                }
                $copyStmt->close();

                $conn->commit();
                setFlash('success', "Book '$title' successfully added with $copies initial physical cop" . ($copies > 1 ? 'ies' : 'y') . ".");
                header('Location: books.php');
                exit;
            } catch (Exception $e) {
                $conn->rollback();
                $error = 'Database error: ' . $e->getMessage();
            }
        }
        $checkStmt->close();
    }
}

$authors = $conn->query("SELECT AuthorID, AuthorName FROM author ORDER BY AuthorName ASC");
$genres = $conn->query("SELECT GenreID, GenreName FROM genre ORDER BY GenreName ASC");
$publishers = $conn->query("SELECT PublisherID, PublisherName FROM publisher ORDER BY PublisherName ASC");

renderHeader('Add New Book', 'books');
?>

<div class="card" style="max-width: 780px; margin: 0 auto;">
    <div class="card-header">
        <h2 class="card-title">&#10133; Add New Book to Library</h2>
        <a href="books.php" class="btn btn-outline btn-sm">&larr; Back to Books</a>
    </div>

    <form method="POST" action="add_book.php" id="addBookForm">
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
                    <input type="text" id="isbn" name="isbn" class="form-control" placeholder="e.g. 978-0078022159" required value="<?php echo htmlspecialchars($isbn); ?>">
                    <div class="form-hint">Unique international standard book number.</div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="year">Publication Year <span class="required">*</span></label>
                    <input type="number" id="year" name="year" class="form-control" min="1500" max="<?php echo date('Y')+1; ?>" required value="<?php echo htmlspecialchars($year); ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="title">Book Title <span class="required">*</span></label>
                <input type="text" id="title" name="title" class="form-control" placeholder="e.g. Database System Concepts" required value="<?php echo htmlspecialchars($title); ?>">
            </div>

            <div class="form-grid-3">
                <div class="form-group">
                    <label class="form-label" for="author_id">Author <span class="required">*</span></label>
                    <select id="author_id" name="author_id" class="form-select" required>
                        <option value="">Select Author...</option>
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
                        <option value="">Select Genre...</option>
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
                        <option value="">Select Publisher...</option>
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

            <div class="form-group">
                <label class="form-label" for="copies">Initial Physical Copies to Generate</label>
                <input type="number" id="copies" name="copies" class="form-control" style="max-width: 160px;" min="1" max="20" value="<?php echo htmlspecialchars($copies); ?>">
                <div class="form-hint">Physical inventory copies recorded into <code>book_copy</code> table.</div>
            </div>
        </div>

        <div class="card-footer" style="justify-content: space-between;">
            <div>
                <button type="reset" class="btn btn-secondary">Clear</button>
                <a href="books.php" class="btn btn-outline" style="margin-left: 8px;">Cancel</a>
            </div>
            <button type="submit" class="btn btn-primary">&#128190; Save Book</button>
        </div>
    </form>
</div>

<?php renderFooter(); ?>
