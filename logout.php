<?php
require_once __DIR__ . '/db.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}
verify_csrf();
$_SESSION = [];
session_regenerate_id(true);
flash('success', 'You have been signed out.');
redirect('login.php');
