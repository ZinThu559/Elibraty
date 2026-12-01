<?php
require_once 'db.php';
requireLogin();

$conn = getDB();

// 1. Total Books
$totalBooks = 0;
$res = $conn->query("SELECT COUNT(*) AS cnt FROM book");
if ($res && $r = $res->fetch_assoc()) $totalBooks = (int)$r['cnt'];

// 2. Total Book Copies
$totalCopies = 0;
$res = $conn->query("SELECT COUNT(*) AS cnt FROM book_copy");
if ($res && $r = $res->fetch_assoc()) $totalCopies = (int)$r['cnt'];

// 3. Total Members
$totalMembers = 0;
$res = $conn->query("SELECT COUNT(*) AS cnt FROM member");
if ($res && $r = $res->fetch_assoc()) $totalMembers = (int)$r['cnt'];

// 4. Active Loans
$activeLoans = 0;
$res = $conn->query("SELECT COUNT(*) AS cnt FROM loan WHERE ReturnDate IS NULL");
if ($res && $r = $res->fetch_assoc()) $activeLoans = (int)$r['cnt'];

// 5. Available Copies
$availableCopies = 0;
$res = $conn->query("SELECT COUNT(*) AS cnt FROM book_copy WHERE CopyStatus = 'Available'");
if ($res && $r = $res->fetch_assoc()) $availableCopies = (int)$r['cnt'];

// 6. Overdue Loans
$overdueLoans = 0;
$res = $conn->query("SELECT COUNT(*) AS cnt FROM loan WHERE ReturnDate IS NULL AND DueDate < CURDATE()");
if ($res && $r = $res->fetch_assoc()) $overdueLoans = (int)$r['cnt'];

// Recent Loans
$recentLoansQuery = "
    SELECT 
        l.LoanID, 
        l.BorrowDate, 
        l.DueDate, 
        l.ReturnDate,
        bc.CopyID,
        b.Title AS BookTitle,
        b.ISBN,
        m.MemberName,
        DATEDIFF(CURDATE(), l.DueDate) AS DaysOverdue
    FROM loan l
    JOIN book_copy bc ON l.CopyID = bc.CopyID
    JOIN book b ON bc.BookID = b.BookID
    JOIN member m ON l.MemberID = m.MemberID
    ORDER BY (l.ReturnDate IS NULL) DESC, l.BorrowDate DESC
    LIMIT 5
";
$recentLoans = $conn->query($recentLoansQuery);

// Popular Books (Most Borrowed)
$popularBooksQuery = "
    SELECT 
        b.BookID, 
        b.Title, 
        b.ISBN, 
        a.AuthorName, 
        COUNT(l.LoanID) AS LoanCount
    FROM book b
    JOIN author a ON b.AuthorID = a.AuthorID
    LEFT JOIN book_copy bc ON b.BookID = bc.BookID
    LEFT JOIN loan l ON bc.CopyID = l.CopyID
    GROUP BY b.BookID
    ORDER BY LoanCount DESC, b.Title ASC
    LIMIT 5
";
$popularBooks = $conn->query($popularBooksQuery);

// Books by Genre
$booksByGenreQuery = "
    SELECT 
        g.GenreName, 
        COUNT(b.BookID) AS BookCount,
        (COUNT(b.BookID) * 100.0 / NULLIF((SELECT COUNT(*) FROM book), 0)) AS Percentage
    FROM genre g
    LEFT JOIN book b ON g.GenreID = b.GenreID
    GROUP BY g.GenreID
    ORDER BY BookCount DESC, g.GenreName ASC
";
$booksByGenre = $conn->query($booksByGenreQuery);

$extraActions = '<a href="loans.php" class="btn btn-primary btn-sm">&#128260; Issue New Loan</a>';
renderHeader('Library Management Dashboard', 'dashboard', $extraActions);
?>

<!-- Metric Statistics Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon-wrap icon-blue">&#128214;</div>
        <div class="stat-info">
            <div class="stat-label">Total Books</div>
            <div class="stat-value"><?php echo number_format($totalBooks); ?></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon-wrap icon-purple">&#128218;</div>
        <div class="stat-info">
            <div class="stat-label">Total Book Copies</div>
            <div class="stat-value"><?php echo number_format($totalCopies); ?></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon-wrap icon-emerald">&#128101;</div>
        <div class="stat-info">
            <div class="stat-label">Total Members</div>
            <div class="stat-value"><?php echo number_format($totalMembers); ?></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon-wrap icon-amber">&#128260;</div>
        <div class="stat-info">
            <div class="stat-label">Active Loans</div>
            <div class="stat-value"><?php echo number_format($activeLoans); ?></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon-wrap icon-cyan">&#9989;</div>
        <div class="stat-info">
            <div class="stat-label">Available Copies</div>
            <div class="stat-value"><?php echo number_format($availableCopies); ?></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon-wrap icon-rose">&#9888;&#65039;</div>
        <div class="stat-info">
            <div class="stat-label">Overdue Loans</div>
            <div class="stat-value" style="<?php echo ($overdueLoans > 0) ? 'color:#b91c1c;' : ''; ?>">
                <?php echo number_format($overdueLoans); ?>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions Banner -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <h2 class="card-title">&#9889; Quick Library Operations</h2>
    </div>
    <div class="card-body" style="display: flex; gap: 12px; flex-wrap: wrap;">
        <?php if (canAdd()): ?>
            <a href="add_book.php" class="btn btn-primary">&#10133; Add New Book</a>
        <?php endif; ?>
        <a href="loans.php" class="btn btn-accent">&#128260; Borrow / Return</a>
        <a href="members.php" class="btn btn-secondary">&#128101; Manage Members</a>
        <a href="books.php" class="btn btn-outline">&#128269; Search Books</a>
        <a href="reports.php" class="btn btn-secondary">&#128196; View Reports</a>
    </div>
