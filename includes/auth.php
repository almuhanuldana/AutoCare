<?php
// Жабық беттерді қорғау: жүйеге кірмеген пайдаланушы login.php бетіне жіберіледі.
require_once __DIR__ . '/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
