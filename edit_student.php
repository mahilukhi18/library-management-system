<?php
require_once __DIR__ . '/db.php';
require_admin();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
}
if (!$id) {
    flash('error', 'Choose a valid student to edit.');
    redirect('students.php');
}
$connection = db();
$load = $connection->prepare('SELECT id, name, email, student_number, phone FROM students WHERE id = ?');
$load->bind_param('i', $id);
$load->execute();
$student = $load->get_result()->fetch_assoc();
if (!$student) {
    flash('error', 'That student could not be found.');
    redirect('students.php');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = post_string('name');
    $email = post_string('email');
    $number = post_string('student_number');
    $phone = post_string('phone');
    if ($name === '' || strlen($name) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190 || strlen($number) > 50 || strlen($phone) > 30) {
        $error = 'Enter a name and valid email address. Optional student ID and phone must be within the indicated limits.';
    } else {
        $update = $connection->prepare('UPDATE students SET name = ?, email = ?, student_number = NULLIF(?, \'\'), phone = NULLIF(?, \'\') WHERE id = ?');
        $update->bind_param('ssssi', $name, $email, $number, $phone, $id);
        try {
            $update->execute();
            flash('success', 'Student details have been updated.');
            redirect('students.php');
        } catch (mysqli_sql_exception $exception) {
            if ((int) $exception->getCode() === 1062) {
                $error = 'That email address or student ID is already registered.';
            } else {
                throw $exception;
            }
        }
    }
    $student = array_merge($student, ['name' => $name, 'email' => $email, 'student_number' => $number, 'phone' => $phone]);
}
page_start('Edit student');
?>
<div class="page-heading"><div><span class="eyebrow">YOUR READING COMMUNITY</span><h1>Edit student</h1><p>Update this reader’s details.</p></div><a class="button button-outline" href="students.php">← Back to students</a></div><section class="panel form-panel"><div class="panel-heading"><div><h2>Student details</h2><p>Student name and email are required.</p></div></div><?php if ($error !== ''): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?><form method="post" action="edit_student.php?id=<?= (int) $id ?>" class="form-grid"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $id ?>"><label class="form-wide">Full name <span class="required">*</span><input type="text" name="name" maxlength="150" required value="<?= e($student['name']) ?>"></label><label>Email address <span class="required">*</span><input type="email" name="email" maxlength="190" required value="<?= e($student['email']) ?>"></label><label>Student ID <span class="label-hint">Optional</span><input type="text" name="student_number" maxlength="50" value="<?= e($student['student_number']) ?>"></label><label>Phone number <span class="label-hint">Optional</span><input type="tel" name="phone" maxlength="30" value="<?= e($student['phone']) ?>"></label><div class="form-wide form-actions"><button class="button button-primary" type="submit">Save changes <span>→</span></button><a class="text-link" href="students.php">Cancel</a></div></form></section>
<?php page_end(); ?>
