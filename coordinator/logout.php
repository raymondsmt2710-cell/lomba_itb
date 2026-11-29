<?php
/**
 * FlameGuard — Coordinator Logout
 */
require_once __DIR__ . '/../includes/helpers.php';
logoutCoordinator();
header('Location: /coordinator/login.php');
exit;
