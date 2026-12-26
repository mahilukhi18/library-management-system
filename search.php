<?php
require_once __DIR__ . '/db.php';
require_admin();
$query = get_string('q');
$books = null;
$students = null;
if ($query !== '') {
    $connection = db();
    $like = '%' . $query . '%';
    $bookSearch = $connection->prepare('SELECT id, title, author, isbn, available_copies, total_copies FROM books WHERE title LIKE ? OR author LIKE ? OR isbn LIKE ? ORDER BY title LIMIT 50');
    $bookSearch->bind_param('sss', $like, $like, $like);
    $bookSearch->execute();
    $books = $bookSearch->get_result();
    $studentSearch = $connection->prepare('SELECT id, name, email, student_number FROM students WHERE name LIKE ? OR email LIKE ? OR student_number LIKE ? ORDER BY name LIMIT 50');
    $studentSearch->bind_param('sss', $like, $like, $like);
    $studentSearch->execute();
    $students = $studentSearch->get_result();
}
page_start('Search catalog');
?>
<div class="page-heading"><div><span class="eyebrow">FIND WHAT YOU NEED</span><h1>Search catalog</h1><p>Look up books and students in one place.</p></div></div><section class="panel search-panel"><form class="catalog-search" method="get" action="search.php"><label class="sr-only" for="catalog-search">Search books and students</label><span aria-hidden="true">⌕</span><input id="catalog-search" type="search" name="q" value="<?= e($query) ?>" placeholder="Try a title, author, ISBN, or student name"><button class="button button-primary" type="submit">Search</button></form></section><?php if ($query !== ''): ?><section class="panel search-results"><div class="panel-heading"><div><h2>Books</h2><p><?= $books->num_rows ?> result<?= $books->num_rows === 1 ? '' : 's' ?> for “<?= e($query) ?>”</p></div><a class="text-link" href="books.php?q=<?= rawurlencode($query) ?>">Open catalog results →</a></div><?php if ($books->num_rows === 0): ?><div class="empty-state compact-empty"><p>No matching books.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Book</th><th>ISBN</th><th>Copies</th><th></th></tr></thead><tbody><?php while ($book = $books->fetch_assoc()): ?><tr><td><strong><?= e($book['title']) ?></strong><span class="cell-sub"><?= e($book['author']) ?></span></td><td><?= e($book['isbn'] ?: '—') ?></td><td><?= (int) $book['available_copies'] ?> / <?= (int) $book['total_copies'] ?> available</td><td><a class="action-link" href="edit_book.php?id=<?= (int) $book['id'] ?>">Edit</a></td></tr><?php endwhile; ?></tbody></table></div><?php endif; ?></section><section class="panel search-results"><div class="panel-heading"><div><h2>Students</h2><p><?= $students->num_rows ?> result<?= $students->num_rows === 1 ? '' : 's' ?> for “<?= e($query) ?>”</p></div><a class="text-link" href="students.php?q=<?= rawurlencode($query) ?>">Open student results →</a></div><?php if ($students->num_rows === 0): ?><div class="empty-state compact-empty"><p>No matching students.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Student</th><th>Student ID</th><th></th></tr></thead><tbody><?php while ($student = $students->fetch_assoc()): ?><tr><td><strong><?= e($student['name']) ?></strong><span class="cell-sub"><?= e($student['email']) ?></span></td><td><?= e($student['student_number'] ?: '—') ?></td><td><a class="action-link" href="edit_student.php?id=<?= (int) $student['id'] ?>">Edit</a></td></tr><?php endwhile; ?></tbody></table></div><?php endif; ?></section><?php endif; ?>
<?php page_end(); ?>
