<?php
require_once __DIR__.'/config.php';
require_once __DIR__.'/seo.php';
require_once __DIR__.'/shipping-evidence-helper.php';
require_once __DIR__.'/database/seeds/rer-shipping-seed.php';
$seedReady=rerShippingSeedInitial($connection);
$storeBaseUrl=seoUrl(); $items=rerShippingRows($connection); $cities=[];
foreach($items as $r){if($r['images'])$cities[$r['city']]=true;}
ksort($cities); $labels=rerShippingStatuses();
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Envíos seguros | Reggaeton El Real</title>
<meta name="description" content="Evidencias reales de envíos de CDs por Servientrega y comunicaciones con compradores de Reggaeton El Real en Ecuador.">
<meta name="robots" content="<?=rerShippingEsc(seoPublicRobots())?>">
<link rel="canonical" href="<?=rerShippingEsc(seoUrl('envios-seguros'))?>">
<link rel="icon" href="<?=rerShippingEsc(seoPublicFaviconUrl())?>" type="image/png">
<?php foreach(['store.css?v=3','store-branding.css?v=1','store-footer.css?v=1','store-mobile.css?v=5','shipping-evidence.css?v=5'] as $css): ?>
<link rel="stylesheet" href="<?=rerShippingEsc($storeBaseUrl.$css)?>" <?=$css==='store-mobile.css?v=5'?'media="(max-width: 760px)"':''?>>
<?php endforeach; ?>
<script src="<?=rerShippingEsc($storeBaseUrl.'shipping-evidence.js?v=1')?>" defer></script></head><body>
<header class="site-header"><div class="page-shell site-header__main">
<a class="brand brand--official" href="<?=rerShippingEsc($storeBaseUrl)?>" aria-label="Reggaeton El Real, inicio"><img class="brand__official-logo brand__official-logo--desktop" src="<?=rerShippingEsc($storeBaseUrl.'images/branding/originals/reggaeton-el-real-logo-horizontal-black.png')?>" alt="Reggaeton El Real"><img class="brand__official-logo brand__official-logo--mobile" src="<?=rerShippingEsc($storeBaseUrl.'images/branding/originals/reggaeton-el-real-isotipo.png')?>" alt="Reggaeton El Real"></a>
<nav class="main-nav" aria-label="Navegación principal"><a href="<?=rerShippingEsc($storeBaseUrl.'#catalogo')?>">TIENDA</a><a href="<?=rerShippingEsc(seoUrl('envios-seguros'))?>" aria-current="page">ENVÍOS SEGUROS</a></nav>
<div class="header-actions"><a class="rer-shipping-return" href="<?=rerShippingEsc($storeBaseUrl.'#catalogo')?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m12 19-7-7 7-7M5 12h14"/></svg><span>Volver a la tienda</span></a></div>
</div></header>
<main class="page-shell rer-shipping-page">
<header class="rer-shipping-intro"><p class="eyebrow">ENVÍOS SEGUROS</p><h1>Compra con confianza</h1><p>Realizamos envíos de CDs a todo Ecuador mediante Servientrega. Conoce las evidencias reales de nuestros envíos y conversaciones con compradores.</p>
<div class="rer-shipping-benefits"><div class="rer-shipping-benefit"><span class="rer-shipping-benefit-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M1 5h14v13H1zM15 9h4l4 4v5h-8"/><circle cx="5.5" cy="18.5" r="2.5" fill="#f2f2f2"/><circle cx="18.5" cy="18.5" r="2.5" fill="#f2f2f2"/></svg></span><strong>Cobertura nacional</strong></div><div class="rer-shipping-benefit"><span class="rer-shipping-benefit-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 15l3 3 5-6"/></svg></span><strong>Comprobantes reales</strong></div><div class="rer-shipping-benefit"><span class="rer-shipping-benefit-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H4l1.5-4A8.5 8.5 0 1 1 21 11.5Z"/><path d="M8 11h8M8 14h5"/></svg></span><strong>Atención directa</strong></div></div></header>
<section aria-labelledby="rer-gallery-title"><div class="rer-shipping-toolbar"><h2 id="rer-gallery-title">Evidencias de envíos</h2><label>Ciudad <select id="rer-city"><option value="*">Todas</option>
<?php foreach(array_keys($cities) as $city): ?><option value="<?=rerShippingEsc($city)?>"><?=rerShippingEsc($city===''?'Sin ciudad indicada':$city)?></option><?php endforeach; ?>
</select></label></div><p class="rer-shipping-note">Datos personales protegidos. Un envío documentado no implica recepción confirmada.</p>
<div id="rer-gallery" class="rer-shipping-grid">
<?php foreach($items as $r): foreach($r['images'] as $image): $status=$labels[$r['status']]??$labels['documented']; ?>
<article class="rer-shipping-card" data-city="<?=rerShippingEsc($r['city'])?>">
<a class="rer-evidence-open" href="<?=rerShippingEsc(rerShippingImageUrl($storeBaseUrl,$image))?>" data-label="<?=rerShippingEsc(($r['city']!==''?$r['city'].' · ':'').$status)?>" aria-label="<?=rerShippingEsc('Ampliar evidencia '.($r['city']?:'de envío'))?>"><img loading="lazy" decoding="async" src="<?=rerShippingEsc(rerShippingImageUrl($storeBaseUrl,$image,true))?>" alt="Captura anonimizada de evidencia de envío"></a>
<div class="rer-shipping-card-info"><strong><?=rerShippingEsc($r['city']?:'Evidencia de envío')?></strong><span><?=rerShippingEsc($r['carrier'])?> · <?=rerShippingEsc($status)?></span><?php if($r['shipping_date']):?><time><?=rerShippingEsc($r['shipping_date'])?></time><?php endif;?><?php if($r['description']!==''):?><p><?=rerShippingEsc($r['description'])?></p><?php endif;?></div></article>
<?php endforeach; endforeach; ?>
</div><p id="rer-empty" role="status" <?=$cities?'hidden':''?>>No hay evidencias publicadas para esta selección.</p></section>
<dialog id="rer-viewer" aria-label="Visor de evidencia"><div class="rer-viewer-controls"><button type="button" id="rer-close" aria-label="Cerrar">✕</button><span id="rer-image-label" aria-live="polite"></span><button type="button" id="rer-prev" aria-label="Anterior">‹</button><button type="button" id="rer-next" aria-label="Siguiente">›</button><button type="button" id="rer-zoom" aria-label="Ampliar o reducir">＋</button></div><div id="rer-image-stage"><img id="rer-full-image" alt="Evidencia ampliada"></div></dialog>
</main><?php require __DIR__.'/store-footer.php'; ?></body></html>
