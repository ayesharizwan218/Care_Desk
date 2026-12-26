<?php
require 'includes/auth.php';
$mods = require 'includes/modules.php'; $me = user();
$key = $_GET['m'] ?? ''; $m = $mods[$key] ?? null;
if (!$m || ($me['role']!=='admin' && !in_array($me['role'],$m[2]))) { http_response_code(403); exit('Access denied.'); }
[$title,, , $fields] = $m;
$addOnly = in_array($key,['medicine_sales','payments']);
// Reference data is read-only for roles that only need to look it up
$readOnly = $me['role']!=='admin' && (($key==='patients' && $me['role']==='doctor') || ($key==='prescriptions' && $me['role']==='pharmacist') || ($key==='lab_requests' && $me['role']==='doctor'));

function options($pdo,$t) {
    $sql = ['beds'=>"SELECT b.id, CONCAT(r.name,' / ',b.bed_number) FROM beds b JOIN rooms r ON r.id=b.room_id",
      'bills'=>"SELECT b.id, CONCAT('Bill ',b.id,' - ',p.name) FROM bills b JOIN patients p ON p.id=b.patient_id",
      'users'=>"SELECT id,name FROM users WHERE role='laboratory'",
      'patients'=>"SELECT id, CONCAT('P',LPAD(id,4,'0'),' ',name) FROM patients"][$t] ?? "SELECT id,name FROM $t";
    return $pdo->query($sql)->fetchAll(PDO::FETCH_KEY_PAIR);
}
$error=''; $id=(int)($_GET['edit'] ?? 0);

if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf();
    if ($readOnly) exit('Access denied.');
    try {
        if (isset($_POST['delete'])) {
            if ($addOnly || ($key==='users' && (int)$_POST['delete']===$me['id'])) throw new Exception('This record cannot be deleted.');
            $pdo->prepare("DELETE FROM $key WHERE id=?")->execute([(int)$_POST['delete']]);
        } else {
            if ($addOnly && $id) throw new Exception('Posted entries cannot be edited.');
            $data=[];
            foreach ($fields as $f=>$type) {
                $opt = str_ends_with($f,'?'); $f = rtrim($f,'?');
                if ($type==='file') {
                    $up = $_FILES[$f] ?? null;
                    if (!$up || $up['error']===UPLOAD_ERR_NO_FILE) continue;
                    $ext = ['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'][$up['error']===0 ? mime_content_type($up['tmp_name']) : ''] ?? null;
                    if (!$ext || $up['size']>2000000) throw new Exception('Upload a PDF, JPG or PNG up to 2 MB.');
                    $name = bin2hex(random_bytes(16)).".$ext";
                    if (!move_uploaded_file($up['tmp_name'], __DIR__."/uploads/$name")) throw new Exception('Upload failed.');
                    $data[$f]=$name; continue;
                }
                $v = trim($_POST[$f] ?? '');
                if ($type==='password') {
                    if ($v==='' && $id) continue;
                    if (strlen($v)<8) throw new Exception('Password needs at least 8 characters.');
                    $v = password_hash($v,PASSWORD_DEFAULT);
                }
                if ($v==='') { if (!$opt) throw new Exception("Fill in $f."); $v=null; }
                elseif (($type==='number' && (!is_numeric($v) || $v<0)) || ($type==='email' && !filter_var($v,FILTER_VALIDATE_EMAIL))
                    || (str_contains($type,'|') && !in_array($v,explode('|',$type)))) throw new Exception("Invalid $f.");
                $data[$f]=$v;
            }
            $pdo->beginTransaction();
            if ($key==='payments') {
                $q=$pdo->prepare('SELECT total FROM bills WHERE id=? FOR UPDATE'); $q->execute([$data['bill_id']]); $total=$q->fetchColumn();
                $q=$pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM payments WHERE bill_id=?'); $q->execute([$data['bill_id']]);
                if ($data['amount']<=0 || $data['amount']>$total-$q->fetchColumn()+0.001) throw new Exception('Amount must be above zero and no more than the balance.');
            }
            $cols=array_keys($data);
            $sql = $id ? "UPDATE $key SET ".implode(',',array_map(fn($c)=>"$c=?",$cols))." WHERE id=?"
                       : "INSERT INTO $key (".implode(',',$cols).") VALUES (".implode(',',array_fill(0,count($cols),'?')).")";
            $pdo->prepare($sql)->execute($id ? [...array_values($data),$id] : array_values($data));
            $pdo->commit();
        }
        header("Location: module.php?m=$key&ok=1"); exit;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log($e->getMessage());
        $error = 'Not saved. Check for a duplicate or double booking, an occupied bed, low stock, wrong dates or amounts, or a record that is still in use.';
    } catch (Exception $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $error=$e->getMessage(); }
}

$row=[]; if ($id) { $q=$pdo->prepare("SELECT * FROM $key WHERE id=?"); $q->execute([$id]); $row=$q->fetch() ?: []; }
$extra = ['patients'=>",CONCAT('P',LPAD(id,4,'0')) patient_code,TIMESTAMPDIFF(YEAR,dob,CURDATE()) age",
 'bills'=>",total,(SELECT COALESCE(SUM(amount),0) FROM payments WHERE bill_id=t.id) paid"][$key] ?? '';
