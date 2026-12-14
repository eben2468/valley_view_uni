<?php
/**
 * Research Office — the signed-in staff member's own profile.
 * Shows admin/profile.php at /research/office-profile (see includes/office_frame.php).
 */
require_once __DIR__ . '/includes/office_frame.php';
vvro_serve('profile.php');
include $vvro_file;
