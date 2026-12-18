<?php
require_once __DIR__ . '/../includes/auth.php';
require_csrf();
logout_user();
session_start();
flash('success', 'You have been logged out. See you soon!');
redirect('Templates/login.php');
