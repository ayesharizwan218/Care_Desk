<?php
require 'includes/auth.php'; $error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf();
    if (($_SESSION['lock'] ?? 0) > time()) $error='Too many attempts. Wait one minute.';
    else {
        $q=$pdo->prepare('SELECT * FROM users WHERE email=?'); $q->execute([trim($_POST['email'] ?? '')]); $u=$q->fetch();
        if ($u && password_verify($_POST['password'] ?? '',$u['password'])) {
            session_regenerate_id(true); $_SESSION=['user'=>['id'=>(int)$u['id'],'name'=>$u['name'],'role'=>$u['role']],'seen'=>time()];
            header('Location: index.php'); exit;
        }
        $error='Email or password is incorrect.';
        if (($_SESSION['fails']=($_SESSION['fails'] ?? 0)+1)>=5) { $_SESSION['lock']=time()+60; $_SESSION['fails']=0; }
    }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Log in</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="assets/style.css" rel="stylesheet"></head><body>
<form method="post" class="panel mx-auto mt-5" style="max-width:380px"><h1 class="h4">CareDesk HMS</h1><?php if($error) echo '<div class="alert alert-danger">'.h($error).'</div>'; echo csrf(); ?>
<label class="w-100">Email<input class="form-control" type="email" name="email" required></label><label class="w-100">Password<input class="form-control" type="password" name="password" required></label>
<button class="btn btn-primary w-100 my-2">Log in</button><details><summary>Forgot password?</summary>Ask your hospital administrator to set a new one under Users.</details></form></body></html>
