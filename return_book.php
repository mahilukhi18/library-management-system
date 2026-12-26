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
    flash('error', 'Choose a valid loan to return.');
    redirect('issue_book.php');
}
$connection = db();
try {
    $connection->begin_transaction();
    $loanQuery = $connection->prepare("SELECT book_id FROM issued_books WHERE id = ? AND status = 'issued' FOR UPDATE");
    $loanQuery->bind_param('i', $id);
    $loanQuery->execute();
    $loan = $loanQuery->get_result()->fetch_assoc();
    if (!$loan) {
        $connection->rollback();
        flash('error', 'That loan is no longer active.');
        redirect('issue_book.php');
    }
    $bookQuery = $connection->prepare('SELECT id FROM books WHERE id = ? FOR UPDATE');
    $bookQuery->bind_param('i', $loan['book_id']);
    $bookQuery->execute();
    if (!$bookQuery->get_result()->fetch_assoc()) {
        throw new RuntimeException('The book for this loan no longer exists. Contact your database administrator.');
    }
    $returnDate = date('Y-m-d');
    $updateLoan = $connection->prepare("UPDATE issued_books SET status = 'returned', returned_on = ? WHERE id = ? AND status = 'issued'");
    $updateLoan->bind_param('si', $returnDate, $id);
    $updateLoan->execute();
    if ($updateLoan->affected_rows !== 1) {
        throw new RuntimeException('The loan could not be returned. Please retry.');
    }
    $updateBook = $connection->prepare('UPDATE books SET available_copies = available_copies + 1 WHERE id = ? AND available_copies < total_copies');
    $updateBook->bind_param('i', $loan['book_id']);
    $updateBook->execute();
    if ($updateBook->affected_rows !== 1) {
        throw new RuntimeException('The book stock could not be updated. Contact your database administrator.');
    }
    $connection->commit();
    flash('success', 'The book has been returned and its available copy count updated.');
} catch (Throwable $exception) {
    try {
        $connection->rollback();
    } catch (mysqli_sql_exception $cleanupException) {
        error_log('Unable to roll back book return: ' . $cleanupException->getMessage());
    }
    throw $exception;
}
redirect('issue_book.php');
