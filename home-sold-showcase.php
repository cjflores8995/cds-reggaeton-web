<?php
if(!isset($connection,$tableposts,$tableartists,$storeBaseUrl)){return;}
require_once __DIR__.'/store-sold-showcase-helper.php';
$randomSold=rerSoldRows($connection,$tableposts,$tableartists,6,0,true);
if(!$randomSold){return;}
?>
<section class="page-shell rer-sold-home" id="ultimos-vendidos" aria-labelledby="rer-sold-title">
    <div class="rer-sold-showcase">
        <p class="rer-sold-eyebrow">UNA SOLA COPIA POR TÍTULO</p>
        <h2 id="rer-sold-title">SE FUERON.</h2>
        <p class="rer-sold-subtitle">Y quizás no vuelvan.</p>
        <p class="rer-sold-description">Estos CDs ya forman parte de otras colecciones.</p>
        <div class="rer-sold-grid"><?php rerSoldCards($randomSold,$storeBaseUrl); ?></div>
        <div class="rer-sold-actions">
            <h3>No dejes escapar el tuyo.</h3>
            <a class="rer-sold-primary" data-sold-action="browse_available" href="#catalogo">Ver CDs disponibles <span aria-hidden="true">↓</span></a>
            <a class="rer-sold-secondary" data-sold-action="open_archive" href="<?=rerSoldEsc(seoUrl('cds-vendidos'))?>">Ver todos los vendidos <span aria-hidden="true">→</span></a>
        </div>
    </div>
</section>
