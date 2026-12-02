<?php
if(!isset($required_role)){ http_response_code(403); exit('Access denied'); }
session_start();
require_once __DIR__.'/HealthSystem.php';
if(!isset($_SESSION['ID']) || $_SESSION['ROLE'] != $required_role){ header('Location: ../login.php'); exit; }
$role = $_SESSION['ROLE'];
$obj = new HealthSystem($pdo);
$error = '';
$category='Medicine';
$category_labels=['Medicine'=>'External Medicine','Consumable'=>'Consumable Medicine','Equipment'=>'Equipment'];
if(isset($_GET['category']) && in_array($_GET['category'],['Medicine','Equipment','Consumable'])) $category=$_GET['category'];
if($role=='resident' && $category=='Equipment') $category='Medicine';
$mode='stock_in';
if(isset($_GET['mode']) && $_GET['mode']=='stock_out') $mode='stock_out';
if(empty($_SESSION['supply_token'])){ $_SESSION['supply_token']=bin2hex(random_bytes(32)); }
if($_SERVER['REQUEST_METHOD']=='POST' && $role!='resident'){
    if(!hash_equals($_SESSION['supply_token'], $_POST['token'] ?? '')){ exit('Invalid request'); }
    try{
        if(isset($_POST['add']) && in_array($role,['admin','nurse'])){
            if(trim($_POST['medicine_name'])=='' || (int)$_POST['quantity']<0 || (int)$_POST['minimum_stock']<0 || (float)$_POST['acquisition_cost']<0 || !in_array($_POST['procurement_type'],['Purchased','Donated']) || !in_array($_POST['category'],['Medicine','Consumable','Equipment'])){ $error='Invalid supply details.'; }
            else{ $obj->add_supply([trim($_POST['medicine_name']),$_POST['category'],$_POST['unit'],$_POST['quantity'],$_POST['minimum_stock'],$_POST['date_procured'],$_POST['procurement_type'],$_POST['source'],$_POST['procurement_type']=='Donated'?0:$_POST['acquisition_cost'],$_POST['expiration_date'] ?: null,$_POST['batch_number'],$_POST['remarks']], $_SESSION['ID']); header('Location: '.basename($_SERVER['PHP_SELF'])); exit; }
        }
        if(isset($_POST['issue'])){
            $qty=(int)$_POST['quantity'];
            $matches=[];
            foreach($obj->show_medicines() as $supply){
                $label=$supply['medicine_name'].' / '.$supply['batch_number'].' / '.$category_labels[$supply['category']];
                if($label==$_POST['supply_choice']) $matches[]=$supply['medicine_id'];
            }
            if(count($matches)!=1) throw new PDOException('Select a unique supply batch');
            $_POST['medicine_id']=$matches[0];
            $_POST['resident_id']=null;
            if($_POST['transaction_type']=='stock_out'){
                if(empty($_POST['resident_choice'])) throw new PDOException('Select a resident');
                $matches=[];
                foreach($obj->show_residents() as $r){if(strcasecmp($r['first_name'].' '.$r['last_name'],trim($_POST['resident_choice']))==0) $matches[]=$r['resident_id'];}
                if(count($matches)!=1) throw new PDOException('Select a unique resident');
                $_POST['resident_id']=$matches[0];
            }
            if($qty<=0){ $error='Enter a positive quantity.'; }
            else{ if(!in_array($_POST['transaction_type'] ?? '', ['stock_in','stock_out'], true)) throw new PDOException('Invalid type'); if(!$obj->change_medicine_stock((int)$_POST['medicine_id'], $_POST['transaction_type']=='stock_in'?null:($_POST['resident_id'] ?: null), $_SESSION['ID'], $_POST['transaction_type'], $qty, $_POST['remarks'])) throw new PDOException('Stock update failed'); header('Location: '.basename($_SERVER['PHP_SELF'])); exit; }
        }
    }catch(PDOException $ex){ $error='Could not save. Check stock, expiration date and entered details.'; }
}
$items = $obj->show_medicines();
if($role == 'resident'){
    $available = [];
    foreach($items as $item){
        $item_category = trim($item['category'] ?? '');
        $expiration = $item['expiration_date'];
        if($item_category == $category && $item_category != 'Equipment'){
            if($item['quantity']>0 && (empty($expiration) || $expiration >= date('Y-m-d'))){
                $available[] = $item;
            }
        }
    }
    $items = $available;
}
$allItems=$items;
if($role!='resident'){ $items=[]; foreach($allItems as $item){if($item['category']==$category) $items[]=$item;} }
$title = $role == 'resident' ? 'Available Medicines' : 'Medical Supplies';
require __DIR__.'/module_header.php';
?>
<?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php if(in_array($role,['admin','nurse'])): ?>
<div class="card p-3 mb-4"><h2 class="h5">Add received supply / batch</h2><form method="post" class="row g-3"><input type="hidden" name="token" value="<?= e($_SESSION['supply_token']) ?>">
<div class="col-md-3">
    <label for="medicine_name">Supply name</label>
    <input type="text" id="medicine_name" name="medicine_name" class="form-control"
           data-list="supply_names" placeholder="Search or enter supply name" autocomplete="off" required>
    <select hidden id="supply_names">
        <?php foreach($obj->supply_names() as $supply){ ?>
            <option value="<?php echo e($supply['medicine_name']); ?>"></option>
        <?php } ?>
    </select>
