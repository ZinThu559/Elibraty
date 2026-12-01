<?php
require_once 'db.php';
requireLogin();

$conn = getDB();
$tab = $_GET['tab'] ?? 'overdue';

// 1. Overdue Loans Query
$overdueQuery = "
    SELECT 
        l.LoanID, l.BorrowDate, l.DueDate,
        bc.CopyID, b.Title, b.ISBN,
        m.MemberID, m.MemberName,
        DATEDIFF(CURDATE(), l.DueDate) AS DaysOverdue
    FROM loan l
    JOIN book_copy bc ON l.CopyID = bc.CopyID
    JOIN book b ON bc.BookID = b.BookID
    JOIN member m ON l.MemberID = m.MemberID
    WHERE l.ReturnDate IS NULL AND l.DueDate < CURDATE()
    ORDER BY DaysOverdue DESC
";
$overdueList = $conn->query($overdueQuery);

// 2. Current Active Loans Query
$currentQuery = "
    SELECT 
        l.LoanID, l.BorrowDate, l.DueDate,
        bc.CopyID, b.Title, b.ISBN,
        m.MemberID, m.MemberName,
        DATEDIFF(l.DueDate, CURDATE()) AS DaysRemaining
    FROM loan l
    JOIN book_copy bc ON l.CopyID = bc.CopyID
    JOIN book b ON bc.BookID = b.BookID
    JOIN member m ON l.MemberID = m.MemberID
    WHERE l.ReturnDate IS NULL
    ORDER BY l.DueDate ASC
";
$currentList = $conn->query($currentQuery);

// 3. Available Book Copies Query
$availQuery = "
    SELECT 
        bc.CopyID, b.BookID, b.Title, b.ISBN, b.PublicationYear,
        a.AuthorName, g.GenreName, p.PublisherName
    FROM book_copy bc
    JOIN book b ON bc.BookID = b.BookID
    JOIN author a ON b.AuthorID = a.AuthorID
    JOIN genre g ON b.GenreID = g.GenreID
    JOIN publisher p ON b.PublisherID = p.PublisherID
    WHERE bc.CopyStatus = 'Available'
    ORDER BY b.Title ASC, bc.CopyID ASC
";
$availList = $conn->query($availQuery);

// 4. Complete Borrowing History Query
$historyQuery = "
    SELECT 
        l.LoanID, l.BorrowDate, l.DueDate, l.ReturnDate,
        bc.CopyID, b.Title, b.ISBN,
        m.MemberName
    FROM loan l
    JOIN book_copy bc ON l.CopyID = bc.CopyID
    JOIN book b ON bc.BookID = b.BookID
    JOIN member m ON l.MemberID = m.MemberID
    ORDER BY l.BorrowDate DESC
    LIMIT 50
";
$historyList = $conn->query($historyQuery);

// Summary counts
$totalOverdue = $overdueList ? $overdueList->num_rows : 0;
$totalCurrent = $currentList ? $currentList->num_rows : 0;
$totalAvail = $availList ? $availList->num_rows : 0;

$extraActions = '<button onclick="window.print()" class="btn btn-secondary btn-sm">&#128438;&#65039; Print Report</button>';
renderHeader('System Reports & Analytics', 'reports', $extraActions);
?>

<!-- Report Navigation Tabs -->
<div class="nav-tabs">
    <a href="reports.php?tab=overdue" class="tab-btn <?php echo ($tab === 'overdue') ? 'active' : ''; ?>">
        &#9888;&#65039; Overdue Loans (<?php echo $totalOverdue; ?>)
    </a>
    <a href="reports.php?tab=current" class="tab-btn <?php echo ($tab === 'current') ? 'active' : ''; ?>">
        &#128214; Current Active Loans (<?php echo $totalCurrent; ?>)
    </a>
    <a href="reports.php?tab=available" class="tab-btn <?php echo ($tab === 'available') ? 'active' : ''; ?>">
        &#9989; Available Copies (<?php echo $totalAvail; ?>)
    </a>
    <a href="reports.php?tab=history" class="tab-btn <?php echo ($tab === 'history') ? 'active' : ''; ?>">
        &#128220; Borrowing History Log
    </a>
</div>

