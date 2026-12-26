<?php
require_once __DIR__ . '/db.php';
require_admin();
$error = '';
$values = ['name' => '', 'email' => '', 'student_number' => '', 'phone' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($values as $key => $value) {
        $values[$key] = post_string($key);
    }
    if ($values['name'] === '' || strlen($values['name']) > 150 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 190 || strlen($values['student_number']) > 50 || strlen($values['phone']) > 30) {
        $error = 'Enter a name and valid email address. Optional student ID and phone must be within the indicated limits.';
    } else {
        $statement = db()->prepare('INSERT INTO students (name, email, student_number, phone) VALUES (?, ?, NULLIF(?, \'\'), NULLIF(?, \'\'))');
        $statement->bind_param('ssss', $values['name'], $values['email'], $values['student_number'], $values['phone']);
        try {
            $statement->execute();
            flash('success', $values['name'] . ' has been added as a student.');
            redirect('students.php');
        } catch (mysqli_sql_exception $exception) {
            if ((int) $exception->getCode() === 1062) {
                $error = 'A student with that email address or student ID is already registered.';
            } else {
                throw $exception;
            }
        }
    }
}
page_start('Add a student');
?>
<div class="page-heading"><div><span class="eyebrow">YOUR READING COMMUNITY</span><h1>Add a student</h1><p>Register a reader with your library.</p></div><a class="button button-outline" href="students.php">← Back to students</a></div><section class="panel form-panel"><div class="panel-heading"><div><h2>Student details</h2><p>Student name and email are required.</p></div></div><?php if ($error !== ''): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?><form method="post" action="add_student.php" class="form-grid"><?= csrf_field() ?><label class="form-wide">Full name <span class="required">*</span><input type="text" name="name" maxlength="150" autocomplete="name" required value="<?= e($values['name']) ?>"></label><label>Email address <span class="required">*</span><input type="email" name="email" maxlength="190" autocomplete="email" required value="<?= e($values['email']) ?>"></label><label>Student ID <span class="label-hint">Optional</span><input type="text" name="student_number" maxlength="50" value="<?= e($values['student_number']) ?>"></label><label>Phone number <span class="label-hint">Optional</span><input type="tel" name="phone" maxlength="30" autocomplete="tel" value="<?= e($values['phone']) ?>"></label><div class="form-wide form-actions"><button class="button button-primary" type="submit">Save student <span>→</span></button><a class="text-link" href="students.php">Cancel</a></div></form></section>
<?php page_end(); ?>