</div>
<?php foreach(['unit'=>'Unit','source'=>'Supplier / donor','batch_number'=>'Batch number','remarks'=>'Remarks'] as $key=>$label): ?><div class="col-md-3"><label><?= e($label) ?></label><input class="form-control" name="<?= e($key) ?>" <?= in_array($key,['medicine_name','unit','source'])?'required':'' ?>></div><?php endforeach; ?>
<div class="col-md-3"><label>Category</label><select name="category" class="form-select"><option value="Medicine">External Medicine</option><option value="Consumable">Consumable Medicine</option><option value="Equipment">Equipment</option></select></div>
<div class="col-md-3"><label>Procurement type</label><select name="procurement_type" class="form-select"><option>Purchased</option><option>Donated</option></select></div>
<?php foreach(['quantity'=>'Quantity','minimum_stock'=>'Minimum stock','acquisition_cost'=>'Total cost (PHP)'] as $key=>$label): ?><div class="col-md-3"><label><?= e($label) ?></label><input class="form-control" type="number" min="0" step="<?= $key=='acquisition_cost'?'0.01':'1' ?>" name="<?= e($key) ?>" value="0" required></div><?php endforeach; ?>
<div class="col-md-3"><label>Date procured</label><input type="date" name="date_procured" class="form-control" required></div><div class="col-md-3"><label>Expiration date (optional)</label><input type="date" name="expiration_date" class="form-control"></div><div><button name="add" class="btn btn-primary">Save supply</button></div></form></div>
<?php endif; ?>
<div class="card p-3 mb-4 table-responsive"><h2 class="h5">Current inventory</h2><p><?php foreach(['Medicine','Consumable','Equipment'] as $c): if($role=='resident' && $c=='Equipment') continue; ?><a class="btn btn-outline-primary me-2" href="?category=<?= e($c) ?>"><?= e($category_labels[$c]) ?></a><?php endforeach; ?></p><input class="form-control mb-3" data-search="inventory" placeholder="Search supplies"><table id="inventory" class="table table-striped"><thead><tr><th>Supply</th><th>Unit</th><th>Stock</th><th>Status</th><?php if($role!='resident'): ?><th>Category</th><th>Procured</th><th>Type</th><th>Source</th><th>Cost</th><th>Expiry</th><th>Batch</th><th>Min.</th><th>Remarks</th><?php endif; ?></tr></thead><tbody>
<?php if(empty($items)): ?>
<tr><td colspan="<?= $role=='resident'?4:13 ?>" class="text-center text-muted"><?= $role=='resident'?'No in-stock, non-expired medicines are currently available.':'No supplies recorded.' ?></td></tr>
<?php endif; ?>
<?php foreach($items as $item): $expired=$item['expiration_date'] && $item['expiration_date']<date('Y-m-d'); ?><tr><td><?= e($item['medicine_name']) ?></td><td><?= e($item['unit']) ?></td><td><?= e($item['quantity']) ?></td><td><?= $expired?'Expired':($item['quantity']==0?'Out of stock':($item['quantity']<=$item['minimum_stock']?'Low stock':'Available')) ?></td><?php if($role!='resident'): foreach(['category','date_procured','procurement_type','source','acquisition_cost','expiration_date','batch_number','minimum_stock','remarks'] as $key): ?><td><?= e($key=='category'?$category_labels[$item[$key]]:$item[$key]) ?></td><?php endforeach; endif; ?></tr><?php endforeach; ?></tbody></table></div>
<?php if($role!='resident'): ?>
<div class="card p-3 mb-4"><h2 class="h5">Record stock transactions</h2>
<p><a class="btn btn-outline-primary" href="?mode=stock_in&category=<?= e($category) ?>">Stock-in</a> <a class="btn btn-outline-primary" href="?mode=stock_out&category=<?= e($category) ?>">Stock-out</a></p>
<form method="post" class="row g-3"><input type="hidden" name="token" value="<?= e($_SESSION['supply_token']) ?>"><input type="hidden" name="transaction_type" value="<?= e($mode) ?>">
<div class="col-md-5"><label>Search supply / batch</label><input name="supply_choice" data-list="supplies" class="form-control" placeholder="Search supply name or batch number" required autocomplete="off"><select hidden id="supplies"><?php foreach($allItems as $item): if($mode=='stock_out' && ($item['quantity']<=0 || (!empty($item['expiration_date']) && $item['expiration_date']<date('Y-m-d')))) continue; ?><option value="<?= e($item['medicine_name'].' / '.$item['batch_number'].' / '.$category_labels[$item['category']]) ?>"></option><?php endforeach; ?></select></div>
<div class="col-md-2"><label>Quantity</label><input name="quantity" type="number" min="1" class="form-control" required></div>
<?php if($mode=='stock_out'): ?><div class="col-md-5"><label>Search resident</label><input name="resident_choice" data-list="recipients" class="form-control" placeholder="Search resident name" required autocomplete="off"><select hidden id="recipients"><?php foreach($obj->show_residents() as $r): ?><option value="<?= e($r['first_name'].' '.$r['last_name']) ?>"></option><?php endforeach; ?></select></div><?php endif; ?>
<div class="col-md-6"><label>Remarks</label><input name="remarks" class="form-control" required></div><div><button name="issue" class="btn btn-primary">Record <?= $mode=='stock_in'?'stock-in':'stock-out' ?></button></div></form></div>
<div class="card p-3 table-responsive"><h2 class="h5">Stock transaction history</h2><input class="form-control mb-3" data-search="transactions" placeholder="Search transaction records"><table id="transactions" class="table"><tr><th>Date</th><th>Supply</th><th>Type</th><th>Quantity</th><th>Recipient</th><th>Remarks</th></tr><?php foreach($obj->show_medicine_transactions() as $t): ?><tr><td><?= e($t['transaction_date']) ?></td><td><?= e($t['medicine_name']) ?></td><td><?= e($t['transaction_type']) ?></td><td><?= e($t['quantity']) ?></td><td><?= e(trim(($t['first_name']??'').' '.($t['last_name']??'')) ?: 'General use') ?></td><td><?= e($t['remarks']) ?></td></tr><?php endforeach; ?></table></div><?php endif; ?>
<?php require __DIR__.'/module_footer.php'; ?>
