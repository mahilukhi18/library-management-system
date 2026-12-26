<?php
require_once __DIR__ . '/db.php';
require_admin();
$connection = db();
$error = '';
$today = date('Y-m-d');
$dueDefault = date('Y-m-d', strtotime('+14 days'));
$bookId = '';
$studentId = '';
$dueDate = $dueDefault;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $bookId = post_string('book_id');
    $studentId = post_string('student_id');
    $dueDate = post_string('due_date');
    $validBookId = filter_var($bookId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $validStudentId = filter_var($studentId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $date = DateTime::createFromFormat('!Y-m-d', $dueDate);
    if (!$validBookId || !$validStudentId || !$date || $date->format('Y-m-d') !== $dueDate || $dueDate < $today) {
        $error = 'Select a book, a student, and a valid due date that is today or later.';
    } else {
        try {
            $connection->begin_transaction();
            $bookQuery = $connection->prepare('SELECT title, available_copies FROM books WHERE id = ? FOR UPDATE');
            $bookQuery->bind_param('i', $validBookId);
            $bookQuery->execute();
            $book = $bookQuery->get_result()->fetch_assoc();
            $studentQuery = $connection->prepare('SELECT id FROM students WHERE id = ?');
            $studentQuery->bind_param('i', $validStudentId);
            $studentQuery->execute();
            $studentExists = $studentQuery->get_result()->num_rows === 1;
            if (!$book || !$studentExists) {
                $connection->rollback();
                $error = 'The selected book or student no longer exists.';
            } elseif ((int) $book['available_copies'] < 1) {
                $connection->rollback();
                $error = 'There are no available copies of that book to issue.';
            } else {
                $issueDate = $today;
                $insert = $connection->prepare("INSERT INTO issued_books (book_id, student_id, issue_date, due_date, status) VALUES (?, ?, ?, ?, 'issued')");
                $insert->bind_param('iiss', $validBookId, $validStudentId, $issueDate, $dueDate);
                $insert->execute();
                $decrement = $connection->prepare('UPDATE books SET available_copies = available_copies - 1 WHERE id = ? AND available_copies > 0');
                $decrement->bind_param('i', $validBookId);
                $decrement->execute();
                if ($decrement->affected_rows !== 1) {
                    throw new RuntimeException('The selected book became unavailable. Please retry the issue.');
                }
                $connection->commit();
                flash('success', '“' . $book['title'] . '” has been issued.');
                redirect('issue_book.php');
            }
        } catch (Throwable $exception) {
            try {
                $connection->rollback();
            } catch (mysqli_sql_exception $cleanupException) {
                error_log('Unable to roll back book issue: ' . $cleanupException->getMessage());
            }
            throw $exception;
        }
    }
}
$books = db_select($connection, 'SELECT id, title, author, available_copies FROM books WHERE available_copies > 0 ORDER BY title');
$students = db_select($connection, 'SELECT id, name, student_number FROM students ORDER BY name');
$loans = db_select($connection, "SELECT ib.id, ib.issue_date, ib.due_date, b.title, s.name AS student_name, s.student_number, CASE WHEN ib.due_date < CURDATE() THEN 'overdue' ELSE ib.status END AS display_status FROM issued_books ib JOIN books b ON b.id = ib.book_id JOIN students s ON s.id = ib.student_id WHERE ib.status = 'issued' ORDER BY ib.due_date, ib.id");
page_start('Issue and return books');
?>
<div class="page-heading"><div><span class="eyebrow">LENDING DESK</span><h1>Issue & return</h1><p>Keep every loan on track from checkout to return.</p></div></div><div class="dashboard-lower loans-layout"><section class="panel form-panel"><div class="panel-heading"><div><h2>Issue a book</h2><p>Choose an available copy and a registered student.</p></div><span class="form-panel-icon">⇄</span></div><?php if ($error !== ''): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?><?php if ($books->num_rows === 0 || $students->num_rows === 0): ?><div class="alert alert-error"><?= $books->num_rows === 0 ? 'No books are available. Add copies to your catalog before issuing.' : '' ?><?= $books->num_rows === 0 && $students->num_rows === 0 ? ' ' : '' ?><?= $students->num_rows === 0 ? 'Register a student before issuing a book.' : '' ?></div><?php endif; ?><form method="post" action="issue_book.php" class="form-stack"><?= csrf_field() ?><label>Book <span class="required">*</span><select name="book_id" required><option value="">Select an available book</option><?php while ($book = $books->fetch_assoc()): ?><option value="<?= (int) $book['id'] ?>" <?= (string) $book['id'] === (string) $bookId ? 'selected' : '' ?>><?= e($book['title']) ?> — <?= e($book['author']) ?> (<?= (int) $book['available_copies'] ?> available)</option><?php endwhile; ?></select></label><label>Student <span class="required">*</span><select name="student_id" required><option value="">Select a student</option><?php while ($student = $students->fetch_assoc()): ?><option value="<?= (int) $student['id'] ?>" <?= (string) $student['id'] === (string) $studentId ? 'selected' : '' ?>><?= e($student['name']) ?><?= $student['student_number'] ? ' · ' . e($student['student_number']) : '' ?></option><?php endwhile; ?></select></label><label>Due date <span class="required">*</span><input type="date" name="due_date" min="<?= e($today) ?>" value="<?= e($dueDate) ?>" required></label><button class="button button-primary button-full" type="submit" <?= $books->num_rows === 0 || $students->num_rows === 0 ? 'disabled' : '' ?>>Confirm issue <span>→</span></button></form></section><section class="panel recent-panel"><div class="panel-heading"><div><h2>Books currently out</h2><p><?= $loans->num_rows ?> active <?= $loans->num_rows === 1 ? 'loan' : 'loans' ?></p></div></div><?php if ($loans->num_rows === 0): ?><div class="empty-state"><span>✓</span><strong>All books are on the shelf</strong><p>New and active loans will appear here.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Book & reader</th><th>Due date</th><th>Status</th><th></th></tr></thead><tbody><?php while ($loan = $loans->fetch_assoc()): ?><tr><td><strong><?= e($loan['title']) ?></strong><span class="cell-sub"><?= e($loan['student_name']) ?><?= $loan['student_number'] ? ' · ' . e($loan['student_number']) : '' ?></span></td><td><?= e($loan['due_date']) ?></td><td><span class="badge badge-<?= e($loan['display_status']) ?>"><?= e(ucfirst($loan['display_status'])) ?></span></td><td><form method="post" action="return_book.php" data-confirm="Mark this book as returned?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $loan['id'] ?>"><button class="button button-outline button-small" type="submit">Return</button></form></td></tr><?php endwhile; ?></tbody></table></div><?php endif; ?></section></div><section class="panel loan-history"><div class="panel-heading"><div><h2>Loan history</h2><p>Recently issued and returned books.</p></div><a class="text-link" href="search.php">Search catalog →</a></div><?php $history = db_select($connection, 'SELECT ib.issue_date, ib.due_date, ib.returned_on, ib.status, b.title, s.name AS student_name FROM issued_books ib JOIN books b ON b.id = ib.book_id JOIN students s ON s.id = ib.student_id ORDER BY ib.created_at DESC, ib.id DESC LIMIT 12'); if ($history->num_rows === 0): ?><div class="empty-state compact-empty"><p>No loan history yet.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Book & reader</th><th>Issued</th><th>Due</th><th>Returned</th><th>Status</th></tr></thead><tbody><?php while ($entry = $history->fetch_assoc()): ?><tr><td><strong><?= e($entry['title']) ?></strong><span class="cell-sub"><?= e($entry['student_name']) ?></span></td><td><?= e($entry['issue_date']) ?></td><td><?= e($entry['due_date']) ?></td><td><?= e($entry['returned_on'] ?: '—') ?></td><td><span class="badge badge-<?= e($entry['status']) ?>"><?= e(ucfirst($entry['status'])) ?></span></td></tr><?php endwhile; ?></tbody></table></div><?php endif; ?></section>
<?php page_end(); ?>
