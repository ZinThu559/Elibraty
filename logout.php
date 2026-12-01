<?php
require_once 'db.php';

if (isset($_SESSION['user'])) {
    unset($_SESSION['user']);
}

setFlash('info', 'You have been successfully logged out.');
header('Location: login.php');
exit;
