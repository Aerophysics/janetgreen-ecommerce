<?php
/** Sign in and Create account share one page (views/login.php). */
require_once __DIR__ . '/../core/core.php';
redirect(is_logged_in() ? 'index.php' : 'views/login.php#create-account');
