<?php
require_once __DIR__ . '/db.php';
require_admin();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
}
if (!$id) {
    flash('error', 'Choose a valid book to edit.');
    redirect('books.php');
}
$connection = db();
$load = $connection->prepare('SELECT id, title, author, isbn, category, total_copies, available_copies, published_year FROM books WHERE id = ?');
$load->bind_param('i', $id);
$load->execute();
$book = $load->get_result()->fetch_assoc();
if (!$book) {
    flash('error', 'That book could not be found.');
    redirect('books.php');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = post_string('title');
    $author = post_string('author');
    $isbn = post_string('isbn');
    $category = post_string('category');
    $total = filter_var(post_string('total_copies'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $yearInput = post_string('published_year');
    $year = $yearInput === '' ? null : filter_var($yearInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1000, 'max_range' => (int) date('Y') + 1]]);
    $borrowed = (int) $book['total_copies'] - (int) $book['available_copies'];
    if ($title === '' || strlen($title) > 200 || $author === '' || strlen($author) > 150 || strlen($isbn) > 30 || strlen($category) > 100 || !$total || $total < $borrowed || ($yearInput !== '' && !$year)) {
        $error = 'Enter valid book details. Total copies cannot be less than the number currently on loan (' . $borrowed . ').';
    } else {
        $available = $total - $borrowed;
        $yearValue = $year ?: null;
        $update = $connection->prepare('UPDATE books SET title = ?, author = ?, isbn = NULLIF(?, \'\'), category = NULLIF(?, \'\'), total_copies = ?, available_copies = ?, published_year = ? WHERE id = ?');
        $update->bind_param('ssssiiii', $title, $author, $isbn, $category, $total, $available, $yearValue, $id);
        try {
            $update->execute();
            flash('success', 'Book details have been updated.');
            redirect('books.php');
        } catch (mysqli_sql_exception $exception) {
            if ((int) $exception->getCode() === 1062) {
                $error = 'That ISBN is already in the catalog.';
            } else {
                throw $exception;
            }
        }
    }
    $book = array_merge($book, ['title' => $title, 'author' => $author, 'isbn' => $isbn, 'category' => $category, 'total_copies' => $total ?: post_string('total_copies'), 'published_year' => $yearInput]);
}
page_start('Edit book');
?>
<div class="page-heading"><div><span class="eyebrow">THE COLLECTION</span><h1>Edit book</h1><p>Update this title’s catalog details.</p></div><a class="button button-outline" href="books.php">← Back to catalog</a></div><section class="panel form-panel"><div class="panel-heading"><div><h2>Book details</h2><p><?= (int) $book['available_copies'] ?> copies currently available.</p></div></div><?php if ($error !== ''): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?><form method="post" action="edit_book.php?id=<?= (int) $id ?>" class="form-grid"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $id ?>"><label class="form-wide">Book title <span class="required">*</span><input type="text" name="title" maxlength="200" required value="<?= e($book['title']) ?>"></label><label>Author <span class="required">*</span><input type="text" name="author" maxlength="150" required value="<?= e($book['author']) ?>"></label><label>ISBN <span class="label-hint">Optional; must be unique</span><input type="text" name="isbn" maxlength="30" value="<?= e($book['isbn']) ?>"></label><label>Category<input type="text" name="category" maxlength="100" value="<?= e($book['category']) ?>"></label><label>Publication year<input type="number" name="published_year" min="1000" max="<?= (int) date('Y') + 1 ?>" value="<?= e($book['published_year']) ?>"></label><label>Total copies <span class="required">*</span><input type="number" name="total_copies" min="<?= (int) $book['total_copies'] - (int) $book['available_copies'] ?>" required value="<?= e($book['total_copies']) ?>"><span class="field-help">At least <?= (int) $book['total_copies'] - (int) $book['available_copies'] ?> (currently on loan)</span></label><div class="form-wide form-actions"><button class="button button-primary" type="submit">Save changes <span>→</span></button><a class="text-link" href="books.php">Cancel</a></div></form></section>
<?php page_end(); ?>
