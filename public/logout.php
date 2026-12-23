<?php

require_once __DIR__ . '/../src/Storage.php';
require_once __DIR__ . '/../src/Auth.php';

use Glider\Auth;

if (Auth::hubMode()) {
    // The session belongs to the hub; signing out happens there.
    header('Location: /home/');
    exit;
}
Auth::logout();
header('Location: /login.php');
exit;