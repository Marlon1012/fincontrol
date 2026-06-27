<?php
// FinControl — config.php
// ⚠️  EDITA ESTOS 4 VALORES CON TUS DATOS DE INFINITYFREE

define('DB_HOST', 'sql200.infinityfree.com');
define('DB_NAME', 'if0_42279668_fincontroll');
define('DB_USER', 'if0_42279668');
define('DB_PASS', 'hOpYObYoSLPns');

define('API_SECRET', 'fc_secret_2024_cambia_esto'); // Clave para tokens
define('SESSION_HOURS', 48); // Horas que dura la sesión
define('ALLOWED_ORIGIN', '*'); // Cambia por tu dominio cuando lo tengas

// ── Conexión PDO ──────────────────────────────
function getDB(){
    static $pdo=null;
    if($pdo===null){
        try{
            $dsn='mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4;port=3306';
            $pdo=new PDO($dsn,DB_USER,DB_PASS,[
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_TIMEOUT            => 10,
            ]);
        }catch(PDOException $e){
            http_response_code(500);
            die(json_encode(['error'=>'DB_ERROR','msg'=>$e->getMessage()]));
        }
    }
    return $pdo;
}

// ── Helpers ───────────────────────────────────
function jsonOk($data){
    http_response_code(200);
    echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}
function jsonErr($msg,$code=400){
    http_response_code($code);
    echo json_encode(['error'=>$msg],JSON_UNESCAPED_UNICODE);
    exit;
}
function generateToken(){
    return bin2hex(random_bytes(32));
}
function getToken(){
    // InfinityFree a veces bloquea headers Authorization, soportamos también cookie y POST param
    $h=function_exists('getallheaders')?getallheaders():[];
    $auth=$h['Authorization']??$h['authorization']??'';
    if(preg_match('/Bearer\s+(.+)/i',$auth,$m)) return trim($m[1]);
    // Fallback: query string ?token=xxx
    if(!empty($_GET['token'])) return trim($_GET['token']);
    // Fallback: cookie
    if(!empty($_COOKIE['fc_token'])) return trim($_COOKIE['fc_token']);
    return null;
}
function validateSession(){
    $token=getToken();
    if(!$token) jsonErr('No autenticado',401);
    $db=getDB();
    $st=$db->prepare('SELECT * FROM sesiones WHERE token=? AND expira_en>NOW()');
    $st->execute([$token]);
    $s=$st->fetch();
    if(!$s) jsonErr('Sesión expirada',401);
    return $s;
}

// ── CORS — Compatible con InfinityFree ────────
$origin=$_SERVER['HTTP_ORIGIN']??'*';
header('Access-Control-Allow-Origin: '.ALLOWED_ORIGIN);
header('Access-Control-Allow-Methods: GET,POST,OPTIONS');
header('Access-Control-Allow-Headers: Content-Type,Authorization,X-Requested-With');
header('Access-Control-Allow-Credentials: true');
header('Content-Type: application/json; charset=utf-8');

if($_SERVER['REQUEST_METHOD']==='OPTIONS'){
    http_response_code(200);exit;
}
