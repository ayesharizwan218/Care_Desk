<?php
require 'includes/auth.php';
if (!in_array(user()['role'],['admin','doctor','laboratory'])) exit('Access denied.');
$q=$pdo->prepare('SELECT report FROM lab_requests WHERE id=?'); $q->execute([(int)($_GET['id'] ?? 0)]);
$f=__DIR__.'/uploads/'.basename((string)$q->fetchColumn());
if (!is_file($f)) exit('No report.');
header('Content-Type: '.mime_content_type($f)); header('Content-Disposition: attachment; filename=report.'.pathinfo($f,PATHINFO_EXTENSION)); readfile($f);
