<?php
    $host = "localhost";
    $user = getenv("HEALTH_DB_USER") ?: "root";
    $pass = getenv("HEALTH_DB_PASSWORD") ?: "";
    $db = "barangay_health_db";
    $charset = "utf8mb4";

    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
	$attributes =[
		PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
		PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
		PDO::ATTR_EMULATE_PREPARES => false,
	];

	try{
		$pdo = new PDO($dsn,$user,$pass,$attributes);
	} 
	catch(PDOException $e){
		error_log($e->getMessage()); http_response_code(503); exit("Service temporarily unavailable. Please try again later.");
	} 
    if(session_status()===PHP_SESSION_ACTIVE && isset($_SESSION['ID'])) {
        $check=$pdo->prepare('SELECT role,status FROM users WHERE user_id=?');
        $check->execute([$_SESSION['ID']]); $account=$check->fetch();
        if(!$account || $account['status']!=='active' || $account['role']!==($_SESSION['ROLE']??'')) {
            $_SESSION=[]; session_destroy(); http_response_code(403); exit('Your session is no longer active. Please return to the login page.');
        }
    }
?>

