<?php
require_once dirname(__DIR__) . '/includes/init.php';

if (is_post() && verify_csrf()) {
    unset($_SESSION['admin_id']);
    session_regenerate_id(true);
    flash('success', 'You have been signed out.');
}

redirect('admin/login.php');
