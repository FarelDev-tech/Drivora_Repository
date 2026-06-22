<?php
// Middleware digunakan untuk membatasi akses halamann

function restrictToCustomer() {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

function restrictToAdmin() {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        header('Location: ' . BASE_URL . 'admin/login.php');
        exit;
    }
}

function restrictToGuest() {
    if (isset($_SESSION['user_id'])) {
        if ($_SESSION['role'] === 'admin') {
            header('Location: ' . BASE_URL . 'admin/dashboard.php');
        } else {
            header('Location: ' . BASE_URL . 'index.php');
        }
        exit;
    }
}
