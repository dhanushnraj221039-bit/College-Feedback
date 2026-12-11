<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

logout_student();
set_flash('info', 'You have been logged out of the Student Portal.');
redirect('/student/login.php');
