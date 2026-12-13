<?php
// Shared helpers; no direct rendering. Images are held in MySQL, not public files.
function rerShippingEsc($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function rerShippingStatuses(){ return ['documented'=>'Envío documentado','received'=>'Recepción confirmada','coordinated'=>'Entrega coordinada']; }
function rerShippingCarriers(){ return ['Servientrega','Entrega directa o coordinada']; }
function rerShippingReady($db){
    try {
        foreach (explode(';', "CREATE TABLE IF NOT EXISTS rer_shipping_evidence (\n id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,\n city VARCHAR(100) NOT NULL DEFAULT '',\n carrier VARCHAR(40) NOT NULL DEFAULT 'Servientrega',\n shipping_date DATE NULL,\n status VARCHAR(32) NOT NULL DEFAULT 'documented',\n description VARCHAR(500) NOT NULL DEFAULT '',\n is_published TINYINT(1) NOT NULL DEFAULT 0,\n is_featured TINYINT(1) NOT NULL DEFAULT 0,\n display_order INT NOT NULL DEFAULT 0,\n created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,\n updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,\n INDEX idx_shipping_public (is_published,display_order,id)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;\nCREATE TABLE IF NOT EXISTS rer_shipping_image (\n id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,\n evidence_id INT UNSIGNED NOT NULL,\n image_data MEDIUMBLOB NOT NULL,\n thumbnail_data MEDIUMBLOB NOT NULL,\n display_order INT NOT NULL DEFAULT 0,\n CONSTRAINT fk_rer_shipping_image FOREIGN KEY (evidence_id) REFERENCES rer_shipping_evidence(id) ON DELETE CASCADE,\n INDEX idx_rer_shipping_image (evidence_id,display_order,id)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;\n") as $sql){
            if(trim($sql)!=='' && !$db->query($sql)) return false;
        }
        return true;
    } catch (Throwable $e) { error_log('Shipping evidence schema unavailable'); return false; }
}
function rerShippingRows($db,$public=true){
    $where=$public?' WHERE e.is_published=1':'';
    try {
        $result=$db->query('SELECT e.*, i.id AS image_id FROM rer_shipping_evidence e LEFT JOIN rer_shipping_image i ON i.evidence_id=e.id'.$where.' ORDER BY e.display_order ASC,e.id DESC,i.display_order ASC,i.id ASC');
        if(!$result) return [];
        $items=[];
        while($r=$result->fetch_assoc()){
            $id=(int)$r['id'];
            if(!isset($items[$id])){$items[$id]=$r;$items[$id]['images']=[];}
            if($r['image_id']!==null) $items[$id]['images'][]=(int)$r['image_id'];
        }
        return array_values($items);
    } catch(Throwable $e){error_log('Shipping evidence list unavailable');return [];}
}
function rerShippingImageUrl($base,$id,$thumb=false,$preview=false){
    return $base.'shipping-evidence-image.php?id='.(int)$id.($thumb?'&thumb=1':'').($preview?'&preview=1':'');
}
function rerShippingEncode($im,$max,$quality){
    $w=imagesx($im);$h=imagesy($im);$scale=min(1,$max/max($w,$h));
    $out=imagecreatetruecolor(max(1,(int)round($w*$scale)),max(1,(int)round($h*$scale)));
    if(!$out)throw new RuntimeException('No se pudo procesar la imagen.');
    imagefill($out,0,0,imagecolorallocate($out,255,255,255));
    imagecopyresampled($out,$im,0,0,0,0,imagesx($out),imagesy($out),$w,$h);
    ob_start(); imagejpeg($out,null,$quality); $data=ob_get_clean(); imagedestroy($out);
    if(!$data || strlen($data)>2500000)throw new RuntimeException('Imagen demasiado grande.');
    return $data;
}
function rerShippingReadUploads($files){
    $out=[];
    if(!isset($files['error']) || !is_array($files['error']))return $out;
    if(count($files['error'])>10)throw new RuntimeException('Máximo 10 imágenes por operación.');
    foreach($files['error'] as $i=>$err){
        if($err===UPLOAD_ERR_NO_FILE)continue;
        $tmp=$files['tmp_name'][$i]??'';
        if($err!==UPLOAD_ERR_OK || !is_uploaded_file($tmp) || filesize($tmp)>8000000)throw new RuntimeException('Archivo no válido o superior a 8 MB.');
        $info=@getimagesize($tmp);
        if(!$info || !in_array($info[2],[IMAGETYPE_PNG,IMAGETYPE_JPEG,IMAGETYPE_WEBP],true) || $info[0]*$info[1]>12000000 || max($info[0],$info[1])>6000)throw new RuntimeException('Usa PNG, JPEG o WebP de hasta 12 megapíxeles.');
        if(!function_exists('imagecreatefromstring'))throw new RuntimeException('El servidor requiere GD.');
        $im=@imagecreatefromstring(file_get_contents($tmp));
        if(!$im)throw new RuntimeException('No se pudo decodificar la imagen.');
        try{$out[]=[rerShippingEncode($im,2400,92),rerShippingEncode($im,650,82)];}
        finally{imagedestroy($im);}
    }
    return $out;
}
