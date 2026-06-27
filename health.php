<?php
require_once 'config.php';
$s=['api'=>'ok','db'=>'error','php'=>PHP_VERSION,'time'=>date('Y-m-d H:i:s')];
try{
    $db=getDB();
    $db->query('SELECT 1');
    $s['db']='ok';
    $s['datos']=(bool)$db->query('SELECT COUNT(*) FROM datos WHERE usuario="__system__"')->fetchColumn();
    $s['sesiones_activas']=(int)$db->query('SELECT COUNT(*) FROM sesiones WHERE expira_en>NOW()')->fetchColumn();
}catch(Exception $e){$s['db_error']=$e->getMessage();}
http_response_code($s['db']==='ok'?200:500);
echo json_encode($s,JSON_PRETTY_PRINT);
