<?php
require 'includes/auth.php';
if (!in_array(user()['role'],['admin','receptionist'])) exit('Access denied.');
$q=$pdo->prepare('SELECT b.*,p.name FROM bills b JOIN patients p ON p.id=b.patient_id WHERE b.id=?'); $q->execute([(int)($_GET['id'] ?? 0)]); $b=$q->fetch();
if (!$b) exit('Bill not found.');
$q=$pdo->prepare('SELECT * FROM payments WHERE bill_id=?'); $q->execute([$b['id']]); $pay=$q->fetchAll();
require 'includes/header.php';
echo "<div class='panel'><h1 class='h4'>Invoice {$b['id']}</h1><p>".h($b['name']).", {$b['bill_date']}</p><table class='table'>";
foreach (['consultation','medicine','laboratory','room','other','discount','total'] as $k) echo '<tr><th>'.ucfirst($k)."</th><td>{$b[$k]}</td></tr>";
foreach ($pay as $p) echo "<tr><th>Paid {$p['paid_on']} ({$p['method']})</th><td>{$p['amount']}</td></tr>";
echo '<tr><th>Balance</th><td>'.number_format($b['total']-array_sum(array_column($pay,'amount')),2).'</td></tr></table><button class="btn btn-primary noprint" onclick="print()">Print invoice</button></div>';
require 'includes/footer.php';
