<?php
require_once 'koneksi.php';

if (isset($_SESSION['user_login']) && !empty($_SESSION['user_login'])) {
    header('Location: dashboard.php');
    exit;
} else {
    header('Location: login.php');
    exit;
}
