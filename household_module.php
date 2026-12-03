<?php
session_start();
require_once __DIR__.'/HealthSystem.php';
if(!isset($_SESSION['ID']) || !in_array($required_role ?? '', ['admin','bhw'],true) || ($_SESSION['ROLE'] ?? '')!==$required_role){http_response_code(403);exit;}
$role=$required_role; $title='Households and Families';
$_SESSION['household_token'] ??= bin2hex(random_bytes(32));
$relationships=['Spouse','Son','Daughter','Father','Mother','Brother','Sister','Grandfather','Grandmother','Grandchild','Guardian','Other','Not specified'];
$error='';
try { $pdo->query('SELECT household_head_id FROM households LIMIT 1'); $pdo->query('SELECT relationship_to_head FROM residents LIMIT 1'); } catch(PDOException $ex){ require __DIR__.'/module_header.php'; echo '<div class="alert alert-warning">Please import household_upgrade.sql in phpMyAdmin before using this page.</div>'; require __DIR__.'/module_footer.php'; return; }
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['household_token'],$_POST['token']??'')){http_response_code(403);exit;}
 $no=trim($_POST['household_no']??''); $action=$_POST['action']??'';
 try {
 $pdo->beginTransaction();
 $q=$pdo->prepare('SELECT * FROM households WHERE household_no=? FOR UPDATE'); $q->execute([$no]); $h=$q->fetch();
 if($action==='create'){
 if($no==='' || strlen($no)>30) throw new RuntimeException('Enter a household number of up to 30 characters.');
 if($h) throw new RuntimeException('This household number already exists.');
 $id=filter_var($_POST['resident_id']??'',FILTER_VALIDATE_INT);
 $q=$pdo->prepare('SELECT * FROM residents WHERE resident_id=? FOR UPDATE');$q->execute([$id]);$r=$q->fetch();
 if(!$r) throw new RuntimeException('Choose a registered resident as household head.');
 if(trim((string)$r['household_no'])!=='') throw new RuntimeException('This resident already belongs to a household.');
 $q=$pdo->prepare('INSERT INTO households (household_no,household_head,household_head_id,address,contact) VALUES (?, ?, ?, ?, ?)');
 $q->execute([$no,$r['first_name'].' '.$r['last_name'],$id,trim($_POST['address']??''),trim($_POST['contact']??'')]);
 $q=$pdo->prepare("UPDATE residents SET household_no=?,relationship_to_head='Not specified' WHERE resident_id=?");$q->execute([$no,$id]);
 $pdo->commit();header('Location: households.php?saved=1');exit;
 }
 if(!$h) throw new RuntimeException('Choose an existing household.');
 if($action==='edit'){
 $q=$pdo->prepare('UPDATE households SET address=?,contact=? WHERE household_no=?');$q->execute([trim($_POST['address']??''),trim($_POST['contact']??''),$no]);
 $pdo->commit();header('Location: households.php?saved=1');exit;
 }
 $id=filter_var($_POST['resident_id']??'',FILTER_VALIDATE_INT);
 if($action==='add_member'){
 $q=$pdo->prepare('SELECT * FROM residents WHERE resident_id=? FOR UPDATE');$q->execute([$id]);$r=$q->fetch();
 if(!$r) throw new RuntimeException('Choose a registered resident.');
 if(trim((string)$r['household_no'])!=='') throw new RuntimeException('This resident already belongs to a household.');
 $rel=$_POST['relationship']??'Not specified';if(!in_array($rel,$relationships,true)) throw new RuntimeException('Choose a valid relationship.');
 if(!$h['household_head_id'])$rel='Not specified';
 $q=$pdo->prepare('UPDATE residents SET household_no=?,relationship_to_head=? WHERE resident_id=?');$q->execute([$no,$rel,$id]);
 $pdo->commit();header('Location: households.php?saved=1');exit;
 }
 $q=$pdo->prepare('SELECT * FROM residents WHERE resident_id=? AND TRIM(household_no)=? FOR UPDATE'); $q->execute([$id,$no]); $r=$q->fetch();
 if(!$r) throw new RuntimeException('Choose a resident who belongs to this household.');
 if($action==='head'){
 if($h['household_head_id'] && (int)$h['household_head_id']!==$id && empty($_POST['review_relationships'])) throw new RuntimeException('Confirm that family relationships must be reviewed after changing the head.');
 $q=$pdo->prepare('UPDATE households SET household_head_id=?,household_head=?,address=?,contact=? WHERE household_no=?');
 $q->execute([$id,$r['first_name'].' '.$r['last_name'],trim($_POST['address']??''),trim($_POST['contact']??''),$no]);
 if((int)$h['household_head_id']!==$id){$q=$pdo->prepare("UPDATE residents SET relationship_to_head='Not specified' WHERE TRIM(household_no)=?");$q->execute([$no]);}
  } elseif($action==='remove' || $action==='transfer'){
 if((int)$h['household_head_id']===$id) throw new RuntimeException('Assign another household head first.');
 $target=null;
 if($action==='transfer'){ $target=trim($_POST['target_household']??''); $q=$pdo->prepare('SELECT household_no FROM households WHERE household_no=? AND household_no<>? FOR UPDATE'); $q->execute([$target,$no]); if(!$q->fetch()) throw new RuntimeException('Choose another household.'); }
 $q=$pdo->prepare("UPDATE residents SET household_no=?,relationship_to_head='Not specified' WHERE resident_id=?"); $q->execute([$target,$id]);
 } elseif($action==='relationship'){
 $rel=$_POST['relationship']??'';
 if(!$h['household_head_id'] || (int)$h['household_head_id']===$id || !in_array($rel,$relationships,true)) throw new RuntimeException('Select a household head and a valid family relationship.');
 $q=$pdo->prepare('UPDATE residents SET relationship_to_head=? WHERE resident_id=?');$q->execute([$rel,$id]);
 } else throw new RuntimeException('Invalid action.');
 $pdo->commit(); header('Location: households.php?saved=1');exit;
 } catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();$error=$ex instanceof PDOException?'Unable to save. Please try again.':$ex->getMessage();}
}
$rows=$pdo->query('SELECT * FROM households ORDER BY household_no')->fetchAll();
$residents=$pdo->query('SELECT resident_id,first_name,last_name,household_no,relationship_to_head FROM residents ORDER BY first_name,last_name')->fetchAll();
require __DIR__.'/module_header.php';
?>
<style>.family-card{border:1px solid #dce4ed;border-radius:14px;padding:20px;margin-bottom:20px;background:white;font-size:17px}.family-head{background:#e8f0fa;border:2px solid #174579;border-radius:12px;padding:18px}.family-members{border-left:3px solid #a7b9cc;margin:12px 0 12px 20px;padding-left:18px}.family-member{padding:14px;border-bottom:1px solid #ddd}.family-card .btn,.family-card .form-control,.family-card .form-select{min-height:46px;font-size:17px}.family-card summary{cursor:pointer;font-weight:bold;padding:12px 0}.family-card[hidden],.resident-result[hidden]{display:none!important}@media print{.family-controls,form,summary{display:none!important}}</style>
<?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<?php if(isset($_GET['saved'])):?><div class="alert alert-success">Household information saved.</div><?php endif;?>
<details class="family-card family-controls" <?= $error && ($_POST['action']??'')==='create' ? 'open' : '' ?>><summary class="btn btn-primary">+ Add Household</summary><form method="post" class="mt-3"><input type="hidden" name="token" value="<?=e($_SESSION['household_token'])?>"><input type="hidden" name="action" value="create"><label>Household number</label><input name="household_no" class="form-control mb-2" required maxlength="30"><label>Home address</label><input name="address" class="form-control mb-2"><label>Contact number</label><input name="contact" class="form-control mb-3" maxlength="30"><label class="fw-bold" for="new-head-search">Household head (required)</label><input id="new-head-search" class="form-control member-search" placeholder="Search resident name" autocomplete="off"><div class="member-options mb-3" style="max-height:240px;overflow:auto"><?php $availableHeads=array_filter($residents,fn($r)=>trim((string)$r['household_no'])===''); if(!$availableHeads):?><p>No unassigned residents available. Register a resident without a household first.</p><?php endif; foreach($availableHeads as $m):?><label class="resident-result d-block py-2"><input type="radio" name="resident_id" required value="<?=e($m['resident_id'])?>"> <?=e($m['first_name'].' '.$m['last_name'])?></label><?php endforeach;?></div><button class="btn btn-primary" <?=!$availableHeads?'disabled':''?>>Save new household</button><p class="mt-2">The selected resident will automatically become the household head. You can add other family members after saving.</p></form></details>
<div class="card p-3 mb-4"><label for="family-search" class="fw-bold">Find a family</label><input id="family-search" class="form-control form-control-lg" placeholder="Search family name, household number or resident"><p class="mt-2 mb-0">Choose a household head, then identify each family member's relationship to that person.</p></div>
<?php foreach($rows as $h): $members=array_values(array_filter($residents,fn($r)=>trim((string)$r['household_no'])===$h['household_no'])); $head=null;foreach($members as $m){if((int)$m['resident_id']===(int)$h['household_head_id'])$head=$m;} ?>
<section class="family-card" data-family="<?=e($h['household_no'].' '.$h['household_head'].' '.implode(' ',array_map(fn($m)=>$m['first_name'].' '.$m['last_name'],$members)))?>">
<h3><?=e($head?$head['last_name'].' Family':'Household '.$h['household_no'])?></h3><p>Household number: <?=e($h['household_no'])?> · <?=count($members)?> member(s)<br><?=e($h['address'])?> <?=e($h['contact'])?></p>
<div class="family-head"><strong>Household Head</strong><div class="fs-4"><?=e($head?$head['first_name'].' '.$head['last_name']:'Not assigned')?></div><small>The father, mother or guardian responsible for the household.</small></div>
<details class="family-controls"><summary>Set or change household head</summary><form method="post"><input type="hidden" name="token" value="<?=e($_SESSION['household_token'])?>"><input type="hidden" name="household_no" value="<?=e($h['household_no'])?>"><input type="hidden" name="action" value="head"><label>Search family member</label><input class="form-control member-search" placeholder="Type a name"><div class="member-options mb-3"><?php foreach($members as $m):?><label class="resident-result d-block py-2"><input type="radio" name="resident_id" required value="<?=e($m['resident_id'])?>" <?=($head && $head['resident_id']===$m['resident_id'])?'checked':''?>> <?=e($m['first_name'].' '.$m['last_name'])?></label><?php endforeach;?></div><label>Address</label><input class="form-control mb-2" name="address" value="<?=e($h['address'])?>"><label>Contact number</label><input class="form-control mb-2" name="contact" value="<?=e($h['contact'])?>"><label class="d-block mb-2"><input type="checkbox" name="review_relationships" value="1"> I understand that changing the head resets relationships. I will review each family member afterward.</label><button class="btn btn-primary">Save household head</button></form></details>
<details class="family-controls"><summary>Edit household details</summary><form method="post"><input type="hidden" name="token" value="<?=e($_SESSION['household_token'])?>"><input type="hidden" name="household_no" value="<?=e($h['household_no'])?>"><input type="hidden" name="action" value="edit"><label>Address</label><input name="address" class="form-control mb-2" value="<?=e($h['address'])?>"><label>Contact number</label><input name="contact" maxlength="30" class="form-control mb-2" value="<?=e($h['contact'])?>"><button class="btn btn-primary">Save details</button></form></details>
<details class="family-controls"><summary>+ Add Family Member</summary><form method="post"><input type="hidden" name="token" value="<?=e($_SESSION['household_token'])?>"><input type="hidden" name="household_no" value="<?=e($h['household_no'])?>"><input type="hidden" name="action" value="add_member"><label>Search resident without a household</label><input class="form-control member-search" placeholder="Type resident name"><div class="member-options mb-2"><?php $available=array_filter($residents,fn($r)=>trim((string)$r['household_no'])===''); if(!$available):?><p>No unassigned residents available.</p><?php endif; foreach($available as $m):?><label class="resident-result d-block py-2"><input type="radio" name="resident_id" required value="<?=e($m['resident_id'])?>"> <?=e($m['first_name'].' '.$m['last_name'])?></label><?php endforeach;?></div><label>Relationship to household head</label><select name="relationship" class="form-select mb-2"><?php foreach($relationships as $rel):?><option <?=($rel==='Not specified')?'selected':''?>><?=e($rel)?></option><?php endforeach;?></select><button class="btn btn-primary" <?=!$available?'disabled':''?>>Add family member</button></form></details>
<h4 class="mt-3">Family Members</h4><div class="family-members"><?php foreach($members as $m):if($head && $head['resident_id']===$m['resident_id'])continue;?><div class="family-member"><strong><?=e($m['first_name'].' '.$m['last_name'])?></strong><div><?=e($m['relationship_to_head']??'Not specified')?></div><?php if($head):?><details><summary>Change relationship</summary><form method="post"><input type="hidden" name="token" value="<?=e($_SESSION['household_token'])?>"><input type="hidden" name="household_no" value="<?=e($h['household_no'])?>"><input type="hidden" name="resident_id" value="<?=e($m['resident_id'])?>"><input type="hidden" name="action" value="relationship"><label>Relationship to household head</label><select name="relationship" class="form-select mb-2"><?php foreach($relationships as $rel):?><option <?=($m['relationship_to_head']===$rel)?'selected':''?>><?=e($rel)?></option><?php endforeach;?></select><button class="btn btn-primary">Save relationship</button></form></details><?php endif;?><details><summary>Remove or transfer member</summary><form method="post" onsubmit="return confirm('Change this family membership? The resident account will be kept.');"><input type="hidden" name="token" value="<?=e($_SESSION['household_token'])?>"><input type="hidden" name="household_no" value="<?=e($h['household_no'])?>"><input type="hidden" name="resident_id" value="<?=e($m['resident_id'])?>"><label>Transfer to another household</label><select name="target_household" class="form-select mb-2"><option value="">Choose household</option><?php foreach($rows as $other): if($other['household_no']===$h['household_no'])continue;?><option value="<?=e($other['household_no'])?>"><?=e($other['household_no'].' — '.$other['household_head'])?></option><?php endforeach;?></select><button class="btn btn-outline-primary" name="action" value="transfer">Transfer member</button> <button class="btn btn-outline-danger" name="action" value="remove">Remove member</button></form></details></div><?php endforeach;?></div></section>
<?php endforeach;?>
<script>document.getElementById('family-search').addEventListener('input',function(){document.querySelectorAll('[data-family]').forEach(c=>c.hidden=!c.dataset.family.toLowerCase().includes(this.value.toLowerCase()));});document.querySelectorAll('.member-search').forEach(i=>i.addEventListener('input',()=>i.parentElement.querySelectorAll('.resident-result').forEach(r=>r.hidden=!r.textContent.toLowerCase().includes(i.value.toLowerCase()))));</script>
<?php require __DIR__.'/module_footer.php'; ?>
