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
<?php foreach(['store.css?v=3','store-branding.css?v=1','store-footer.css?v=1','store-mobile.css?v=5','shipping-evidence.css?v=6'] as $css): ?>
<link rel="stylesheet" href="<?=rerShippingEsc($storeBaseUrl.$css)?>" <?=$css==='store-mobile.css?v=5'?'media="(max-width: 760px)"':''?>>
<?php endforeach; ?>
<script src="<?=rerShippingEsc($storeBaseUrl.'shipping-evidence.js?v=2')?>" defer></script></head><body>
<header class="site-header"><div class="page-shell site-header__main">
<a class="brand brand--official" href="<?=rerShippingEsc($storeBaseUrl)?>" aria-label="Reggaeton El Real, inicio"><img class="brand__official-logo brand__official-logo--desktop" src="<?=rerShippingEsc($storeBaseUrl.'images/branding/originals/reggaeton-el-real-logo-horizontal-black.png')?>" alt="Reggaeton El Real"><img class="brand__official-logo brand__official-logo--mobile" src="<?=rerShippingEsc($storeBaseUrl.'images/branding/originals/reggaeton-el-real-isotipo.png')?>" alt="Reggaeton El Real"></a>
<nav class="main-nav" aria-label="Navegación principal"><a href="<?=rerShippingEsc($storeBaseUrl.'#catalogo')?>">TIENDA</a><a href="<?=rerShippingEsc(seoUrl('envios-seguros'))?>" aria-current="page">ENVÍOS SEGUROS</a></nav>
<div class="header-actions"><a class="rer-shipping-return" href="<?=rerShippingEsc($storeBaseUrl.'#catalogo')?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m12 19-7-7 7-7M5 12h14"/></svg><span>Volver a la tienda</span></a></div>
</div></header>
<main class="page-shell rer-shipping-page">
<header class="rer-shipping-intro rer-evidence-editorial">
    <div class="rer-evidence-strip">NUESTROS COMPRADORES NOS RESPALDAN</div>
    <div class="rer-evidence-heading">
        <p class="rer-evidence-eyebrow">REGGAETÓN EL REAL · ECUADOR</p>
        <h1>LA CONFIANZA SE DEMUESTRA.</h1>
        <p class="rer-evidence-lead">Conoce las evidencias reales de quienes ya compraron con nosotros. Envíos mediante Servientrega a todo Ecuador.</p>
    </div>
    <div class="rer-shipping-benefits">
        <div class="rer-shipping-benefit"><span class="rer-shipping-benefit-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M22 21v-2a4 4 0 0 0-3-3.87"/><circle cx="9" cy="7" r="4"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span><strong>Compradores reales</strong></div>
        <div class="rer-shipping-benefit"><span class="rer-shipping-benefit-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 15l3 3 5-6"/></svg></span><strong>Comprobantes reales</strong></div>
        <div class="rer-shipping-benefit"><span class="rer-shipping-benefit-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M1 5h14v13H1zM15 9h4l4 4v5h-8"/><circle cx="5.5" cy="18.5" r="2.5" fill="#fff"/><circle cx="18.5" cy="18.5" r="2.5" fill="#fff"/></svg></span><strong>Todo Ecuador</strong></div>
    </div>
</header>
<section class="rer-evidence-section" aria-labelledby="rer-gallery-title">
    <div class="rer-evidence-heading rer-evidence-gallery-heading">
        <p class="rer-evidence-eyebrow">HISTORIAL DE ENVÍOS</p>
        <h2 id="rer-gallery-title">NUESTRAS EVIDENCIAS.</h2>
    </div>
    <div id="rer-city" class="rer-evidence-filters" role="group" aria-label="Filtrar evidencias por ciudad" hidden>
        <button type="button" data-city-filter="*" aria-pressed="true">Todas</button>
        <?php foreach(array_keys($cities) as $city): ?><button type="button" data-city-filter="<?=rerShippingEsc($city)?>" aria-pressed="false"><?=rerShippingEsc($city===''?'Sin ciudad indicada':$city)?></button><?php endforeach; ?>
    </div>
    <p class="rer-shipping-note">Datos personales protegidos. Un envío documentado no implica recepción confirmada.</p>
<div id="rer-gallery" class="rer-shipping-grid">
<?php foreach($items as $r): foreach($r['images'] as $image): $status=$labels[$r['status']]??$labels['documented']; ?>
<article class="rer-shipping-card" data-city="<?=rerShippingEsc($r['city'])?>">
    <a class="rer-evidence-open" href="<?=rerShippingEsc(rerShippingImageUrl($storeBaseUrl,$image))?>" data-label="<?=rerShippingEsc(($r['city']!==''?$r['city'].' · ':'').$status)?>" aria-label="<?=rerShippingEsc('Ver evidencia: '.($r['city']?:'Sin ciudad indicada').' · '.$status)?>">
        <div class="rer-evidence-thumb"><img loading="lazy" decoding="async" src="<?=rerShippingEsc(rerShippingImageUrl($storeBaseUrl,$image,true))?>" alt="Captura anonimizada de evidencia de envío"></div>
        <div class="rer-shipping-card-info">
            <strong><?=rerShippingEsc($r['city']?:'Evidencia de envío')?></strong>
            <span class="rer-evidence-status<?=$r['status']==='received'?' is-received':''?>"><?=rerShippingEsc($status)?></span>
            <span class="rer-evidence-carrier"><?=rerShippingEsc($r['carrier'])?></span>
            <?php if($r['shipping_date']):?><time datetime="<?=rerShippingEsc($r['shipping_date'])?>"><?=rerShippingEsc($r['shipping_date'])?></time><?php endif;?>
            <?php if($r['description']!==''):?><p><?=rerShippingEsc($r['description'])?></p><?php endif;?>
        </div>
        <span class="rer-evidence-view">Ver evidencia <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M8 3H5a2 2 0 0 0-2 2v3m13-5h3a2 2 0 0 1 2 2v3m0 8v3a2 2 0 0 1-2 2h-3M8 21H5a2 2 0 0 1-2-2v-3"/></svg></span>
    </a>
</article>
<?php endforeach; endforeach; ?>
</div><p id="rer-empty" role="status" <?=$cities?'hidden':''?>>No hay evidencias publicadas para esta selección.</p></section>
<dialog id="rer-viewer" aria-label="Visor de evidencia"><div class="rer-viewer-controls"><button type="button" id="rer-close" aria-label="Cerrar">✕</button><span id="rer-image-label" aria-live="polite"></span><button type="button" id="rer-prev" aria-label="Anterior">‹</button><button type="button" id="rer-next" aria-label="Siguiente">›</button><button type="button" id="rer-zoom" aria-label="Ampliar o reducir">＋</button></div><div id="rer-image-stage"><img id="rer-full-image" alt="Evidencia ampliada"></div></dialog>
</main><?php require __DIR__.'/store-footer.php'; ?></body></html>
