<?php
/**
 * Research Office sign-out. Ends the staff (admin) session only, so a
 * researcher signed in on the same browser stays signed in.
 */
require_once __DIR__ . '/../includes/session_bootstrap.php';
require_once __DIR__ . '/../includes/admin_login.php';

vvu_admin_end_session();
$_SESSION['ra_flash'] = ['ok', 'You have signed out of the Research Office.'];
header('Location: login.php?as=office');
exit;
