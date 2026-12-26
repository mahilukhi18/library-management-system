<?php
require_once __DIR__ . '/db.php';
require_admin();
$query = get_string('q');
$connection = db();
if ($query !== '') {
    $like = '%' . $query . '%';
    $statement = $connection->prepare('SELECT id, title, author, isbn, category, total_copies, available_copies FROM books WHERE title LIKE ? OR author LIKE ? OR isbn LIKE ? ORDER BY title');
    $statement->bind_param('sss', $like, $like, $like);
    $statement->execute();
    $books = $statement->get_result();
} else {
    $books = db_select($connection, 'SELECT id, title, author, isbn, category, total_copies, available_copies FROM books ORDER BY title');
}
page_start('Book catalog');
?>
<div class="page-heading"><div><span class="eyebrow">THE COLLECTION</span><h1>Book catalog</h1><p>Keep every title and copy in its right place.</p></div><a class="button button-primary" href="add_book.php">＋ Add a book</a></div><section class="panel"><div class="panel-heading"><div><h2><?= $query !== '' ? 'Search results' : 'All books' ?></h2><p><?= $books->num_rows ?> <?= $books->num_rows === 1 ? 'title' : 'titles' ?><?= $query !== '' ? ' matching “' . e($query) . '”' : ' in your catalog' ?></p></div><form class="search-form" method="get" action="books.php"><label class="sr-only" for="book-search">Search books</label><input id="book-search" name="q" value="<?= e($query) ?>" placeholder="Title, author, ISBN"><button class="button button-outline button-small" type="submit">Search</button><?php if ($query !== ''): ?><a class="text-link" href="books.php">Clear</a><?php endif; ?></form></div><?php if ($books->num_rows === 0): ?><div class="empty-state"><span>▤</span><strong><?= $query !== '' ? 'No books found' : 'Your catalog is ready for its first book' ?></strong><p><?= $query !== '' ? 'Try a different title, author, or ISBN.' : 'Add your collection to start managing it here.' ?></p><?php if ($query === ''): ?><a class="button button-outline button-small" href="add_book.php">Add a book</a><?php endif; ?></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Book</th><th>ISBN</th><th>Category</th><th>Copies</th><th>Availability</th><th class="table-actions">Actions</th></tr></thead><tbody><?php while ($book = $books->fetch_assoc()): ?><tr><td><strong><?= e($book['title']) ?></strong><span class="cell-sub"><?= e($book['author']) ?></span></td><td><?= e($book['isbn'] ?: '—') ?></td><td><?= e($book['category'] ?: '—') ?></td><td><?= (int) $book['total_copies'] ?></td><td><span class="availability <?= (int) $book['available_copies'] > 0 ? 'is-available' : 'is-unavailable' ?>"><?= (int) $book['available_copies'] ?> available</span></td><td class="table-actions"><a class="action-link" href="edit_book.php?id=<?= (int) $book['id'] ?>">Edit</a><form method="post" action="delete_book.php" class="inline-form" data-confirm="Delete this book? Books with any loan history cannot be deleted."><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $book['id'] ?>"><button class="action-link action-danger" type="submit">Delete</button></form></td></tr><?php endwhile; ?></tbody></table></div><?php endif; ?></section>
<?php page_end(); ?>
