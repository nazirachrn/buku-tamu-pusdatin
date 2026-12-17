<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isAdminLoggedIn()
{
    return !empty($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

function requireAdmin()
{
    if (!isAdminLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function currentAdminName()
{
    return !empty($_SESSION['admin_name']) ? $_SESSION['admin_name'] : 'Admin Petugas';
}

function setFlash($type, $message)
{
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function consumeFlash()
{
    if (!empty($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $flash;
    }
    return null;
}
