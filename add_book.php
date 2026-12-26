<?php
require_once __DIR__ . '/db.php';
require_admin();
$error = '';
$values = ['title' => '', 'author' => '', 'isbn' => '', 'category' => '', 'total_copies' => '1', 'published_year' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($values as $key => $value) {
        $values[$key] = post_string($key);
    }
    $copies = filter_var($values['total_copies'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $year = $values['published_year'] === '' ? null : filter_var($values['published_year'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1000, 'max_range' => (int) date('Y') + 1]]);
    if ($values['title'] === '' || strlen($values['title']) > 200 || $values['author'] === '' || strlen($values['author']) > 150 || strlen($values['isbn']) > 30 || strlen($values['category']) > 100 || !$copies || ($values['published_year'] !== '' && !$year)) {
        $error = 'Enter a title and author, a positive copy count, and valid optional ISBN, category, and publication year values.';
    } else {
        $yearValue = $year ?: null;
        $statement = db()->prepare('INSERT INTO books (title, author, isbn, category, total_copies, available_copies, published_year) VALUES (?, ?, NULLIF(?, \'\'), NULLIF(?, \'\'), ?, ?, ?)');
        $statement->bind_param('ssssiii', $values['title'], $values['author'], $values['isbn'], $values['category'], $copies, $copies, $yearValue);
        try {
            $statement->execute();
            flash('success', '“' . $values['title'] . '” has been added to the catalog.');
            redirect('books.php');
        } catch (mysqli_sql_exception $exception) {
            if ((int) $exception->getCode() === 1062) {
                $error = 'That ISBN is already in the catalog.';
            } else {
                throw $exception;
            }
        }
    }
}
page_start('Add a book');
?>
<div class="page-heading"><div><span class="eyebrow">THE COLLECTION</span><h1>Add a book</h1><p>Add a title and its copies to your catalog.</p></div><a class="button button-outline" href="books.php">← Back to catalog</a></div><section class="panel form-panel"><div class="panel-heading"><div><h2>Book details</h2><p>Fields marked required must be completed.</p></div></div><?php if ($error !== ''): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?><form method="post" action="add_book.php" class="form-grid"><?= csrf_field() ?><label class="form-wide">Book title <span class="required">*</span><input type="text" name="title" maxlength="200" required value="<?= e($values['title']) ?>"></label><label>Author <span class="required">*</span><input type="text" name="author" maxlength="150" required value="<?= e($values['author']) ?>"></label><label>ISBN <span class="label-hint">Optional; must be unique</span><input type="text" name="isbn" maxlength="30" value="<?= e($values['isbn']) ?>"></label><label>Category<input type="text" name="category" maxlength="100" value="<?= e($values['category']) ?>"></label><label>Publication year<input type="number" name="published_year" min="1000" max="<?= (int) date('Y') + 1 ?>" value="<?= e($values['published_year']) ?>"></label><label>Number of copies <span class="required">*</span><input type="number" name="total_copies" min="1" required value="<?= e($values['total_copies']) ?>"></label><div class="form-wide form-actions"><button class="button button-primary" type="submit">Save book <span>→</span></button><a class="text-link" href="books.php">Cancel</a></div></form></section>
<?php page_end(); ?>
