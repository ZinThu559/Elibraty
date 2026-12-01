<?php
require_once 'db.php';
requireLogin();

$conn = getDB();
$error = '';
$search = trim($_GET['search'] ?? '');

// Handle Actions (Add, Update, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Add Author
    if ($action === 'add' && canAdd()) {
        $name = trim($_POST['author_name'] ?? '');
        if (empty($name)) {
            setFlash('error', 'Author name is required.');
        } else {
            $stmt = $conn->prepare("INSERT INTO author (AuthorName) VALUES (?)");
            $stmt->bind_param("s", $name);
            if ($stmt->execute()) {
                setFlash('success', "Author '$name' added successfully.");
            } else {
                setFlash('error', 'Failed to add author: ' . $conn->error);
            }
            $stmt->close();
        }
        header('Location: authors.php');
        exit;
    }

    // Update Author
    if ($action === 'update' && canEdit()) {
        $id = (int)($_POST['author_id'] ?? 0);
        $name = trim($_POST['author_name'] ?? '');
        if (empty($name) || $id <= 0) {
            setFlash('error', 'Valid author ID and name are required.');
        } else {
            $stmt = $conn->prepare("UPDATE author SET AuthorName = ? WHERE AuthorID = ?");
            $stmt->bind_param("si", $name, $id);
            if ($stmt->execute()) {
                setFlash('success', "Author #$id updated successfully.");
            } else {
                setFlash('error', 'Failed to update author: ' . $conn->error);
            }
            $stmt->close();
        }
        header('Location: authors.php');
        exit;
    }

    // Delete Author
    if ($action === 'delete' && canDelete()) {
        $id = (int)($_POST['author_id'] ?? 0);
        if ($id <= 0) {
            setFlash('error', 'Invalid author ID.');
        } else {
            // Check if author has books
            $check = $conn->query("SELECT COUNT(*) AS cnt FROM book WHERE AuthorID = $id");
            $bookCount = ($check && $r = $check->fetch_assoc()) ? (int)$r['cnt'] : 0;

            if ($bookCount > 0) {
                setFlash('error', "Cannot delete author. There are $bookCount book(s) linked to this author in the catalog.");
            } else {
                $stmt = $conn->prepare("DELETE FROM author WHERE AuthorID = ?");
                $stmt->bind_param("i", $id);
                if ($stmt->execute()) {
                    setFlash('success', 'Author deleted successfully.');
                } else {
                    setFlash('error', 'Failed to delete author: ' . $conn->error);
                }
                $stmt->close();
            }
        }
        header('Location: authors.php');
        exit;
    }
}

// Fetch authors query
$sql = "
    SELECT a.AuthorID, a.AuthorName, COUNT(b.BookID) AS BookCount
    FROM author a
    LEFT JOIN book b ON a.AuthorID = b.AuthorID
    WHERE 1=1
";
if (!empty($search)) {
    $sql .= " AND a.AuthorName LIKE '%" . $conn->real_escape_string($search) . "%'";
}
$sql .= " GROUP BY a.AuthorID ORDER BY a.AuthorName ASC";
$authorsRes = $conn->query($sql);

renderHeader('Author Management', 'authors');
?>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 24px;">
    
    <!-- Add Author Card -->
    <?php if (canAdd()): ?>
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">&#9997;&#65039; Add New Author</h2>
            </div>
            <form method="POST" action="authors.php">
                <input type="hidden" name="action" value="add">
                <div class="card-body">
                    <div class="form-group">
                        <label class="form-label" for="author_name">Author Full Name <span class="required">*</span></label>
                        <input type="text" id="author_name" name="author_name" class="form-control" placeholder="e.g. Abraham Silberschatz" required>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary" style="width: 100%;">&#10004; Save Author</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- Authors List Table -->
    <div class="card" style="<?php echo !canAdd() ? 'grid-column: span 2;' : ''; ?>">
        <div class="card-header">
            <h2 class="card-title">&#128218; Registered Authors (<?php echo $authorsRes ? $authorsRes->num_rows : 0; ?>)</h2>
        </div>

        <form method="GET" action="authors.php" class="filter-bar" style="margin: 16px 20px 0;">
            <div class="search-wrap">
                <input type="text" name="search" class="form-control search-input" placeholder="Search author name..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <button type="submit" class="btn btn-secondary">Search</button>
            <?php if (!empty($search)): ?>
                <a href="authors.php" class="btn btn-outline">Clear</a>
            <?php endif; ?>
        </form>

        <div class="table-responsive" style="padding: 16px 20px;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 70px;">ID</th>
                        <th>Author Name</th>
                        <th>Books in Catalog</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($authorsRes && $authorsRes->num_rows > 0): ?>
                        <?php while ($author = $authorsRes->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?php echo $author['AuthorID']; ?></strong></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($author['AuthorName']); ?></strong>
                                </td>
                                <td>
                                    <span class="badge badge-primary"><?php echo $author['BookCount']; ?> Books</span>
                                </td>
                                <td style="text-align: right;">
                                    <div class="action-group" style="justify-content: flex-end;">
                                        <?php if (canEdit()): ?>
                                            <button type="button" class="btn btn-secondary btn-sm" onclick="editAuthor(<?php echo $author['AuthorID']; ?>, '<?php echo addslashes($author['AuthorName']); ?>')">
                                                &#9998; Edit
                                            </button>
                                        <?php endif; ?>
                                        <?php if (canDelete()): ?>
                                            <form method="POST" action="authors.php" id="delAuthorForm_<?php echo $author['AuthorID']; ?>" style="display:inline;">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="author_id" value="<?php echo $author['AuthorID']; ?>">
                                                <button type="button" class="btn btn-danger btn-sm" onclick="showDeleteConfirm('Are you sure you want to delete this author?', 'Author &quot;<?php echo htmlspecialchars(addslashes($author['AuthorName'])); ?>&quot; will be deleted from the system.', document.getElementById('delAuthorForm_<?php echo $author['AuthorID']; ?>'));">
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
                            <td colspan="4" style="text-align: center; color: #64748b; padding: 24px;">No authors found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Edit Author Inline Modal Script -->
<script>
function editAuthor(id, name) {
    const newName = prompt("Update Author Name for ID #" + id + ":", name);
    if (newName !== null && newName.trim() !== "") {
        const form = document.createElement("form");
        form.method = "POST";
        form.action = "authors.php";

        const actInput = document.createElement("input");
        actInput.type = "hidden";
        actInput.name = "action";
        actInput.value = "update";
        form.appendChild(actInput);

        const idInput = document.createElement("input");
        idInput.type = "hidden";
        idInput.name = "author_id";
        idInput.value = id;
        form.appendChild(idInput);

        const nameInput = document.createElement("input");
        nameInput.type = "hidden";
        nameInput.name = "author_name";
        nameInput.value = newName.trim();
        form.appendChild(nameInput);

        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php renderFooter(); ?>
