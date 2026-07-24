<?php
require_once __DIR__ . '/includes/auth.php';
dojoFazerLogout();
header('Location: login.php');
exit;
