<?php
session_start();
require_once __DIR__.'/HealthSystem.php';
if(!isset($_SESSION['ID']) || !in_array($required_role ?? '', ['admin','bhw'],true) || ($_SESSION['ROLE'] ?? '')!==$required_role){http_response_code(403);exit;}
$role=$required_role; $title='Household List';
$_SESSION['household_token'] ??= bin2hex(random_bytes(32));
$error='';
$obj=new HealthSystem($pdo);
$household_numbers=$obj->resident_household_numbers();
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['household_token'],$_POST['token']??'')) exit('Invalid request');
 $no=trim($_POST['household_no']??''); $head=trim($_POST['household_head']??'');
 if($no==='' || strlen($no)>30 || $head==='') $error='Enter household number and head.';
 elseif(!$obj->resident_household_exists($no)) $error='Select an existing resident household number.';
 else {
 $lookup=$pdo->prepare("SELECT resident_id FROM residents WHERE LOWER(CONCAT(first_name,' ',last_name))=LOWER(?)");
 $lookup->execute([trim($_POST['resident_choice']??'')]);
 $matches=$lookup->fetchAll();
 if(count($matches)!=1){ $error='Select a unique resident name.'; }
 else {
 foreach($household_numbers as $household){ if(strcasecmp(trim($household['household_no']), $no)==0){ $no=trim($household['household_no']); break; } }
 $q=$pdo->prepare('INSERT INTO households (household_no,household_head,address,contact) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE household_head=VALUES(household_head),address=VALUES(address),contact=VALUES(contact)');
 $q->execute([$no,$head,trim($_POST['address']??''),trim($_POST['contact']??'')]);
 $q=$pdo->prepare('UPDATE residents SET household_no=? WHERE resident_id=?');
 $q->execute([$no,(int)$matches[0]['resident_id']]);
 header('Location: households.php');exit;
 }
 }
}
$rows=$pdo->query('SELECT h.*, (SELECT COUNT(*) FROM residents r WHERE TRIM(r.household_no)=h.household_no) AS members FROM households h ORDER BY h.household_no')->fetchAll();
$residents=$obj->show_residents();
require __DIR__.'/module_header.php';
?>
<?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="card p-3 mb-4"><h3 class="h5">Register or update household</h3><form method="post" class="row g-3"><input type="hidden" name="token" value="<?= e($_SESSION['household_token']) ?>">
<div class="col-md-6"><label>Household number</label><input type="text" name="household_no" class="form-control" data-list="household_numbers" placeholder="Search household number" autocomplete="off" required><select hidden id="household_numbers"><?php foreach($household_numbers as $household){ ?><option value="<?php echo htmlspecialchars($household['household_no']); ?>"></option><?php } ?></select></div>
<div class="col-md-6"><label>Household head</label><input name="household_head" class="form-control" required></div>
<div class="col-md-6"><label>Address</label><input name="address" class="form-control"></div>
<div class="col-md-6"><label>Contact number</label><input name="contact" class="form-control"></div>
<div class="col-md-6"><label>Assign resident</label><input class="form-control" name="resident_choice" data-list="resident_choices" placeholder="Search resident name" required autocomplete="off"><select hidden id="resident_choices"><?php foreach($residents as $r): ?><option value="<?= e($r['first_name'].' '.$r['last_name']) ?>"></option><?php endforeach; ?></select></div><div><button class="btn btn-primary">Save household</button></div></form></div>
<div class="card p-3 table-responsive"><h3 class="h5">Registered households</h3><input class="form-control mb-3" data-search="household-table" placeholder="Search household number or head"><table id="household-table" class="table table-striped"><thead><tr><th>Number</th><th>Head</th><th>Address</th><th>Contact</th><th>Members</th><th>Resident names</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><?php foreach(['household_no','household_head','address','contact','members'] as $key): ?><td><?= e($r[$key]) ?></td><?php endforeach; ?><td><?php foreach($residents as $member){ if($member['household_no']==$r['household_no']) echo e($member['first_name'].' '.$member['last_name']).'<br>'; } ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php require __DIR__.'/module_footer.php'; ?>
