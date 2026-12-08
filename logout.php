<?php
require_once __DIR__ . '/core/core.php';

// Wipe the session data, then continue on a brand-new session id so the old
// id is useless and the "logged out" message reaches the sign-in page.
$_SESSION = [];
session_destroy();
session_start();
session_regenerate_id(true);

flash('success', 'You have been logged out.');
redirect('views/login.php');
