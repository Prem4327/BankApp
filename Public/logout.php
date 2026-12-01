<?php
// public/logout.php - end the staff session
require_once __DIR__ . '/../includes/auth.php';

$_SESSION = [];
session_destroy();
session_start();   // fresh session, only to carry the flash message
flash_set('success', 'You have been signed out.');
redirect('login.php');
