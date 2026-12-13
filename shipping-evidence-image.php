<?php
require_once __DIR__.'/config.php';
require_once __DIR__.'/shipping-evidence-helper.php';
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow, noarchive');
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$preview=isset($_GET['preview']) && $_GET['preview']==='1';
if($preview){adminAuthStartSession();if(!adminAuthSessionIsValid()){http_response_code(404);exit;}session_write_close();}
if(!$id){http_response_code(404);exit;}
try{
    $column=isset($_GET['thumb']) && $_GET['thumb']==='1'?'thumbnail_data':'image_data';
    $sql='SELECT i.'.$column.' FROM rer_shipping_image i JOIN rer_shipping_evidence e ON e.id=i.evidence_id WHERE i.id=?'.($preview?'':' AND e.is_published=1');
    $st=$connection->prepare($sql);$st->bind_param('i',$id);$st->execute();$st->bind_result($bytes);
    if(!$st->fetch()){http_response_code(404);exit;}
    header('Content-Type: image/jpeg');header('Content-Length: '.strlen($bytes));echo $bytes;
}catch(Throwable $e){http_response_code(404);}
