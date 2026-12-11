<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

logout_admin();
set_flash('info', 'You have safely logged out of the Administrator Console.');
redirect('/admin/login.php');
