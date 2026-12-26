<?php
require_once __DIR__ . '/db.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}
verify_csrf();
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    flash('error', 'Choose a valid book to delete.');
    redirect('books.php');
}
$connection = db();
$statement = $connection->prepare('DELETE FROM books WHERE id = ? AND NOT EXISTS (SELECT 1 FROM issued_books WHERE book_id = ?)');
$statement->bind_param('ii', $id, $id);
$statement->execute();
if ($statement->affected_rows === 1) {
    flash('success', 'The book has been removed from the catalog.');
} else {
    flash('error', 'That book could not be deleted. A book with loan history must remain in the catalog.');
}
redirect('books.php');