<?php if ($tab === 'overdue'): ?>
    <!-- Overdue Loans Report -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title" style="color: #b91c1c;">&#9888;&#65039; Overdue Loans Report</h2>
            <span class="badge badge-overdue"><?php echo $totalOverdue; ?> Overdue Items</span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Loan #</th>
                        <th>Book Title & Copy</th>
                        <th>Borrower</th>
                        <th>Borrow Date</th>
                        <th>Due Date</th>
                        <th>Days Overdue</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($overdueList && $overdueList->num_rows > 0): ?>
                        <?php while ($o = $overdueList->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo $o['LoanID']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($o['Title']); ?></strong>
                                    <div style="font-size: 11px; color:#64748b;">Copy #<?php echo $o['CopyID']; ?> &bull; ISBN: <?php echo htmlspecialchars($o['ISBN']); ?></div>
                                </td>
                                <td><strong><?php echo htmlspecialchars($o['MemberName']); ?></strong></td>
                                <td><?php echo htmlspecialchars($o['BorrowDate']); ?></td>
                                <td style="color:#b91c1c; font-weight:700;"><?php echo htmlspecialchars($o['DueDate']); ?></td>
                                <td>
                                    <span class="badge badge-overdue"><?php echo $o['DaysOverdue']; ?> Days Late</span>
                                </td>
                                <td>
                                    <form method="POST" action="loans.php" style="display:inline;">
                                        <input type="hidden" name="action" value="return">
                                        <input type="hidden" name="loan_id" value="<?php echo $o['LoanID']; ?>">
                                        <button type="submit" class="btn btn-success btn-sm">Process Return</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #15803d; padding: 28px;">
                                &#10004; Excellent! There are currently no overdue loans in the system.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($tab === 'current'): ?>
    <!-- Current Loans Report -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">&#128214; Current Active Loans Report</h2>
            <span class="badge badge-borrowed"><?php echo $totalCurrent; ?> Active Loans</span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Loan #</th>
                        <th>Book Title & Copy</th>
                        <th>Borrower</th>
                        <th>Borrow Date</th>
                        <th>Due Date</th>
                        <th>Remaining Time</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($currentList && $currentList->num_rows > 0): ?>
                        <?php while ($c = $currentList->fetch_assoc()): ?>
                            <?php $isLate = ($c['DaysRemaining'] < 0); ?>
                            <tr>
                                <td>#<?php echo $c['LoanID']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($c['Title']); ?></strong>
                                    <div style="font-size: 11px; color:#64748b;">Copy #<?php echo $c['CopyID']; ?> &bull; ISBN: <?php echo htmlspecialchars($c['ISBN']); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($c['MemberName']); ?></td>
                                <td><?php echo htmlspecialchars($c['BorrowDate']); ?></td>
                                <td><?php echo htmlspecialchars($c['DueDate']); ?></td>
                                <td>
                                    <?php if ($isLate): ?>
                                        <span style="color:#b91c1c; font-weight:700;"><?php echo abs($c['DaysRemaining']); ?> days overdue</span>
                                    <?php else: ?>
                                        <span style="color:#15803d;"><?php echo $c['DaysRemaining']; ?> days remaining</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($isLate): ?>
                                        <span class="badge badge-overdue">&#9888; Overdue</span>
                                    <?php else: ?>
                                        <span class="badge badge-borrowed">&#128214; On Loan</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #64748b; padding: 28px;">No active loans found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($tab === 'available'): ?>
    <!-- Available Book Copies Report -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">&#9989; Available Physical Book Copies</h2>
            <span class="badge badge-available"><?php echo $totalAvail; ?> Ready on Shelves</span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Copy ID</th>
                        <th>Title & Author</th>
                        <th>ISBN</th>
                        <th>Genre</th>
                        <th>Publisher</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($availList && $availList->num_rows > 0): ?>
                        <?php while ($av = $availList->fetch_assoc()): ?>
                            <tr>
                                <td><strong>Copy #<?php echo $av['CopyID']; ?></strong></td>
                                <td>
                                    <a href="book_view.php?id=<?php echo $av['BookID']; ?>" style="font-weight:700;">
                                        <?php echo htmlspecialchars($av['Title']); ?>
                                    </a>
                                    <div style="font-size: 11px; color:#64748b;">By <?php echo htmlspecialchars($av['AuthorName']); ?> (<?php echo $av['PublicationYear']; ?>)</div>
                                </td>
                                <td><code><?php echo htmlspecialchars($av['ISBN']); ?></code></td>
                                <td><span class="badge badge-primary"><?php echo htmlspecialchars($av['GenreName']); ?></span></td>
                                <td><?php echo htmlspecialchars($av['PublisherName']); ?></td>
                                <td><span class="badge badge-available">&#9989; Available</span></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #64748b; padding: 28px;">No available book copies found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php else: ?>
    <!-- Complete Borrowing History Report -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">&#128220; Complete Borrowing & Circulation History Log</h2>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Loan #</th>
                        <th>Book Title</th>
                        <th>Copy #</th>
                        <th>Member</th>
                        <th>Borrow Date</th>
                        <th>Due Date</th>
                        <th>Return Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($historyList && $historyList->num_rows > 0): ?>
                        <?php while ($hl = $historyList->fetch_assoc()): ?>
                            <?php $isRet = !empty($hl['ReturnDate']); ?>
                            <tr>
                                <td>#<?php echo $hl['LoanID']; ?></td>
                                <td><strong><?php echo htmlspecialchars($hl['Title']); ?></strong></td>
                                <td>Copy #<?php echo $hl['CopyID']; ?></td>
                                <td><?php echo htmlspecialchars($hl['MemberName']); ?></td>
                                <td><?php echo htmlspecialchars($hl['BorrowDate']); ?></td>
                                <td><?php echo htmlspecialchars($hl['DueDate']); ?></td>
                                <td><?php echo $isRet ? htmlspecialchars($hl['ReturnDate']) : '<em>In Circulation</em>'; ?></td>
                                <td>
                                    <?php if ($isRet): ?>
                                        <span class="badge badge-returned">&#10004; Returned</span>
                                    <?php else: ?>
                                        <span class="badge badge-borrowed">&#128214; Active</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; color: #64748b; padding: 28px;">No history records found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php renderFooter(); ?>
