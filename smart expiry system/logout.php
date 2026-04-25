<?php
require_once 'functions.php';

if (isLoggedIn()) {
    logActivity($pdo, getCurrentUserId(), 'logout', 'user', getCurrentUserId(), 'User logged out');
}

session_unset();
session_destroy();
header('Location: login.php');
exit;

