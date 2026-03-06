<?php
// logout.php
require_once 'config/session.php';
SessionManager::startSession();
SessionManager::logout();
header("Location: login.php");
exit();
?>