</div>

<!-- 2-Column Dashboard Sections -->
<div style="display: grid; grid-template-columns: 1.4fr 1fr; gap: 24px; margin-bottom: 24px;">
    
    <!-- Recent Loans Table -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">&#128260; Recent Loan Activity</h2>
            <a href="loans.php" class="btn btn-outline btn-sm">View All &rarr;</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Book & Copy</th>
                        <th>Member</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recentLoans && $recentLoans->num_rows > 0): ?>
                        <?php while ($loan = $recentLoans->fetch_assoc()): ?>
                            <?php 
                                $isReturned = !empty($loan['ReturnDate']);
                                $isOverdue = !$isReturned && ($loan['DaysOverdue'] > 0);
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($loan['BookTitle']); ?></strong>
                                    <div style="font-size: 11px; color: #64748b;">Copy #<?php echo $loan['CopyID']; ?> &bull; ISBN: <?php echo htmlspecialchars($loan['ISBN']); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($loan['MemberName']); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($loan['DueDate']); ?>
                                    <?php if ($isOverdue): ?>
                                        <div style="font-size: 11px; color: #b91c1c; font-weight: 600;">(<?php echo $loan['DaysOverdue']; ?> days late)</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($isReturned): ?>
                                        <span class="badge badge-returned">&#10004; Returned</span>
                                    <?php elseif ($isOverdue): ?>
                                        <span class="badge badge-overdue">&#9888; Overdue</span>
                                    <?php else: ?>
                                        <span class="badge badge-borrowed">&#128214; On Loan</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!$isReturned && canBorrowReturn()): ?>
                                        <form method="POST" action="loans.php" style="display:inline;">
                                            <input type="hidden" name="action" value="return">
                                            <input type="hidden" name="loan_id" value="<?php echo $loan['LoanID']; ?>">
                                            <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Confirm return for Copy #<?php echo $loan['CopyID']; ?>?');">
                                                Return
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color:#94a3b8; font-size:12px;">Completed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: #64748b; padding: 24px;">No loan activity recorded.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Books by Genre Distribution -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">&#127991;&#65039; Books by Genre</h2>
            <a href="genres.php" class="btn btn-outline btn-sm">Manage Genres &rarr;</a>
        </div>
        <div class="card-body">
            <?php if ($booksByGenre && $booksByGenre->num_rows > 0): ?>
                <?php while ($g = $booksByGenre->fetch_assoc()): ?>
                    <?php $pct = round((float)$g['Percentage']); ?>
                    <div style="margin-bottom: 14px;">
                        <div style="display: flex; justify-content: space-between; font-size: 13px; font-weight: 600;">
                            <span><?php echo htmlspecialchars($g['GenreName']); ?></span>
                            <span style="color: #64748b;"><?php echo $g['BookCount']; ?> titles (<?php echo $pct; ?>%)</span>
                        </div>
                        <div class="progress-bar-container">
                            <div class="progress-bar-fill" style="width: <?php echo max(5, $pct); ?>%;"></div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align: center; color: #64748b; padding: 20px;">No genre data available.</div>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- Popular Books Ranking -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">&#128293; Most Popular & Borrowed Books</h2>
        <a href="books.php" class="btn btn-outline btn-sm">View All Books &rarr;</a>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 50px;">Rank</th>
                    <th>Book Title</th>
                    <th>Author</th>
                    <th>ISBN</th>
                    <th>Total Times Borrowed</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($popularBooks && $popularBooks->num_rows > 0): ?>
                    <?php $rank = 1; while ($pb = $popularBooks->fetch_assoc()): ?>
                        <tr>
                            <td><strong>#<?php echo $rank++; ?></strong></td>
                            <td>
                                <a href="book_view.php?id=<?php echo $pb['BookID']; ?>" style="font-weight: 700;">
                                    <?php echo htmlspecialchars($pb['Title']); ?>
                                </a>
                            </td>
                            <td><?php echo htmlspecialchars($pb['AuthorName']); ?></td>
                            <td><code><?php echo htmlspecialchars($pb['ISBN']); ?></code></td>
                            <td>
                                <span class="badge badge-primary"><?php echo $pb['LoanCount']; ?> Loans</span>
                            </td>
                            <td>
                                <a href="book_view.php?id=<?php echo $pb['BookID']; ?>" class="btn btn-outline btn-sm">&#128065; Details</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center; color:#64748b; padding:20px;">No loan ranking data available yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php renderFooter(); ?>
