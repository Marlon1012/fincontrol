<?php
require_once 'config.php';
$token=getToken();
if($token){
    $db=getDB();
    $db->prepare('DELETE FROM sesiones WHERE token=?')->execute([$token]);
}
// Limpiar cookie
setcookie('fc_token','',time()-3600,'/');
jsonOk(['ok'=>true]);
