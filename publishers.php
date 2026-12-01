<?php
require_once 'db.php';
requireLogin();

$conn = getDB();
$search = trim($_GET['search'] ?? '');

// Handle Actions (Add, Update, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Add Publisher
    if ($action === 'add' && canAdd()) {
        $name = trim($_POST['publisher_name'] ?? '');
        if (empty($name)) {
            setFlash('error', 'Publisher name is required.');
        } else {
            $stmt = $conn->prepare("INSERT INTO publisher (PublisherName) VALUES (?)");
            $stmt->bind_param("s", $name);
            if ($stmt->execute()) {
                setFlash('success', "Publisher '$name' added successfully.");
            } else {
                setFlash('error', 'Failed to add publisher: ' . $conn->error);
            }
            $stmt->close();
        }
        header('Location: publishers.php');
        exit;
    }

    // Update Publisher
    if ($action === 'update' && canEdit()) {
        $id = (int)($_POST['publisher_id'] ?? 0);
        $name = trim($_POST['publisher_name'] ?? '');
        if (empty($name) || $id <= 0) {
            setFlash('error', 'Valid publisher ID and name are required.');
        } else {
            $stmt = $conn->prepare("UPDATE publisher SET PublisherName = ? WHERE PublisherID = ?");
            $stmt->bind_param("si", $name, $id);
            if ($stmt->execute()) {
                setFlash('success', "Publisher #$id updated successfully.");
            } else {
                setFlash('error', 'Failed to update publisher: ' . $conn->error);
            }
            $stmt->close();
        }
        header('Location: publishers.php');
        exit;
    }

    // Delete Publisher
    if ($action === 'delete' && canDelete()) {
        $id = (int)($_POST['publisher_id'] ?? 0);
        if ($id <= 0) {
            setFlash('error', 'Invalid publisher ID.');
        } else {
            $check = $conn->query("SELECT COUNT(*) AS cnt FROM book WHERE PublisherID = $id");
            $bookCount = ($check && $r = $check->fetch_assoc()) ? (int)$r['cnt'] : 0;

            if ($bookCount > 0) {
                setFlash('error', "Cannot delete publisher. There are $bookCount book(s) published by this publisher in catalog.");
            } else {
                $stmt = $conn->prepare("DELETE FROM publisher WHERE PublisherID = ?");
                $stmt->bind_param("i", $id);
                if ($stmt->execute()) {
                    setFlash('success', 'Publisher deleted successfully.');
                } else {
                    setFlash('error', 'Failed to delete publisher: ' . $conn->error);
                }
                $stmt->close();
            }
        }
        header('Location: publishers.php');
        exit;
    }
}

// Fetch publishers
$sql = "
    SELECT p.PublisherID, p.PublisherName, COUNT(b.BookID) AS BookCount
    FROM publisher p
    LEFT JOIN book b ON p.PublisherID = b.PublisherID
    WHERE 1=1
";
if (!empty($search)) {
    $sql .= " AND p.PublisherName LIKE '%" . $conn->real_escape_string($search) . "%'";
}
$sql .= " GROUP BY p.PublisherID ORDER BY p.PublisherName ASC";
$publishersRes = $conn->query($sql);

renderHeader('Publisher Management', 'publishers');
?>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 24px;">
    
    <!-- Add Publisher Card -->
    <?php if (canAdd()): ?>
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">&#127970; Add New Publisher</h2>
            </div>
            <form method="POST" action="publishers.php">
                <input type="hidden" name="action" value="add">
                <div class="card-body">
                    <div class="form-group">
                        <label class="form-label" for="publisher_name">Publisher Name <span class="required">*</span></label>
                        <input type="text" id="publisher_name" name="publisher_name" class="form-control" placeholder="e.g. MIT Press" required>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary" style="width: 100%;">&#10004; Save Publisher</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- Publishers List Table -->
    <div class="card" style="<?php echo !canAdd() ? 'grid-column: span 2;' : ''; ?>">
        <div class="card-header">
            <h2 class="card-title">&#128218; Registered Publishers (<?php echo $publishersRes ? $publishersRes->num_rows : 0; ?>)</h2>
        </div>

        <form method="GET" action="publishers.php" class="filter-bar" style="margin: 16px 20px 0;">
            <div class="search-wrap">
                <input type="text" name="search" class="form-control search-input" placeholder="Search publisher name..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <button type="submit" class="btn btn-secondary">Search</button>
            <?php if (!empty($search)): ?>
                <a href="publishers.php" class="btn btn-outline">Clear</a>
            <?php endif; ?>
        </form>

        <div class="table-responsive" style="padding: 16px 20px;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 70px;">ID</th>
                        <th>Publisher Name</th>
                        <th>Books Published</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($publishersRes && $publishersRes->num_rows > 0): ?>
                        <?php while ($pub = $publishersRes->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?php echo $pub['PublisherID']; ?></strong></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($pub['PublisherName']); ?></strong>
                                </td>
                                <td>
                                    <span class="badge badge-primary"><?php echo $pub['BookCount']; ?> Books</span>
                                </td>
                                <td style="text-align: right;">
                                    <div class="action-group" style="justify-content: flex-end;">
                                        <?php if (canEdit()): ?>
                                            <button type="button" class="btn btn-secondary btn-sm" onclick="editPublisher(<?php echo $pub['PublisherID']; ?>, '<?php echo addslashes($pub['PublisherName']); ?>')">
                                                &#9998; Edit
                                            </button>
                                        <?php endif; ?>
                                        <?php if (canDelete()): ?>
                                            <form method="POST" action="publishers.php" id="delPubForm_<?php echo $pub['PublisherID']; ?>" style="display:inline;">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="publisher_id" value="<?php echo $pub['PublisherID']; ?>">
                                                <button type="button" class="btn btn-danger btn-sm" onclick="showDeleteConfirm('Are you sure you want to delete this publisher?', 'Publisher &quot;<?php echo htmlspecialchars(addslashes($pub['PublisherName'])); ?>&quot; will be deleted from the system.', document.getElementById('delPubForm_<?php echo $pub['PublisherID']; ?>'));">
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
                            <td colspan="4" style="text-align: center; color: #64748b; padding: 24px;">No publishers found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Edit Publisher Script -->
<script>
function editPublisher(id, name) {
    const newName = prompt("Update Publisher Name for ID #" + id + ":", name);
    if (newName !== null && newName.trim() !== "") {
        const form = document.createElement("form");
        form.method = "POST";
        form.action = "publishers.php";

        const actInput = document.createElement("input");
        actInput.type = "hidden";
        actInput.name = "action";
        actInput.value = "update";
        form.appendChild(actInput);

        const idInput = document.createElement("input");
        idInput.type = "hidden";
        idInput.name = "publisher_id";
        idInput.value = id;
        form.appendChild(idInput);

        const nameInput = document.createElement("input");
        nameInput.type = "hidden";
        nameInput.name = "publisher_name";
        nameInput.value = newName.trim();
        form.appendChild(nameInput);

        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php renderFooter(); ?>
