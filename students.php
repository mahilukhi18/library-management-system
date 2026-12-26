<?php
require_once __DIR__ . '/db.php';
require_admin();
$query = get_string('q');
$connection = db();
if ($query !== '') {
    $like = '%' . $query . '%';
    $statement = $connection->prepare('SELECT id, name, email, student_number, phone, created_at FROM students WHERE name LIKE ? OR email LIKE ? OR student_number LIKE ? ORDER BY name');
    $statement->bind_param('sss', $like, $like, $like);
    $statement->execute();
    $students = $statement->get_result();
} else {
    $students = db_select($connection, 'SELECT id, name, email, student_number, phone, created_at FROM students ORDER BY name');
}
page_start('Students');
?>
<div class="page-heading"><div><span class="eyebrow">YOUR READING COMMUNITY</span><h1>Students</h1><p>Manage reader details and keep your community connected.</p></div><a class="button button-primary" href="add_student.php">＋ Add a student</a></div><section class="panel"><div class="panel-heading"><div><h2><?= $query !== '' ? 'Search results' : 'All students' ?></h2><p><?= $students->num_rows ?> <?= $students->num_rows === 1 ? 'student' : 'students' ?><?= $query !== '' ? ' matching “' . e($query) . '”' : ' registered' ?></p></div><form class="search-form" method="get" action="students.php"><label class="sr-only" for="student-search">Search students</label><input id="student-search" name="q" value="<?= e($query) ?>" placeholder="Name, email, student ID"><button class="button button-outline button-small" type="submit">Search</button><?php if ($query !== ''): ?><a class="text-link" href="students.php">Clear</a><?php endif; ?></form></div><?php if ($students->num_rows === 0): ?><div class="empty-state"><span>♙</span><strong><?= $query !== '' ? 'No students found' : 'Your reader community starts here' ?></strong><p><?= $query !== '' ? 'Try searching by a different name, email, or ID.' : 'Add a student to start managing library readers.' ?></p><?php if ($query === ''): ?><a class="button button-outline button-small" href="add_student.php">Add a student</a><?php endif; ?></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Student</th><th>Student ID</th><th>Phone</th><th>Member since</th><th class="table-actions">Actions</th></tr></thead><tbody><?php while ($student = $students->fetch_assoc()): ?><tr><td><strong><?= e($student['name']) ?></strong><span class="cell-sub"><?= e($student['email']) ?></span></td><td><?= e($student['student_number'] ?: '—') ?></td><td><?= e($student['phone'] ?: '—') ?></td><td><?= e(date('M j, Y', strtotime($student['created_at']))) ?></td><td class="table-actions"><a class="action-link" href="edit_student.php?id=<?= (int) $student['id'] ?>">Edit</a><form method="post" action="delete_student.php" class="inline-form" data-confirm="Delete this student? Students with any loan history must remain in the records."><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $student['id'] ?>"><button class="action-link action-danger" type="submit">Delete</button></form></td></tr><?php endwhile; ?></tbody></table></div><?php endif; ?></section>
<?php page_end(); ?>
