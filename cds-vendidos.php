<?php
require_once __DIR__.'/config.php';
require_once __DIR__.'/seo.php';
require_once __DIR__.'/store-sold-showcase-helper.php';
$storeBaseUrl=seoUrl();
$page=max(1,min(10000,(int)($_GET['page']??1)));
$rows=rerSoldRows($connection,$tableposts,$tableartists,25,($page-1)*24);
$hasNext=count($rows)>24;$rows=array_slice($rows,0,24);
$archiveUrl=seoUrl('cds-vendidos');
$canonical=$archiveUrl.($page>1?'?page='.$page:'');
header('Cache-Control: no-store, max-age=0');
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>CDs vendidos | Reggaeton El Real</title>
<meta name="description" content="Archivo de CDs físicos vendidos por Reggaeton El Real. Descubre los discos que ya encontraron un nuevo dueño.">
<meta name="robots" content="<?=rerSoldEsc(seoPublicRobots())?>">
<link rel="canonical" href="<?=rerSoldEsc($canonical)?>">
<link rel="icon" href="<?=rerSoldEsc(seoPublicFaviconUrl())?>" type="image/png">
<?php foreach(['store.css?v=3','store-branding.css?v=1','store-footer.css?v=1','store-mobile.css?v=5','store-sold-showcase.css?v=1'] as $css):?>
<link rel="stylesheet" href="<?=rerSoldEsc($storeBaseUrl.$css)?>" <?=$css==='store-mobile.css?v=5'?'media="(max-width: 760px)"':''?>>
<?php endforeach;?>
</head><body>
<header class="site-header"><div class="page-shell site-header__main">
<a class="brand brand--official" href="<?=rerSoldEsc($storeBaseUrl)?>" aria-label="Reggaeton El Real, inicio"><img class="brand__official-logo brand__official-logo--desktop" src="<?=rerSoldEsc($storeBaseUrl.'images/branding/originals/reggaeton-el-real-logo-horizontal-black.png')?>" alt="Reggaeton El Real"><img class="brand__official-logo brand__official-logo--mobile" src="<?=rerSoldEsc($storeBaseUrl.'images/branding/originals/reggaeton-el-real-isotipo.png')?>" alt="Reggaeton El Real"></a>
<nav class="main-nav" aria-label="Navegación principal"><a href="<?=rerSoldEsc($storeBaseUrl.'#catalogo')?>">TIENDA</a><a href="<?=rerSoldEsc($archiveUrl)?>" aria-current="page">CDs VENDIDOS</a></nav>
<div class="header-actions"><a class="rer-sold-return" data-sold-action="browse_available" href="<?=rerSoldEsc($storeBaseUrl.'#catalogo')?>">← Volver a la tienda</a></div>
</div></header>
<main class="page-shell rer-sold-archive"><section class="rer-sold-showcase" aria-labelledby="rer-sold-archive-title">
<p class="rer-sold-eyebrow">ARCHIVO DE COLECCIONISTAS</p><h1 id="rer-sold-archive-title">SE FUERON.</h1><p class="rer-sold-subtitle">Y quizás no vuelvan.</p><p class="rer-sold-description">CDs vendidos de nuestro catálogo.</p>
<?php if($rows):?><div class="rer-sold-grid"><?php rerSoldCards($rows,$storeBaseUrl);?></div><?php else:?><p>No hay discos vendidos para mostrar en esta página.</p><?php endif;?>
<?php if($page>1||$hasNext):?><nav class="rer-sold-pagination" aria-label="Páginas de vendidos">
<?php if($page>1):?><a href="<?=rerSoldEsc($archiveUrl.($page>2?'?page='.($page-1):''))?>">← Anterior</a><?php endif;?><span>Página <?=$page?></span><?php if($hasNext&&$page<10000):?><a href="<?=rerSoldEsc($archiveUrl.'?page='.($page+1))?>">Siguiente →</a><?php endif;?></nav><?php endif;?>
<div class="rer-sold-actions"><h2>No dejes escapar el tuyo.</h2><a class="rer-sold-primary" data-sold-action="browse_available" href="<?=rerSoldEsc($storeBaseUrl.'#catalogo')?>">Ver CDs disponibles <span aria-hidden="true">→</span></a></div>
</section></main><?php require __DIR__.'/store-footer.php';?></body></html>
