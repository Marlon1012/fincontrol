<?php
// FinControl — datos.php
// GET  → cargar datos
// POST → guardar datos

require_once 'config.php';

$session=validateSession();
$usuario=$session['usuario'];
$esAdmin=(bool)$session['es_admin'];
$grupoId=$session['grupo_id']??null;
$perms=json_decode($session['perms_json']??'{}',true);

$db=getDB();

// ── GET: Cargar datos ─────────────────────────
if($_SERVER['REQUEST_METHOD']==='GET'){
    $st=$db->prepare('SELECT datos_json,actualizado_en FROM datos WHERE usuario=?');
    $st->execute(['__system__']);
    $row=$st->fetch();

    if(!$row) jsonOk(['datos'=>null,'actualizado_en'=>null]);

    $datos=json_decode($row['datos_json'],true);

    if(!$esAdmin){
        // Filtrar por grupo del sub-usuario
        if(!($perms['ver']??false)) jsonErr('Sin permiso',403);

        $datos['clientes']=array_values(array_filter($datos['clientes']??[],fn($c)=>($c['grupoId']??null)===$grupoId));
        $cids=array_column($datos['clientes'],'id');
        $datos['prestamos']=array_values(array_filter($datos['prestamos']??[],fn($p)=>($p['grupoId']??null)===$grupoId||in_array($p['clienteId']??'',$cids)));
        $pids=array_column($datos['prestamos'],'id');
        $datos['pagos']=array_values(array_filter($datos['pagos']??[],fn($p)=>in_array($p['prestamoId']??'',$pids)));
        $datos['facturas']=($perms['facturas']??false)?array_values(array_filter($datos['facturas']??[],fn($f)=>in_array($f['prestamoId']??'',$pids))):[];
        $datos['grupos']=array_values(array_filter($datos['grupos']??[],fn($g)=>$g['id']===$grupoId));
        unset($datos['subUsers'],$datos['creds']);
        $datos['config']=['nombre'=>$datos['config']['nombre']??'','invname'=>$datos['config']['invname']??'FinControl','moneda'=>$datos['config']['moneda']??'$'];
    } else {
        unset($datos['creds']);
    }

    jsonOk(['datos'=>$datos,'actualizado_en'=>$row['actualizado_en']]);
}

// ── POST: Guardar datos ───────────────────────
if($_SERVER['REQUEST_METHOD']==='POST'){
    $body=json_decode(file_get_contents('php://input'),true);
    if(!$body||!isset($body['clientes'])) jsonErr('Datos inválidos',400);

    if(!$esAdmin){
        // Sub-usuario: merge parcial
        $st=$db->prepare('SELECT datos_json FROM datos WHERE usuario=?');
        $st->execute(['__system__']);
        $row=$st->fetch();
        $actual=$row?json_decode($row['datos_json'],true):[];

        if($perms['pagar']??false){
            $pids_grupo=array_column(array_filter($actual['prestamos']??[],fn($p)=>($p['grupoId']??null)===$grupoId),'id');
            $actual['pagos']=array_values(array_filter($actual['pagos']??[],fn($p)=>!in_array($p['prestamoId']??'',$pids_grupo)));
            foreach($body['pagos']??[] as $pg){ if(in_array($pg['prestamoId']??'',$pids_grupo)) $actual['pagos'][]=$pg; }
            // Actualizar estado préstamos
            foreach($body['prestamos']??[] as $np){
                if(($np['grupoId']??null)===$grupoId){
                    foreach($actual['prestamos'] as &$ep){ if($ep['id']===$np['id']){$ep['estado']=$np['estado'];break;} }
                }
            }
        }
        if($perms['facturas']??false){
            $pids_grupo=array_column(array_filter($actual['prestamos']??[],fn($p)=>($p['grupoId']??null)===$grupoId),'id');
            $actual['facturas']=array_values(array_filter($actual['facturas']??[],fn($f)=>!in_array($f['prestamoId']??'',$pids_grupo)));
            foreach($body['facturas']??[] as $f){ if(in_array($f['prestamoId']??'',$pids_grupo)) $actual['facturas'][]=$f; }
        }
        if($perms['clientes']??false){
            $actual['clientes']=array_values(array_filter($actual['clientes']??[],fn($c)=>($c['grupoId']??null)!==$grupoId));
            foreach(array_filter($body['clientes']??[],fn($c)=>($c['grupoId']??null)===$grupoId) as $c) $actual['clientes'][]=$c;
        }
        if($perms['prestamos']??false){
            $actual['prestamos']=array_values(array_filter($actual['prestamos']??[],fn($p)=>($p['grupoId']??null)!==$grupoId));
            foreach(array_filter($body['prestamos']??[],fn($p)=>($p['grupoId']??null)===$grupoId) as $p) $actual['prestamos'][]=$p;
        }

        $json=json_encode($actual,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        $db->prepare('UPDATE datos SET datos_json=? WHERE usuario=?')->execute([$json,'__system__']);
        jsonOk(['ok'=>true,'parcial'=>true]);
    }

    // Admin: guardar todo
    $st=$db->prepare('SELECT datos_json FROM datos WHERE usuario=?');
    $st->execute(['__system__']);
    $row=$st->fetch();
    $actual=$row?json_decode($row['datos_json'],true):[];

    // Preservar creds si vienen
    if(isset($body['creds'])) $actual['creds']=$body['creds'];
    $guardar=array_merge($actual,$body);

    $json=json_encode($guardar,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    $st=$db->prepare('INSERT INTO datos(usuario,datos_json)VALUES(?,?) ON DUPLICATE KEY UPDATE datos_json=?');
    $st->execute(['__system__',$json,$json]);

    jsonOk(['ok'=>true]);
}

jsonErr('Método no permitido',405);
