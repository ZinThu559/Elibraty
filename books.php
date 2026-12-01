<?php
require_once 'db.php';
requireLogin();

$conn = getDB();

$search = trim($_GET['search'] ?? '');
$genreFilter = (int)($_GET['genre'] ?? 0);
$authorFilter = (int)($_GET['author'] ?? 0);

$sql = "
    SELECT 
        b.BookID, 
        b.ISBN, 
        b.Title, 
        b.PublicationYear,
        a.AuthorName,
        g.GenreName,
        p.PublisherName,
        COUNT(bc.CopyID) AS TotalCopies,
        SUM(CASE WHEN bc.CopyStatus = 'Available' THEN 1 ELSE 0 END) AS AvailableCopies
    FROM book b
    JOIN author a ON b.AuthorID = a.AuthorID
    JOIN genre g ON b.GenreID = g.GenreID
    JOIN publisher p ON b.PublisherID = p.PublisherID
    LEFT JOIN book_copy bc ON b.BookID = bc.BookID
    WHERE 1=1
";

$params = [];
$types = '';

if (!empty($search)) {
    $sql .= " AND (b.Title LIKE ? OR b.ISBN LIKE ? OR a.AuthorName LIKE ? OR g.GenreName LIKE ? OR p.PublisherName LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sssss';
}

if ($genreFilter > 0) {
    $sql .= " AND b.GenreID = ?";
    $params[] = $genreFilter;
    $types .= 'i';
}

if ($authorFilter > 0) {
    $sql .= " AND b.AuthorID = ?";
    $params[] = $authorFilter;
    $types .= 'i';
}

$sql .= " GROUP BY b.BookID ORDER BY b.Title ASC";

$stmt = $conn->prepare($sql);
if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$booksResult = $stmt->get_result();

$genresList = $conn->query("SELECT GenreID, GenreName FROM genre ORDER BY GenreName ASC");
$authorsList = $conn->query("SELECT AuthorID, AuthorName FROM author ORDER BY AuthorName ASC");

$extraActions = '';
if (canAdd()) {
    $extraActions = '<a href="add_book.php" class="btn btn-primary btn-sm">&#10133; Add New Book</a>';
}

renderHeader('Book Catalog & Inventory', 'books', $extraActions);
?>

<!-- Search and Filter Bar -->
<form method="GET" action="books.php" class="filter-bar">
    <div class="search-wrap">
        <input type="text" name="search" class="form-control search-input" placeholder="Search by title, ISBN, author, publisher..." value="<?php echo htmlspecialchars($search); ?>">
    </div>
    
    <div class="filter-group">
        <select name="genre" class="form-select" style="min-width: 160px;" onchange="this.form.submit()">
            <option value="0">All Genres</option>
            <?php if ($genresList): ?>
                <?php while ($g = $genresList->fetch_assoc()): ?>
                    <option value="<?php echo $g['GenreID']; ?>" <?php echo ($genreFilter === (int)$g['GenreID']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($g['GenreName']); ?>
                    </option>
                <?php endwhile; ?>
            <?php endif; ?>
        </select>

        <select name="author" class="form-select" style="min-width: 170px;" onchange="this.form.submit()">
            <option value="0">All Authors</option>
            <?php if ($authorsList): ?>
                <?php while ($a = $authorsList->fetch_assoc()): ?>
                    <option value="<?php echo $a['AuthorID']; ?>" <?php echo ($authorFilter === (int)$a['AuthorID']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($a['AuthorName']); ?>
                    </option>
                <?php endwhile; ?>
            <?php endif; ?>
        </select>

        <button type="submit" class="btn btn-secondary">Filter</button>
        <?php if (!empty($search) || $genreFilter > 0 || $authorFilter > 0): ?>
            <a href="books.php" class="btn btn-outline">Reset</a>
        <?php endif; ?>
    </div>
</form>

<!-- Books List Table -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">&#128214; Registered Books (<?php echo $booksResult ? $booksResult->num_rows : 0; ?> found)</h2>
        <?php if (canAdd()): ?>
            <a href="add_book.php" class="btn btn-primary btn-sm">&#10133; Add Book</a>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th>Book Details</th>
                    <th>Genre</th>
                    <th>Publisher & Year</th>
                    <th>Stock / Copies</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($booksResult && $booksResult->num_rows > 0): ?>
                    <?php while ($book = $booksResult->fetch_assoc()): ?>
                        <?php 
                            $avail = (int)$book['AvailableCopies'];
                            $total = (int)$book['TotalCopies'];
                        ?>
                        <tr>
                            <td><strong>#<?php echo $book['BookID']; ?></strong></td>
                            <td>
                                <a href="book_view.php?id=<?php echo $book['BookID']; ?>" style="font-weight: 700; font-size: 14.5px;">
                                    <?php echo htmlspecialchars($book['Title']); ?>
                                </a>
                                <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                                    By <strong><?php echo htmlspecialchars($book['AuthorName']); ?></strong> &bull; ISBN: <code><?php echo htmlspecialchars($book['ISBN']); ?></code>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-primary"><?php echo htmlspecialchars($book['GenreName']); ?></span>
                            </td>
                            <td>
                                <div><?php echo htmlspecialchars($book['PublisherName']); ?></div>
                                <div style="font-size: 11.5px; color: #64748b;">Year: <?php echo htmlspecialchars($book['PublicationYear']); ?></div>
                            </td>
                            <td>
                                <span class="badge <?php echo ($avail > 0) ? 'badge-available' : 'badge-overdue'; ?>">
                                    <?php echo $avail; ?> / <?php echo $total; ?> Available
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <div class="action-group" style="justify-content: flex-end;">
                                    <a href="book_view.php?id=<?php echo $book['BookID']; ?>" class="btn btn-secondary btn-sm" title="View Details">
                                        &#128065; View
                                    </a>
                                    <?php if (canEdit()): ?>
                                        <a href="edit_book.php?id=<?php echo $book['BookID']; ?>" class="btn btn-accent btn-sm" title="Edit Book">
                                            &#9998; Edit
                                        </a>
                                    <?php endif; ?>
                                    <?php if (canDelete()): ?>
                                        <a href="delete_book.php?id=<?php echo $book['BookID']; ?>" class="btn btn-danger btn-sm" title="Delete Book">
                                            &#128465; Delete
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: #64748b; padding: 32px;">
                            No books match the selected criteria.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php 
$stmt->close();
renderFooter(); 
?>
