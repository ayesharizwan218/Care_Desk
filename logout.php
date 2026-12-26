<?php require 'includes/auth.php'; if ($_SERVER['REQUEST_METHOD']==='POST') { check_csrf(); session_destroy(); } header('Location: login.php');
