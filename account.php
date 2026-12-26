<?php
require 'includes/auth.php'; $me=user(); $msg='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf();
    $q=$pdo->prepare('SELECT password FROM users WHERE id=?'); $q->execute([$me['id']]);
    if (!password_verify($_POST['old'] ?? '',$q->fetchColumn())) $msg='Current password is incorrect.';
    elseif (strlen($_POST['new'] ?? '')<8) $msg='New password needs at least 8 characters.';
    else { $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($_POST['new'],PASSWORD_DEFAULT),$me['id']]); $msg='Password changed.'; }
}
require 'includes/header.php'; ?>
<form method="post" class="panel" style="max-width:400px"><h1 class="h5">Change password</h1><p><?=h($msg)?></p><?=csrf()?>
<label class="w-100">Current password<input class="form-control" type="password" name="old" required></label><label class="w-100">New password<input class="form-control" type="password" name="new" minlength="8" required></label><button class="btn btn-primary mt-2">Change password</button></form>
<?php require 'includes/footer.php';
