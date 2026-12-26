<?php
require 'includes/auth.php'; require 'includes/header.php';
$one = fn($s)=>$pdo->query($s)->fetchColumn();
$cards = [ // label => [module, query]
'Patients'=>['patients','SELECT COUNT(*) FROM patients'], 'Doctors'=>['doctors','SELECT COUNT(*) FROM doctors'],
'Appointments'=>['appointments','SELECT COUNT(*) FROM appointments'], 'Admitted'=>['admissions','SELECT COUNT(*) FROM admissions WHERE discharge_date IS NULL'],
'Available beds'=>['beds','SELECT COUNT(*)-(SELECT COUNT(*) FROM admissions WHERE discharge_date IS NULL) FROM beds'],
'Revenue received'=>['payments','SELECT COALESCE(SUM(amount),0) FROM payments'],
'Pending bills'=>['bills','SELECT COUNT(*) FROM bills b WHERE total>(SELECT COALESCE(SUM(amount),0) FROM payments WHERE bill_id=b.id)'],
'Low stock medicines'=>['medicines','SELECT COUNT(*) FROM medicines WHERE quantity<10'],
'Expiring in 60 days'=>['medicines','SELECT COUNT(*) FROM medicines WHERE expiry_date<=CURDATE()+INTERVAL 60 DAY'],
'Open lab requests'=>['lab_requests',"SELECT COUNT(*) FROM lab_requests WHERE status<>'Completed'"],
'Lab results today'=>['lab_requests',"SELECT COUNT(*) FROM lab_requests WHERE status='Completed' AND test_date=CURDATE()"],
'New patients today'=>['patients','SELECT COUNT(*) FROM patients WHERE DATE(created_at)=CURDATE()'],
'Upcoming appointments'=>['appointments',"SELECT COUNT(*) FROM appointments WHERE appt_date>=CURDATE() AND status IN ('Pending','Confirmed')"]];
$can = fn($k)=>$me['role']==='admin' || in_array($me['role'],$mods[$k][2]);
echo '<h1 class="h4">Dashboard</h1><div class="row g-2">';
foreach ($cards as $label=>[$mod,$sql]) if ($can($mod)) echo "<div class='col-6 col-md-3'><a class='panel stat d-block text-decoration-none h-100' href='module.php?m=$mod'><b>".h($one($sql))."</b>$label</a></div>";
echo '</div>';
if ($me['role']==='admin') {
 $charts = ['Monthly registrations'=>"SELECT DATE_FORMAT(created_at,'%Y-%m') k,COUNT(*) FROM patients GROUP BY k",
 'Monthly revenue'=>"SELECT DATE_FORMAT(paid_on,'%Y-%m') k,SUM(amount) FROM payments GROUP BY k",
 'Appointments by status'=>"SELECT status,COUNT(*) FROM appointments GROUP BY status",
 'Patients by department'=>"SELECT d.name,COUNT(DISTINCT a.patient_id) FROM departments d JOIN doctors o ON o.department_id=d.id JOIN appointments a ON a.doctor_id=o.id GROUP BY d.id,d.name"];
 echo '<div class="row g-2"><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>'; $i=0;
 foreach ($charts as $t=>$s) { $d=$pdo->query($s)->fetchAll(PDO::FETCH_KEY_PAIR); $i++;
  echo "<div class='col-md-6'><div class='panel'><h2 class='h6'>$t</h2><canvas id='c$i'></canvas></div></div><script>new Chart(c$i,{type:'bar',data:{labels:".json_encode(array_keys($d),JSON_HEX_TAG).",datasets:[{label:".json_encode($t).",backgroundColor:'#1261a6',data:".json_encode(array_values($d))."}]}})</script>"; }
 echo '</div>';
}
$lists=[];
if ($can('patients')) $lists['Recent registrations']="SELECT name,DATE(created_at) FROM patients ORDER BY id DESC LIMIT 5";
if ($can('appointments')) $lists['Next appointments']="SELECT p.name,CONCAT(a.appt_date,' ',a.appt_time,' with ',d.name) FROM appointments a JOIN patients p ON p.id=a.patient_id JOIN doctors d ON d.id=a.doctor_id WHERE a.appt_date>=CURDATE() AND a.status IN ('Pending','Confirmed') ORDER BY a.appt_date,a.appt_time LIMIT 5";
foreach ($lists as $t=>$s) { echo "<div class='panel'><h2 class='h6'>$t</h2>"; foreach ($pdo->query($s)->fetchAll(PDO::FETCH_NUM) as [$a,$b]) echo '<div>'.h($a).', '.h($b).'</div>'; echo '</div>'; }
require 'includes/footer.php';