$cols = array_values(array_diff(array_map(fn($f)=>rtrim($f,'?'),array_keys($fields)),['password']));
$maps=[]; foreach ($fields as $f=>$type) if ($type[0]==='@') $maps[rtrim($f,'?')]=options($pdo,substr($type,1));
$rows=[]; $search=trim($_GET['q'] ?? '');
foreach ($pdo->query("SELECT t.*$extra FROM $key t ORDER BY t.id DESC") as $r) {
    $out=['id'=>$r['id']];
    if ($key==='patients') { $out['patient_code']=$r['patient_code']; $out['age']=$r['age']; }
    foreach ($cols as $c) $out[$c] = isset($maps[$c]) ? ($maps[$c][$r[$c]] ?? '') : $r[$c];
    if ($key==='bills') { $out['total']=$r['total']; $out['paid']=$r['paid']; $out['status']=$r['paid']>=$r['total']?'Paid':($r['paid']>0?'Partial':'Unpaid'); }
    if ($search==='' || stripos(implode(' ',$out),$search)!==false) $rows[]=$out;
}
if (isset($_GET['csv'])) {
    header('Content-Type: text/csv'); header("Content-Disposition: attachment; filename=$key.csv");
    $o=fopen('php://output','w'); if ($rows) fputcsv($o,array_keys($rows[0]),',','"','');
    foreach ($rows as $r) fputcsv($o,array_map(fn($v)=>preg_match('/^[=+\-@]/',(string)$v)?"'$v":$v,$r),',','"','');
    exit;
}
require 'includes/header.php';
echo "<h1 class='h4'>".h($title)."</h1>";
if ($error) echo "<div class='alert alert-danger'>".h($error)."</div>";
if (isset($_GET['ok'])) echo "<div class='alert alert-success'>Saved.</div>";
if (!$readOnly && !($addOnly && $id)): ?>
<form method="post" enctype="multipart/form-data" class="panel row g-2 noprint"><?=csrf()?>
<?php foreach ($fields as $f=>$type): $req=str_ends_with($f,'?')?'':'required'; $f=rtrim($f,'?'); $v=$_POST[$f] ?? $row[$f] ?? ''; ?>
<label class="col-md-4"><?=h(ucfirst(str_replace(['_id','_'],['',' '],$f)))?>
<?php if ($type[0]==='@' || str_contains($type,'|')): $opts = $maps[$f] ?? array_combine(explode('|',$type),explode('|',$type)); ?>
<select class="form-select" name="<?=$f?>" <?=$req?>><option value="">Select</option><?php foreach($opts as $k=>$t): ?><option value="<?=h($k)?>" <?=(string)$k===(string)$v?'selected':''?>><?=h($t)?></option><?php endforeach ?></select>
<?php elseif ($type==='textarea'): ?><textarea class="form-control" name="<?=$f?>" <?=$req?>><?=h($v)?></textarea>
<?php else: ?><input class="form-control" type="<?=$type?>" name="<?=$f?>" value="<?=$type==='password'?'':h($v)?>" <?=$type==='number'?'step="0.01" min="0"':''?> <?=($type==='password'&&$id)||$type==='file'?'':$req?>><?php endif ?></label>
<?php endforeach ?>
<div><button class="btn btn-primary"><?=$id?'Save changes':'Add record'?></button> <?php if($id): ?><a href="module.php?m=<?=$key?>">Cancel edit</a><?php endif ?></div></form>
<?php endif ?>
<div class="panel"><form class="d-flex gap-2 mb-2 noprint"><input type="hidden" name="m" value="<?=$key?>"><input class="form-control" name="q" value="<?=h($search)?>" placeholder="Search name, status or date (2026-12)">
<button class="btn btn-primary">Search</button><a class="btn btn-outline-primary" href="?m=<?=$key?>&q=<?=urlencode($search)?>&csv=1">CSV</a><button type="button" class="btn btn-outline-secondary" onclick="print()">Print</button></form>
<div class="table-responsive"><table class="table table-hover"><?php if (!$rows) echo '<tr><td>No records found.</td></tr>'; else { echo '<tr>';
foreach (array_keys($rows[0]) as $c) echo '<th>'.h(ucfirst(str_replace(['_id','_'],['',' '],$c))).'</th>'; echo '<th class="noprint">Actions</th></tr>';
foreach ($rows as $r) { echo '<tr>'; foreach ($r as $c=>$v) echo '<td>'.($c==='report'&&$v ? "<a href='report.php?id={$r['id']}'>Download</a>" : h($v)).'</td>';
 echo '<td class="noprint text-nowrap">';
 if ($key==='bills') echo "<a href='invoice.php?id={$r['id']}'>Invoice</a> ";
 if ($key==='patients' && in_array($me['role'],['admin','doctor'])) echo "<a href='module.php?m=medical_records&q=".urlencode($r['patient_code'])."'>History</a> ";
 if (!$readOnly && !$addOnly) echo "<a href='?m=$key&edit={$r['id']}'>Edit</a> <form method='post' class='d-inline' onsubmit=\"return confirm('Delete this record?')\">".csrf()."<button name='delete' value='{$r['id']}' class='btn btn-link text-danger p-0'>Delete</button></form>";
 echo '</td></tr>'; } } ?></table></div></div>
<?php require 'includes/footer.php';
