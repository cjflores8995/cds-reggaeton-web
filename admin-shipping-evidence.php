<?php
require_once __DIR__.'/config.php';
require_once __DIR__.'/shipping-evidence-helper.php';
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Cache-Control: no-store');
if(session_status()!==PHP_SESSION_ACTIVE)adminAuthStartSession();
if(!adminAuthSessionIsValid()){header('Location: '.$baseurl.'admin.php');exit;}
require_once __DIR__.'/database/seeds/rer-shipping-seed.php';
$seedReady=rerShippingSeedInitial($connection);
$ready=rerShippingReady($connection);
$error='';$labels=rerShippingStatuses();$carriers=rerShippingCarriers();
if($_SERVER['REQUEST_METHOD']==='POST' && $ready){
    if(!adminAuthCsrfIsValid($_POST['admin_csrf']??'')){http_response_code(403);exit('Token inválido.');}
    $inTransaction=false;
    try{
        $id=max(0,(int)($_POST['id']??0));
        $city=trim((string)($_POST['city']??''));$carrier=(string)($_POST['carrier']??'Servientrega');
        $status=(string)($_POST['status']??'documented');$description=trim((string)($_POST['description']??''));
        $date=trim((string)($_POST['shipping_date']??''));$date=$date===''?null:$date;
        $published=isset($_POST['is_published'])?1:0;$featured=isset($_POST['is_featured'])?1:0;
        $order=(int)($_POST['display_order']??0);
        if(strlen($city)>100||strlen($description)>500||!in_array($carrier,$carriers,true)||!isset($labels[$status]))throw new RuntimeException('Datos no válidos.');
        if($date!==null&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)||!checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4))))throw new RuntimeException('Fecha no válida.');
        if($status==='coordinated'&&$carrier==='Servientrega')throw new RuntimeException('Selecciona entrega coordinada como transportista.');
        $uploads=rerShippingReadUploads($_FILES['images']??[]);
        if($id===0&&$published)throw new RuntimeException('Guarda primero la evidencia oculta, revisa las imágenes y luego publícala.');
        $connection->begin_transaction();$inTransaction=true;
        if($id>0){
            $st=$connection->prepare('SELECT is_published FROM rer_shipping_evidence WHERE id=? FOR UPDATE');
            $st->bind_param('i',$id);
            if(!$st->execute())throw new RuntimeException('No se pudo consultar la evidencia.');
            $st->store_result();
            if($st->num_rows!==1){$st->close();throw new RuntimeException('Evidencia inexistente.');}
            $st->bind_result($wasPublished);
            $st->fetch();$st->close();
            // Reconfirm only when transitioning from hidden to public; metadata edits
            // do not expose new images. New uploads still require hidden review below.
            if($published && !(int)$wasPublished && !isset($_POST['privacy_reviewed'])){
                throw new RuntimeException('Confirma anonimización y autorización antes de publicar.');
            }
            $st=$connection->prepare('UPDATE rer_shipping_evidence SET city=?,carrier=?,shipping_date=?,status=?,description=?,is_published=?,is_featured=?,display_order=? WHERE id=?');
            $st->bind_param('sssssiiii',$city,$carrier,$date,$status,$description,$published,$featured,$order,$id);if(!$st->execute())throw new RuntimeException('No se pudo actualizar la evidencia.');$st->close();
        }else{
            $st=$connection->prepare('INSERT INTO rer_shipping_evidence(city,carrier,shipping_date,status,description,is_published,is_featured,display_order) VALUES(?,?,?,?,?,?,?,?)');
            $st->bind_param('sssssiii',$city,$carrier,$date,$status,$description,$published,$featured,$order);$st->execute();$id=$connection->insert_id;$st->close();
        }
        if(isset($_POST['remove_images'])&&is_array($_POST['remove_images'])){
            $st=$connection->prepare('DELETE FROM rer_shipping_image WHERE evidence_id=? AND id=?');
            foreach($_POST['remove_images'] as $v){$img=(int)$v;$st->bind_param('ii',$id,$img);$st->execute();}$st->close();
        }
        $st=$connection->prepare('SELECT COALESCE(MAX(display_order),0),COUNT(*) FROM rer_shipping_image WHERE evidence_id=?');$st->bind_param('i',$id);$st->execute();$st->bind_result($position,$count);$st->fetch();$st->close();
        if($published&&((int)$count+count($uploads))===0)throw new RuntimeException('Añade al menos una imagen antes de publicar.');
        if($count+count($uploads)>30)throw new RuntimeException('Máximo 30 imágenes por evidencia.');
        if($published&&count($uploads)>0)throw new RuntimeException('Guarda las imágenes nuevas con la evidencia oculta y revísalas antes de publicar.');
        $st=$connection->prepare('INSERT INTO rer_shipping_image(evidence_id,image_data,thumbnail_data,display_order) VALUES(?,?,?,?)');
        foreach($uploads as $data){$position++;$full=$data[0];$thumb=$data[1];$st->bind_param('issi',$id,$full,$thumb,$position);$st->execute();}
        $st->close();if(!$connection->commit())throw new RuntimeException('No se pudo confirmar el guardado.');$inTransaction=false;
        header('Location: '.$baseurl.'admin-shipping-evidence.php?edit='.$id.'&saved=1');exit;
    }catch(Throwable $ex){if($inTransaction)$connection->rollback();$error=$ex instanceof mysqli_sql_exception?'No se pudo guardar la evidencia.':($ex instanceof RuntimeException?$ex->getMessage():'No se pudo guardar la evidencia.');error_log('Shipping evidence save failed');}
}
$items=$ready?rerShippingRows($connection,false):[];
$edit=max(0,(int)($_GET['edit']??0));$r=['id'=>0,'city'=>'','carrier'=>'Servientrega','shipping_date'=>'','status'=>'documented','description'=>'','is_published'=>0,'is_featured'=>0,'display_order'=>0,'images'=>[]];
foreach($items as $item){if((int)$item['id']===$edit){$r=$item;break;}}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Envíos seguros | Administración</title>
<link rel="stylesheet" href="<?=rerShippingEsc($baseurl.'assets/css/font-awesome.css')?>"><link rel="stylesheet" href="<?=rerShippingEsc($baseurl.'admin-modern.css?v=16')?>"><link rel="stylesheet" href="<?=rerShippingEsc($baseurl.'shipping-evidence.css?v=2')?>"></head>
<body><div class="admin-page-shell"><?php $adminActiveSection='shipping-evidence';require __DIR__.'/admin-menu.php';?><main class="admin-page-content">
<h1>Envíos seguros</h1><p>Administra únicamente capturas originales anonimizadas. Agrupa imágenes de un mismo envío. Los agradecimientos por la guía no prueban la recepción.</p>
<?php if(!$ready):?><p role="alert">No se pudo preparar el módulo. Revisa la conexión y los permisos de MySQL.</p><?php else:?>
<?php if($error!==''):?><p role="alert"><?=rerShippingEsc($error)?></p><?php endif;?><?php if(isset($_GET['saved'])):?><p role="status">Evidencia guardada.</p><?php endif;?>
<a class="admin-modern-button secondary" href="<?=rerShippingEsc($baseurl.'admin-shipping-evidence.php')?>">Nueva evidencia</a> <a href="<?=rerShippingEsc($baseurl.'envios-seguros')?>">Ver galería pública</a>
<h2><?=$r['id']?'Editar evidencia':'Crear evidencia'?></h2><form class="rer-admin-shipping-form" method="post" enctype="multipart/form-data">
<input type="hidden" name="admin_csrf" value="<?=rerShippingEsc(adminAuthCsrfToken())?>"><input type="hidden" name="id" value="<?=(int)$r['id']?>">
<label>Ciudad (opcional)<input name="city" maxlength="100" value="<?=rerShippingEsc($r['city'])?>"></label>
<label>Transportista<select name="carrier"><?php foreach($carriers as $v):?><option <?=$v===$r['carrier']?'selected':''?>><?=rerShippingEsc($v)?></option><?php endforeach;?></select></label>
<label>Fecha de envío (opcional)<input type="date" name="shipping_date" value="<?=rerShippingEsc($r['shipping_date'])?>"></label>
<label>Estado<select name="status"><?php foreach($labels as $k=>$v):?><option value="<?=rerShippingEsc($k)?>" <?=$k===$r['status']?'selected':''?>><?=rerShippingEsc($v)?></option><?php endforeach;?></select></label>
<label>Descripción (opcional)<textarea name="description" maxlength="500" rows="3"><?=rerShippingEsc($r['description'])?></textarea></label>
<label>Orden de visualización<input type="number" name="display_order" value="<?=(int)$r['display_order']?>"></label>
<?php if($r['images']):?><div class="rer-admin-shipping-images"><?php foreach($r['images'] as $i):?><div><a href="<?=rerShippingEsc(rerShippingImageUrl($baseurl,$i,false,true))?>" target="_blank" rel="noopener"><img alt="Previsualizar evidencia" src="<?=rerShippingEsc(rerShippingImageUrl($baseurl,$i,true,true))?>"></a><label><span><input type="checkbox" name="remove_images[]" value="<?=$i?>"> Eliminar al guardar</span></label></div><?php endforeach;?></div><?php endif;?>
<p class="admin-muted">Puedes editar la ciudad y los demás datos de una evidencia publicada sin volver a confirmar su anonimización. Para agregar imágenes nuevas, desmarca «Publicada», guarda y revisa las capturas; después puedes publicar. Para eliminar una imagen marca «Eliminar al guardar» y guarda los cambios. Si eliminas la última imagen, desmarca «Publicada».</p>
<label>Agregar imágenes anonimizadas (máx. 10 por operación, 8 MB cada una)<input type="file" name="images[]" multiple accept="image/png,image/jpeg,image/webp"></label>
<label><span><input type="checkbox" name="is_featured" <?=$r['is_featured']?'checked':''?>> Destacada</span></label>
<?php if($r['id']):?><label><span><input type="checkbox" name="privacy_reviewed"> Confirmo anonimización y autorización (solo necesario al publicar una evidencia oculta).</span></label><label><span><input type="checkbox" name="is_published" <?=$r['is_published']?'checked':''?>> Publicada</span></label><?php else:?><p>Los registros nuevos se guardan ocultos.</p><?php endif;?>
<button class="admin-modern-button" type="submit">Guardar evidencia</button></form>
<h2>Historial de evidencias</h2><?php foreach($items as $item):?><article class="rer-admin-shipping-item"><strong><?=rerShippingEsc($item['city']?:'Sin ciudad')?></strong> · <?=rerShippingEsc($labels[$item['status']]??'')?> · <?=$item['is_published']?'Publicada':'Oculta'?> · <?=count($item['images'])?> imágenes<br><a href="<?=rerShippingEsc($baseurl.'admin-shipping-evidence.php?edit='.(int)$item['id'])?>">Editar / previsualizar</a></article><?php endforeach;?>
<?php if(!$items):?><p>No hay evidencias registradas.</p><?php endif;endif;?></main></div></body></html>
