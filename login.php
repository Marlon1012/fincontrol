<?php
// FinControl — login.php
// POST /api/login.php
// Body JSON: {"usuario":"admin","clave":"admin123"}

require_once 'config.php';

if($_SERVER['REQUEST_METHOD']!=='POST') jsonErr('Método no permitido',405);

$body=json_decode(file_get_contents('php://input'),true);
$usuario=trim($body['usuario']??'');
$clave=trim($body['clave']??'');

if(!$usuario||!$clave) jsonErr('Usuario y clave requeridos',400);

$db=getDB();

// Limpiar sesiones expiradas
try{ $db->exec('DELETE FROM sesiones WHERE expira_en<NOW()'); }catch(Exception $e){}

// Cargar datos del sistema
$st=$db->prepare('SELECT datos_json FROM datos WHERE usuario=?');
$st->execute(['__system__']);
$row=$st->fetch();

$esAdmin=false;
$grupoId=null;
$perms=[];
$nombre='';

if($row){
    $sys=json_decode($row['datos_json'],true);
    $creds=$sys['creds']??['user'=>'admin','pass'=>'admin123'];

    if($usuario===$creds['user']&&$clave===$creds['pass']){
        $esAdmin=true;
        $nombre=$usuario;
    } else {
        // Buscar sub-usuario
        $found=null;
        foreach($sys['subUsers']??[] as $su){
            if($su['user']===$usuario&&$su['pass']===$clave&&($su['activo']??true)){
                $found=$su; break;
            }
        }
        if(!$found){
            // Log intento fallido
            try{$db->prepare('INSERT INTO logs(usuario,accion,ip)VALUES(?,?,?)')->execute([$usuario,'login_fallido',$_SERVER['REMOTE_ADDR']??'']);}catch(Exception $e){}
            jsonErr('Usuario o contraseña incorrectos',401);
        }
        $grupoId=$found['grupoId']??null;
        $perms=$found['perms']??[];
        $nombre=$found['nombre']??$usuario;
    }
} else {
    // Primera vez — solo admin por defecto
    if($usuario==='admin'&&$clave==='admin123'){
        $esAdmin=true;
        $nombre='admin';
        $inicial=json_encode([
            'clientes'=>[],'grupos'=>[],'prestamos'=>[],'pagos'=>[],
            'facturas'=>[],'config'=>[],'subUsers'=>[],
            'creds'=>['user'=>'admin','pass'=>'admin123']
        ],JSON_UNESCAPED_UNICODE);
        $db->prepare('INSERT INTO datos(usuario,datos_json)VALUES(?,?)')->execute(['__system__',$inicial]);
    } else {
        jsonErr('Usuario o contraseña incorrectos',401);
    }
}

// Crear token
$token=generateToken();
$expira=date('Y-m-d H:i:s',strtotime('+'.SESSION_HOURS.' hours'));
$db->prepare('INSERT INTO sesiones(token,usuario,es_admin,grupo_id,perms_json,expira_en)VALUES(?,?,?,?,?,?)')
   ->execute([$token,$usuario,$esAdmin?1:0,$grupoId,json_encode($perms),$expira]);

// Log acceso ok
try{$db->prepare('INSERT INTO logs(usuario,accion,ip)VALUES(?,?,?)')->execute([$usuario,'login_ok',$_SERVER['REMOTE_ADDR']??'']);}catch(Exception $e){}

// En InfinityFree también seteamos cookie como fallback
setcookie('fc_token',$token,strtotime($expira),'/','',$_SERVER['HTTPS']??false,true);

jsonOk([
    'ok'=>true,
    'token'=>$token,
    'usuario'=>$usuario,
    'nombre'=>$nombre,
    'esAdmin'=>$esAdmin,
    'grupoId'=>$grupoId,
    'perms'=>$perms,
    'expira'=>$expira
]);
