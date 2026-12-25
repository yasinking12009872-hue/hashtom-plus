<?php
declare(strict_types=1);
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax']);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function out(int $status, array $data): never { http_response_code($status); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }
function input(): array { $d=json_decode(file_get_contents('php://input'),true); return is_array($d)?$d:[]; }
function db(): PDO {
 static $pdo=null; if($pdo instanceof PDO) return $pdo;
 $host=getenv('DB_HOST') ?: ''; $name=getenv('DB_NAME') ?: ''; $user=getenv('DB_USERNAME') ?: ''; $pass=getenv('DB_PASSWORD') ?: ''; $port=getenv('DB_PORT') ?: '3306';
 if(!$host||!$name||!$user) out(503,['ok'=>false,'message'=>'اتصال پایگاه داده هنوز از طرف میزبان تنظیم نشده است.']);
 $pdo=new PDO("mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
 $pdo->exec("CREATE TABLE IF NOT EXISTS users (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, first_name VARCHAR(60) NOT NULL, last_name VARCHAR(60) NOT NULL, username VARCHAR(30) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
 $pdo->exec("CREATE TABLE IF NOT EXISTS step_files (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, title VARCHAR(180) NOT NULL, subject VARCHAR(80) NOT NULL, chapter VARCHAR(180) NOT NULL, page_info VARCHAR(180) NULL, file_name VARCHAR(255) NOT NULL, stored_name VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
 return $pdo;
}
function public_user(array $u): array { return ['id'=>(int)$u['id'],'first_name'=>$u['first_name'],'last_name'=>$u['last_name'],'username'=>$u['username']]; }
$action=$_GET['action'] ?? ''; $data=input();
try {
 if($action==='steps') { $rows=db()->query('SELECT id,title,subject,chapter,page_info,created_at FROM step_files ORDER BY created_at DESC')->fetchAll(); out(200,['ok'=>true,'files'=>$rows]); }
 if($action==='me') { if(empty($_SESSION['uid'])) out(200,['ok'=>true,'user'=>null]); $q=db()->prepare('SELECT id,first_name,last_name,username FROM users WHERE id=?');$q->execute([$_SESSION['uid']]);$u=$q->fetch(); if(!$u){session_destroy();out(200,['ok'=>true,'user'=>null]);} out(200,['ok'=>true,'user'=>public_user($u)]); }
 if($action==='register') {
  $first=trim((string)($data['first_name']??''));$last=trim((string)($data['last_name']??''));$username=trim((string)($data['username']??''));$password=(string)($data['password']??'');
  if($first===''||$last===''||!preg_match('/^[a-zA-Z0-9_.-]{3,30}$/',$username)||strlen($password)<8) out(422,['ok'=>false,'message'=>'نام و نام خانوادگی را وارد کن؛ نام کاربری باید ۳ تا ۳۰ حرف انگلیسی/عدد باشد و رمز حداقل ۸ حرف.']);
  $pdo=db();$q=$pdo->prepare('INSERT INTO users(first_name,last_name,username,password_hash) VALUES(?,?,?,?)');
  try{$q->execute([$first,$last,$username,password_hash($password,PASSWORD_DEFAULT)]);}catch(PDOException $e){if($e->getCode()==='23000')out(409,['ok'=>false,'message'=>'این نام کاربری قبلاً گرفته شده. یکی دیگه انتخاب کن.']);throw $e;}
  session_regenerate_id(true);$_SESSION['uid']=(int)$pdo->lastInsertId();$u=['id'=>$_SESSION['uid'],'first_name'=>$first,'last_name'=>$last,'username'=>$username];out(201,['ok'=>true,'user'=>public_user($u)]);
 }
 if($action==='login') {
  $username=trim((string)($data['username']??''));$password=(string)($data['password']??'');$q=db()->prepare('SELECT id,first_name,last_name,username,password_hash FROM users WHERE username=?');$q->execute([$username]);$u=$q->fetch();
  if(!$u||!password_verify($password,$u['password_hash']))out(401,['ok'=>false,'message'=>'نام کاربری یا رمز عبور اشتباه است.']);
  session_regenerate_id(true);$_SESSION['uid']=(int)$u['id'];out(200,['ok'=>true,'user'=>public_user($u)]);
 }
 if($action==='logout') { $_SESSION=[];if(ini_get('session.use_cookies')){$p=session_get_cookie_params();setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']);}session_destroy();out(200,['ok'=>true]); }
 out(404,['ok'=>false,'message'=>'درخواست نامعتبر است.']);
} catch(Throwable $e) { error_log((string)$e);out(500,['ok'=>false,'message'=>'خطای سرور رخ داد. تنظیمات PHP و پایگاه داده باید بررسی شود.']); }
