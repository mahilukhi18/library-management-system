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
    flash('error', 'Choose a valid student to delete.');
    redirect('students.php');
}
$connection = db();
$statement = $connection->prepare('DELETE FROM students WHERE id = ? AND NOT EXISTS (SELECT 1 FROM issued_books WHERE student_id = ?)');
$statement->bind_param('ii', $id, $id);
$statement->execute();
if ($statement->affected_rows === 1) {
    flash('success', 'The student has been removed.');
} else {
    flash('error', 'That student could not be deleted. A student with loan history must remain in the records.');
}
redirect('students.php');
