<?php
require_once 'db.php';
requireLogin();

$conn = getDB();
$search = trim($_GET['search'] ?? '');

// Handle Actions (Add, Update, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Add Genre
    if ($action === 'add' && canAdd()) {
        $name = trim($_POST['genre_name'] ?? '');
        if (empty($name)) {
            setFlash('error', 'Genre name is required.');
        } else {
            $stmt = $conn->prepare("INSERT INTO genre (GenreName) VALUES (?)");
            $stmt->bind_param("s", $name);
            if ($stmt->execute()) {
                setFlash('success', "Genre '$name' added successfully.");
            } else {
                setFlash('error', 'Failed to add genre (may already exist): ' . $conn->error);
            }
            $stmt->close();
        }
        header('Location: genres.php');
        exit;
    }

    // Update Genre
    if ($action === 'update' && canEdit()) {
        $id = (int)($_POST['genre_id'] ?? 0);
        $name = trim($_POST['genre_name'] ?? '');
        if (empty($name) || $id <= 0) {
            setFlash('error', 'Valid genre ID and name are required.');
        } else {
            $stmt = $conn->prepare("UPDATE genre SET GenreName = ? WHERE GenreID = ?");
            $stmt->bind_param("si", $name, $id);
            if ($stmt->execute()) {
                setFlash('success', "Genre #$id updated successfully.");
            } else {
                setFlash('error', 'Failed to update genre: ' . $conn->error);
            }
            $stmt->close();
        }
        header('Location: genres.php');
        exit;
    }

    // Delete Genre
    if ($action === 'delete' && canDelete()) {
        $id = (int)($_POST['genre_id'] ?? 0);
        if ($id <= 0) {
            setFlash('error', 'Invalid genre ID.');
        } else {
            $check = $conn->query("SELECT COUNT(*) AS cnt FROM book WHERE GenreID = $id");
            $bookCount = ($check && $r = $check->fetch_assoc()) ? (int)$r['cnt'] : 0;

            if ($bookCount > 0) {
                setFlash('error', "Cannot delete genre. There are $bookCount book(s) assigned to this genre.");
            } else {
                $stmt = $conn->prepare("DELETE FROM genre WHERE GenreID = ?");
                $stmt->bind_param("i", $id);
                if ($stmt->execute()) {
                    setFlash('success', 'Genre deleted successfully.');
                } else {
                    setFlash('error', 'Failed to delete genre: ' . $conn->error);
                }
                $stmt->close();
            }
        }
        header('Location: genres.php');
        exit;
    }
}

// Fetch genres
$sql = "
    SELECT g.GenreID, g.GenreName, COUNT(b.BookID) AS BookCount
    FROM genre g
    LEFT JOIN book b ON g.GenreID = b.GenreID
    WHERE 1=1
";
if (!empty($search)) {
    $sql .= " AND g.GenreName LIKE '%" . $conn->real_escape_string($search) . "%'";
}
$sql .= " GROUP BY g.GenreID ORDER BY g.GenreName ASC";
$genresRes = $conn->query($sql);

renderHeader('Genre Management', 'genres');
?>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 24px;">
    
    <!-- Add Genre Card -->
    <?php if (canAdd()): ?>
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">&#127991;&#65039; Add New Genre</h2>
            </div>
            <form method="POST" action="genres.php">
                <input type="hidden" name="action" value="add">
                <div class="card-body">
                    <div class="form-group">
                        <label class="form-label" for="genre_name">Genre Name <span class="required">*</span></label>
                        <input type="text" id="genre_name" name="genre_name" class="form-control" placeholder="e.g. Artificial Intelligence" required>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary" style="width: 100%;">&#10004; Save Genre</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- Genres List Table -->
    <div class="card" style="<?php echo !canAdd() ? 'grid-column: span 2;' : ''; ?>">
        <div class="card-header">
            <h2 class="card-title">&#128218; Registered Genres (<?php echo $genresRes ? $genresRes->num_rows : 0; ?>)</h2>
        </div>

        <form method="GET" action="genres.php" class="filter-bar" style="margin: 16px 20px 0;">
            <div class="search-wrap">
                <input type="text" name="search" class="form-control search-input" placeholder="Search genre name..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <button type="submit" class="btn btn-secondary">Search</button>
            <?php if (!empty($search)): ?>
                <a href="genres.php" class="btn btn-outline">Clear</a>
            <?php endif; ?>
        </form>

        <div class="table-responsive" style="padding: 16px 20px;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 70px;">ID</th>
                        <th>Genre Name</th>
                        <th>Books in Catalog</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($genresRes && $genresRes->num_rows > 0): ?>
                        <?php while ($genre = $genresRes->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?php echo $genre['GenreID']; ?></strong></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($genre['GenreName']); ?></strong>
                                </td>
                                <td>
                                    <span class="badge badge-primary"><?php echo $genre['BookCount']; ?> Books</span>
                                </td>
                                <td style="text-align: right;">
                                    <div class="action-group" style="justify-content: flex-end;">
                                        <?php if (canEdit()): ?>
                                            <button type="button" class="btn btn-secondary btn-sm" onclick="editGenre(<?php echo $genre['GenreID']; ?>, '<?php echo addslashes($genre['GenreName']); ?>')">
                                                &#9998; Edit
                                            </button>
                                        <?php endif; ?>
                                        <?php if (canDelete()): ?>
                                            <form method="POST" action="genres.php" id="delGenreForm_<?php echo $genre['GenreID']; ?>" style="display:inline;">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="genre_id" value="<?php echo $genre['GenreID']; ?>">
                                                <button type="button" class="btn btn-danger btn-sm" onclick="showDeleteConfirm('Are you sure you want to delete this genre?', 'Genre &quot;<?php echo htmlspecialchars(addslashes($genre['GenreName'])); ?>&quot; will be deleted from the system.', document.getElementById('delGenreForm_<?php echo $genre['GenreID']; ?>'));">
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
                            <td colspan="4" style="text-align: center; color: #64748b; padding: 24px;">No genres found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Edit Genre Modal Script -->
<script>
function editGenre(id, name) {
    const newName = prompt("Update Genre Name for ID #" + id + ":", name);
    if (newName !== null && newName.trim() !== "") {
        const form = document.createElement("form");
        form.method = "POST";
        form.action = "genres.php";

        const actInput = document.createElement("input");
        actInput.type = "hidden";
        actInput.name = "action";
        actInput.value = "update";
        form.appendChild(actInput);

        const idInput = document.createElement("input");
        idInput.type = "hidden";
        idInput.name = "genre_id";
        idInput.value = id;
        form.appendChild(idInput);

        const nameInput = document.createElement("input");
        nameInput.type = "hidden";
        nameInput.name = "genre_name";
        nameInput.value = newName.trim();
        form.appendChild(nameInput);

        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php renderFooter(); ?>
