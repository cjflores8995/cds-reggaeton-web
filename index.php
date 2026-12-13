<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/seo.php';
require_once __DIR__ . '/home-rotation.php';

if(!headers_sent()){
    /*
     * The homepage contains live inventory counts and current month/year.
     * Do not let hosting/proxy caches keep an old storefront HTML snapshot.
     * Static CSS/JS/images remain cacheable through their versioned URLs.
     */
    header(
        'Cache-Control: no-cache, no-store, must-revalidate, max-age=0'
    );
    header(
        'Pragma: no-cache'
    );
    header(
        'Expires: Thu, 01 Jan 1970 00:00:00 GMT'
    );
    header(
        'X-Reggaeton-Frontend-Version: freshness-20260918-2'
    );
}

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function buildStoreBaseUrl(): string
{
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $directory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $directory = rtrim($directory, '/');

    return $scheme . '://' . $host . ($directory !== '' ? $directory : '') . '/';
}

function productImageUrl(array $product, string $storeBaseUrl): string
{
    $picture = trim((string)($product['picture'] ?? ''));

    if ($picture !== '') {
        return seoAbsoluteImageUrl($picture);
    }

    return $storeBaseUrl . 'images/defaultimg.jpg';
}

function money($value): string
{
    return number_format((float)$value, 2, '.', ',');
}

function storeLower(string $value): string
{
    return function_exists('mb_strtolower')
        ? mb_strtolower($value, 'UTF-8')
        : strtolower($value);
}

function storeUpper(string $value): string
{
    return function_exists('mb_strtoupper')
        ? mb_strtoupper($value, 'UTF-8')
        : strtoupper($value);
}

$storeBaseUrl = buildStoreBaseUrl();
$publicWhatsapp =
    $saleswhatsapp ??
    $adminwhatsapp ??
    '';
$whatsappNumber = seoWhatsappDigits($publicWhatsapp);
$whatsappDisplay = seoWhatsappDisplay($publicWhatsapp);
$whatsappUrl = seoWhatsappUrl($publicWhatsapp);

$storeSocialLinks = [
    [
        'label' => 'TikTok',
        'handle' => '@reggaeton.el.real',
        'url' => trim((string)($socialtiktok ?? ''))
    ],
    [
        'label' => 'YouTube',
        'handle' => '@reggaeton.el.real',
        'url' => trim((string)($socialyoutube ?? ''))
    ],
    [
        'label' => 'Telegram',
        'handle' => '@reggaetonelreal',
        'url' => trim((string)($socialtelegram ?? ''))
    ]
];

$storeSocialLinks = array_values(
    array_filter(
        $storeSocialLinks,
        static function (array $social): bool {
            return
                $social['url'] !== '' &&
                filter_var($social['url'], FILTER_VALIDATE_URL) !== false;
        }
    )
);

$products = [];
$productSql = "SELECT * FROM $tableposts WHERE active = 1 AND stock = 1 ORDER BY id DESC";
$productResult = mysqli_query($connection, $productSql);

if ($productResult) {
    while ($row = mysqli_fetch_assoc($productResult)) {
        $products[] = $row;
    }
}

$artists = [];
$artistSql = "
    SELECT
        p.artistid,
        a.slug AS artist_slug,
        COALESCE(
            NULLIF(TRIM(a.name), ''),
            NULLIF(TRIM(p.artist), '')
        ) AS artist_name
    FROM $tableposts p
    LEFT JOIN $tableartists a
        ON a.id = p.artistid
    WHERE p.active = 1
      AND p.stock = 1
      AND COALESCE(
            NULLIF(TRIM(a.name), ''),
            NULLIF(TRIM(p.artist), '')
          ) IS NOT NULL
    GROUP BY
        p.artistid,
        a.slug,
        artist_name
    ORDER BY artist_name ASC
";
$artistResult = mysqli_query($connection, $artistSql);

if ($artistResult) {
    while ($row = mysqli_fetch_assoc($artistResult)) {
        $artists[] = [
            'id' => (int)($row['artistid'] ?? 0),
            'slug' => trim((string)($row['artist_slug'] ?? '')),
            'name' => trim((string)($row['artist_name'] ?? ''))
        ];
    }
}

$homeRotation = storeHomeBuildRotation($products, $artists, $cfg);
$catalogProducts = $homeRotation['catalog_products'] ?? $products;

$availableCount = count($products);

$currentStoreYear =
    (int)date("Y");

$currentStoreMonths = [
    1 => "ENERO",
    2 => "FEBRERO",
    3 => "MARZO",
    4 => "ABRIL",
    5 => "MAYO",
    6 => "JUNIO",
    7 => "JULIO",
    8 => "AGOSTO",
    9 => "SEPTIEMBRE",
    10 => "OCTUBRE",
    11 => "NOVIEMBRE",
    12 => "DICIEMBRE"
];

$currentStoreMonth =
    $currentStoreMonths[
        (int)date("n")
    ] ??
    "";

/* ------------------------------------------------------------------
 * SEO homepage
 * ---------------------------------------------------------------- */
$seoCanonical = seoUrl();
$seoTitle =
    'Reggaeton El Real | Tienda de CDs físicos en Ecuador';

$priorityArtists = [
    'Daddy Yankee',
    'Don Omar',
    'Wisin & Yandel',
    'Héctor el Father',
    'Tego Calderón',
    'Alexis & Fido'
];

$availableArtistNames = array_values(
    array_filter(
        array_map(
            static function ($artist) {
                return trim((string)($artist['name'] ?? ''));
            },
            $artists
        )
    )
);

$seoFeaturedArtists = [];

foreach ($priorityArtists as $priorityArtist) {
    foreach ($availableArtistNames as $availableArtist) {
        if (
            strcasecmp(
                $priorityArtist,
                $availableArtist
            ) === 0 &&
            !in_array(
                $availableArtist,
                $seoFeaturedArtists,
                true
            )
        ) {
            $seoFeaturedArtists[] = $availableArtist;
            break;
        }
    }
}

foreach ($availableArtistNames as $availableArtist) {
    if (
        count($seoFeaturedArtists) >= 5
    ) {
        break;
    }

    if (
        !in_array(
            $availableArtist,
            $seoFeaturedArtists,
            true
        )
    ) {
        $seoFeaturedArtists[] = $availableArtist;
    }
}

$seoArtistPhrase =
    count($seoFeaturedArtists) > 0
        ? implode(
            ', ',
            $seoFeaturedArtists
        )
        : 'Daddy Yankee, Don Omar, Wisin & Yandel y más';

$seoDescription = seoDescription(
    'Compra CDs físicos de reggaetón en Ecuador. ' .
    'Encuentra ' .
    $seoArtistPhrase .
    ', con fotos reales, una sola copia por título y envíos nacionales.'
);

$seoOgImage = seoUrl(
    'images/branding/social/reggaeton-el-real-social-share.png'
);

$seoItemList = [];

foreach ($products as $position => $seoProduct) {
    $seoProductArtist =
        trim(
            (string)(
                $seoProduct['artist'] ??
                ''
            )
        );

    $seoProductAlbum =
        trim(
            (string)(
                $seoProduct['album'] ??
                ''
            )
        );

    $seoItemList[] = [
        '@type' => 'ListItem',
        'position' => $position + 1,
        'name' =>
            trim(
                $seoProductArtist .
                ' - ' .
                $seoProductAlbum
            ),
        'url' =>
            seoProductUrl(
                $seoProduct['slug'] ??
                ''
            )
    ];
}

$seoStoreNode = [
    '@type' => 'OnlineStore',
    '@id' => $seoCanonical . '#store',
    'name' => 'Reggaeton El Real',
    'url' => $seoCanonical,
    'description' => $seoDescription,
    'logo' => seoUrl(
        'images/branding/originals/reggaeton-el-real-logo-horizontal-black.png'
    ),
    'image' => $seoOgImage,
    'areaServed' => [
        '@type' => 'Country',
        'name' => 'Ecuador'
    ],
    'currenciesAccepted' => 'USD',
    'hasMerchantReturnPolicy' =>
        seoMerchantReturnPolicy(),
    'hasShippingService' =>
        seoShippingService(
            $servientregaquito,
            $servientregaoutsidequito
        )
];

$seoPhoneNumber = seoPhone(
    $saleswhatsapp ??
    $adminwhatsapp ??
    ''
);

if ($seoPhoneNumber !== '') {
    $seoStoreNode['telephone'] =
        $seoPhoneNumber;
}

$seoSameAsUrls = seoSameAs();

if (count($seoSameAsUrls) > 0) {
    $seoStoreNode['sameAs'] =
        $seoSameAsUrls;
}

$seoHomeJsonLd = [
    '@context' => 'https://schema.org',
    '@graph' => [
        $seoStoreNode,
        [
            '@type' => 'WebSite',
            '@id' => $seoCanonical . '#website',
            'url' => $seoCanonical,
            'name' => 'Reggaeton El Real',
            'alternateName' =>
                'Reggaeton El Real Ecuador',
            'inLanguage' => 'es-EC',
            'publisher' => [
                '@id' => $seoCanonical . '#store'
            ]
        ],
        [
            '@type' => 'CollectionPage',
            '@id' => $seoCanonical . '#catalogo',
            'url' => $seoCanonical . '#catalogo',
            'name' =>
                'CDs de reggaetón en Ecuador',
            'description' =>
                $seoDescription,
            'isPartOf' => [
                '@id' =>
                    $seoCanonical .
                    '#website'
            ],
            'mainEntity' => [
                '@type' => 'ItemList',
                'name' =>
                    'CDs de reggaetón disponibles',
                'numberOfItems' =>
                    count($seoItemList),
                'itemListElement' =>
                    $seoItemList
            ]
        ]
    ]
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?php echo e($seoTitle); ?></title>
    <meta
        name="description"
        content="<?php echo e($seoDescription); ?>"
    >
    <meta
        name="robots"
        content="<?php echo e(seoPublicRobots()); ?>"
    >

    <link
        rel="canonical"
        href="<?php echo e($seoCanonical); ?>"
    >
    <link
        rel="icon"
        href="<?php echo e(seoPublicFaviconUrl()); ?>"
        type="image/png"
    >
    <link
        rel="apple-touch-icon"
        href="<?php echo e(seoPublicFaviconUrl()); ?>"
    >

    <meta property="og:type" content="website">
    <meta
        property="og:site_name"
        content="Reggaeton El Real"
    >
    <meta property="og:locale" content="es_EC">
    <meta
        property="og:title"
        content="<?php echo e($seoTitle); ?>"
    >
    <meta
        property="og:description"
        content="<?php echo e($seoDescription); ?>"
    >
    <meta
        property="og:url"
        content="<?php echo e($seoCanonical); ?>"
    >
    <meta
        property="og:image"
        content="<?php echo e($seoOgImage); ?>"
    >
    <meta
        property="og:image:secure_url"
        content="<?php echo e($seoOgImage); ?>"
    >
    <meta property="og:image:type" content="image/png">
    <meta
        property="og:image:alt"
        content="Reggaeton El Real · CDs físicos de reggaetón en Ecuador"
    >

    <meta
        name="twitter:card"
        content="summary_large_image"
    >
    <meta
        name="twitter:title"
        content="<?php echo e($seoTitle); ?>"
    >
    <meta
        name="twitter:description"
        content="<?php echo e($seoDescription); ?>"
    >
    <meta
        name="twitter:image"
        content="<?php echo e($seoOgImage); ?>"
    >
    <meta
        name="twitter:image:alt"
        content="Reggaeton El Real · CDs físicos de reggaetón en Ecuador"
    >

    <script type="application/ld+json"><?php echo seoJsonLd($seoHomeJsonLd); ?></script>

    <link rel="stylesheet" href="<?php echo e($storeBaseUrl); ?>store.css?v=3">
    <link rel="stylesheet" href="<?php echo e($storeBaseUrl); ?>store-branding.css?v=1">
    <link rel="stylesheet" href="<?php echo e($storeBaseUrl); ?>store-footer.css?v=1">
    <link rel="stylesheet" href="<?php echo e($storeBaseUrl); ?>shipping-evidence.css?v=4">
    <link rel="stylesheet" href="<?php echo e($storeBaseUrl); ?>store-sold-showcase.css?v=1">
    <link rel="stylesheet" href="<?php echo e($storeBaseUrl); ?>store-social-highlight.css?v=2">
    <link rel="stylesheet" href="<?php echo e($storeBaseUrl); ?>catalog-toolbar.css?v=1">
    <link rel="stylesheet" href="<?php echo e($storeBaseUrl); ?>catalog-carousel.css?v=2">
    <link rel="stylesheet" href="<?php echo e($storeBaseUrl); ?>seo.css?v=1">
    <link rel="stylesheet" href="<?php echo e($storeBaseUrl); ?>store-mobile.css?v=5" media="(max-width: 760px)">
    <link rel="stylesheet" href="<?php echo e($storeBaseUrl); ?>home-rotation.css?v=1">

    <script>
        window.StoreConfig = <?php
            echo json_encode(
                [
                    'baseUrl' => $storeBaseUrl,
                    'whatsapp' => $whatsappNumber,
                    'currency' => '$',
                    'orderEndpoint' => $storeBaseUrl . 'ordernotes.php',
                    'storageKey' => 'reggaetonElRealCartV1'
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        ?>;
    </script>
    <script defer src="<?php echo e($storeBaseUrl); ?>catalog-sort-extension.js?v=1"></script>
    <script defer src="<?php echo e($storeBaseUrl); ?>store.js?v=8"></script>
</head>
<body>
    <div class="promo-strip">
        <div class="page-shell promo-strip__inner">
            <?php if ($whatsappUrl !== '' && $whatsappDisplay !== ''): ?>
                <a
                    class="promo-strip__contact"
                    href="<?php echo e($whatsappUrl); ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Contactar por WhatsApp al <?php echo e($whatsappDisplay); ?>"
                >
                    WHATSAPP <?php echo e($whatsappDisplay); ?>
                </a>
                <span>•</span>
            <?php endif; ?>
            <span>ENVÍOS EN ECUADOR</span>
            <span>•</span>
            <span>UNA SOLA UNIDAD POR CD</span>
        </div>
    </div>

    <header class="site-header">
        <div class="page-shell site-header__main">
            <a class="brand brand--official" href="<?php echo e($storeBaseUrl); ?>" aria-label="Reggaeton El Real · Ir al inicio">
                <img
                    class="brand__official-logo brand__official-logo--desktop"
                    src="<?php echo e($storeBaseUrl); ?>images/branding/originals/reggaeton-el-real-logo-horizontal-black.png"
                    alt="Reggaeton El Real"
                    decoding="async"
                >
                <img
                    class="brand__official-logo brand__official-logo--mobile"
                    src="<?php echo e($storeBaseUrl); ?>images/branding/originals/reggaeton-el-real-isotipo.png"
                    alt="Reggaeton El Real"
                    decoding="async"
                >
            </a>

            <nav class="main-nav" aria-label="Navegación principal">
                <a href="#catalogo">TIENDA</a>
                <a href="#coleccion">COLECCIÓN</a>
                <a href="#nosotros">NOSOTROS</a>
                <a href="<?php echo e(seoUrl('envios-seguros')); ?>">ENVÍOS SEGUROS</a>
            </nav>

            <div class="header-actions">
                <?php if (count($storeSocialLinks) > 0): ?>
                    <nav class="header-social-links" aria-label="Redes sociales">
                        <?php foreach ($storeSocialLinks as $social): ?>
                            <a
                                href="<?php echo e($social['url']); ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="<?php echo e($social['label']); ?> de Reggaeton El Real"
                            >
                                <?php echo e($social['label']); ?>
                                <span aria-hidden="true">↗</span>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>

                <button class="icon-button js-focus-search" type="button" aria-label="Buscar">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="11" cy="11" r="6.5"></circle>
                        <path d="M16 16l5 5"></path>
                    </svg>
                </button>

                <button class="cart-button js-open-cart" type="button" aria-label="Abrir carrito">
                    <span>CARRITO</span>
                    <span class="cart-count js-cart-count">0</span>
                </button>
            </div>
        </div>
    </header>

    <main>
        <section class="hero page-shell">
            <div class="hero__content">
                <p class="eyebrow">
                    CATÁLOGO ACTUALIZADO · ECUADOR · <?php echo e($currentStoreYear); ?>
                </p>
                <h1>REGGAETON<br>EL REAL.</h1>
                <p class="hero__lead">
                    Compra CDs físicos de reggaetón en Ecuador. Ediciones de colección, una sola copia por título, fotos reales y envíos nacionales.
                </p>
                <a class="button button--dark" href="#catalogo">VER COLECCIÓN</a>
            </div>

            <div class="hero__panel" aria-hidden="true">
                <span class="hero__number"><?php echo str_pad((string)$availableCount, 3, '0', STR_PAD_LEFT); ?></span>

                <div class="hero__panel-meta">
                    <span class="hero__label">CDs disponibles</span>
                    <span class="hero__freshness">
                        INVENTARIO EN VIVO ·
                        <?php echo e($currentStoreMonth); ?>
                        <?php echo e($currentStoreYear); ?>
                    </span>
                </div>
            </div>
        </section>

        <?php require __DIR__ . '/shipping-evidence-banner.php'; ?>

        <?php if (count($storeSocialLinks) > 0): ?>
            <section class="social-highlight" aria-labelledby="socialHighlightTitle">
                <div class="page-shell social-highlight__shell">
                    <div class="social-highlight__intro">
                        <p class="eyebrow">REDES SOCIALES</p>
                        <h2 id="socialHighlightTitle">Síguenos.</h2>
                    </div>

                    <nav class="social-highlight__links" aria-label="Síguenos en redes sociales">
                        <?php foreach ($storeSocialLinks as $socialIndex => $social): ?>
                            <a
                                class="social-highlight__link"
                                href="<?php echo e($social['url']); ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <span class="social-highlight__index">
                                    <?php echo e(str_pad((string)($socialIndex + 1), 2, '0', STR_PAD_LEFT)); ?>
                                </span>
                                <span class="social-highlight__icon" aria-hidden="true">
                                    <?php if ($social['label'] === 'TikTok'): ?>
                                        <svg class="social-highlight__icon-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg"><path fill="#111111" d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
                                    <?php elseif ($social['label'] === 'YouTube'): ?>
                                        <svg class="social-highlight__icon-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg"><path fill="#FF0033" d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                                    <?php elseif ($social['label'] === 'Telegram'): ?>
                                        <svg class="social-highlight__icon-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg"><path fill="#26A5E4" d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>
                                    <?php endif; ?>
                                </span>
                                <strong><?php echo e($social['label']); ?></strong>
                                <span class="social-highlight__handle"><?php echo e($social['handle']); ?></span>
                                <span class="social-highlight__arrow" aria-hidden="true">↗</span>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                </div>
            </section>
        <?php endif; ?>

        <?php require __DIR__ . '/home-featured-view.php'; ?>

        <?php require __DIR__ . '/home-sold-showcase.php'; ?>

        <section class="catalog-section" id="catalogo">
            <div class="page-shell">
                <div class="section-heading">
                    <div>
                        <p class="eyebrow">CATÁLOGO</p>
                        <h2>Todos los CDs</h2>
                    </div>
                    <p class="section-heading__count">
                        <span class="js-visible-count"><?php echo count($products); ?></span> productos
                    </p>
                </div>

                <div class="catalog-toolbar">
                    <label class="search-box" for="catalogSearch">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="11" cy="11" r="6.5"></circle>
                            <path d="M16 16l5 5"></path>
                        </svg>
                        <input
                            id="catalogSearch"
                            type="search"
                            placeholder="Buscar artista o álbum"
                            autocomplete="off"
                        >
                    </label>

                    <label class="sort-box" for="catalogSort">
                        <span>ORDENAR</span>
                        <select id="catalogSort">
                            <option value="newest">Selección</option>
                            <option value="artist">Artista A–Z</option>
                            <option value="year_desc" data-year-direction="desc">Año: nuevo a antiguo</option>
                            <option value="year_desc" data-year-direction="asc">Año: antiguo a nuevo</option>
                            <option value="price_asc">Precio: menor a mayor</option>
                            <option value="price_desc">Precio: mayor a menor</option>
                        </select>
                    </label>
                </div>

                <div class="artist-filter" id="artistas" aria-label="Filtrar por artista">
                    <button class="artist-chip is-active" type="button" data-artist-filter="*">TODOS</button>

                    <?php foreach ($artists as $artist): ?>
                        <?php
                            $artistName =
                                trim(
                                    (string)(
                                        $artist['name'] ??
                                        ''
                                    )
                                );

                            $artistPageUrl =
                                seoArtistUrl(
                                    $artist['slug'] ??
                                    ''
                                );
                        ?>
                        <a
                            class="artist-chip"
                            href="<?php echo e($artistPageUrl); ?>"
                            data-artist-filter="<?php echo e(storeLower($artistName)); ?>"
                        >
                            <?php echo e(storeUpper($artistName)); ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <?php if (count($products) === 0): ?>
                    <div class="empty-state">
                        <span class="empty-state__code">00</span>
                        <h3>No hay CDs publicados todavía.</h3>
                    </div>
                <?php else: ?>
                    <div class="product-grid" id="productGrid" data-page-size="12">
                        <?php foreach ($catalogProducts as $productIndex => $product): ?>
                            <?php
                                $imageUrl = productImageUrl($product, $storeBaseUrl);
                                $artist = trim((string)($product['artist'] ?? ''));
                                $album = trim((string)($product['album'] ?? ''));
                                $title = trim((string)($product['title'] ?? ($artist . ' - ' . $album)));
                                $year = (string)($product['release_year'] ?? '');
                                $stock = (int)($product['stock'] ?? 0);
                                $price = (float)($product['normalprice'] ?? 0);
                                $searchText = storeLower(
                                    trim(
                                        $artist . ' ' .
                                        $album . ' ' .
                                        $title . ' ' .
                                        $year
                                    )
                                );
                            ?>

                            <article
                                class="product-card<?php echo $productIndex >= 12 ? ' is-hidden' : ''; ?>"
                                <?php echo $productIndex >= 12 ? 'hidden' : ''; ?>
                                data-product-id="<?php echo (int)$product['id']; ?>"
                                data-newest="<?php echo count($catalogProducts) - $productIndex; ?>"
                                data-artist="<?php echo e(storeLower($artist)); ?>"
                                data-album="<?php echo e(storeLower($album)); ?>"
                                data-title="<?php echo e(storeLower($title)); ?>"
                                data-search="<?php echo e($searchText); ?>"
                                data-year="<?php echo e($year); ?>"
                                data-price="<?php echo e((string)$price); ?>"
                            >
                                <a
                                    class="product-card__image-wrap"
                                    href="<?php echo e(seoProductUrl($product['slug'] ?? '')); ?>"
                                >
                                    <img
                                        class="product-card__image"
                                        src="<?php echo e($imageUrl); ?>"
                                        alt="<?php echo e(trim($artist . ' - ' . ($album !== '' ? $album : $title) . ' en CD físico')); ?>"
                                        loading="<?php echo $productIndex < 4 ? 'eager' : 'lazy'; ?>"
                                        decoding="async"
                                        <?php echo $productIndex === 0 ? 'fetchpriority="high"' : ''; ?>
                                    >
                                </a>

                                      <div class="product-card__body">
                                    <p class="product-card__artist"><?php echo e($artist); ?></p>

                                    <a
                                        class="product-card__title"
                                        href="<?php echo e(seoProductUrl($product['slug'] ?? '')); ?>"
                                    >
                                        <?php echo e($album !== '' ? $album : $title); ?>
                                    </a>

                                    <div class="product-card__meta">
                                        <span><?php echo e($year !== '' ? $year : 'Año N/D'); ?></span>
                                        <span>CD FÍSICO</span>
                                    </div>

                                    <div class="product-card__footer">
                                        <strong class="product-card__price">$<?php echo money($price); ?></strong>

                                        <?php if ($stock === 1): ?>
                                            <button
                                                class="square-action js-add-product"
                                                type="button"
                                                aria-label="Agregar <?php echo e($title); ?> al carrito"
                                                data-id="<?php echo (int)$product['id']; ?>"
                                                data-postid="<?php echo e((string)$product['postid']); ?>"
                                                data-title="<?php echo e($title); ?>"
                                                data-price="<?php echo e((string)$price); ?>"
                                                data-image="<?php echo e($imageUrl); ?>"
                                            >
                                                +
                                            </button>
                                        <?php else: ?>
                                            <span class="sold-label">NO DISPONIBLE</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <nav
                        class="catalog-carousel js-catalog-pagination"
                        aria-label="Navegación del catálogo"
                        hidden
                    >
                        <button
                            class="catalog-carousel__arrow catalog-carousel__arrow--prev js-catalog-prev"
                            type="button"
                            aria-label="Ver los 12 CDs anteriores"
                        >
                            <span aria-hidden="true">←</span>
                        </button>

                        <div
                            class="catalog-carousel__status"
                            aria-live="polite"
                        >
                            <strong class="js-catalog-range">1–12 DE <?php echo count($products); ?></strong>
                            <span class="js-catalog-page">PÁGINA 1</span>
                        </div>

                        <button
                            class="catalog-carousel__arrow catalog-carousel__arrow--next js-catalog-next"
                            type="button"
                            aria-label="Ver los siguientes 12 CDs"
                        >
                            <span aria-hidden="true">→</span>
                        </button>
                    </nav>

                    <div class="no-results js-no-results" hidden>
                        <p class="eyebrow">SIN RESULTADOS</p>
                        <h3>No encontramos un CD con ese filtro.</h3>
                        <button class="text-button js-clear-filters" type="button">LIMPIAR FILTROS</button>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="seo-editorial" id="nosotros">
            <div class="page-shell seo-editorial__grid">
                <div>
                    <p class="eyebrow">REGGAETÓN EN ECUADOR</p>
                    <h2>CDs físicos de reggaetón para coleccionistas</h2>
                </div>

                <div class="seo-editorial__copy">
                    <p>
                        Reggaeton El Real es una tienda online de CDs físicos de reggaetón con entregas únicamente en Ecuador.
                        Nuestro catálogo reúne artistas como <?php echo e($seoArtistPhrase); ?>, según disponibilidad.
                    </p>
                    <p>
                        Cada publicación corresponde a una sola copia física. Mostramos fotografías reales del ejemplar,
                        su año, estado y precio antes de coordinar la compra y el envío por WhatsApp.
                    </p>
                    <p>
                        <a
                            class="seo-inline-link"
                            href="<?php echo e(seoUrl('cds-reggaeton')); ?>"
                        >
                            Explora nuestra guía y catálogo de CDs de reggaetón en Ecuador.
                        </a>
                    </p>
                </div>
            </div>
        </section>

        <section class="store-info" id="info">
            <div class="page-shell store-info__grid">
                <article class="info-card info-card--yellow">
                    <span class="info-card__index">01</span>
                    <h3>Una unidad.</h3>
                    <p>Cada CD publicado corresponde a una sola pieza física disponible.</p>
                </article>

                <article class="info-card">
                    <span class="info-card__index">02</span>
                    <h3>Fotos reales.</h3>
                    <p>La ficha puede incluir portada de referencia y fotografías del ejemplar real.</p>
                </article>

                <article class="info-card info-card--dark">
                    <span class="info-card__index">03</span>
                    <h3>Compra directa.</h3>
                    <p>Arma tu pedido y envíalo por WhatsApp. Coordinamos entrega únicamente en Ecuador.</p>
                </article>
            </div>
        </section>
    </main>

    <?php require __DIR__ . '/store-footer.php'; ?>

    <div class="drawer-backdrop js-cart-backdrop" hidden></div>

    <aside class="cart-drawer js-cart-drawer" aria-hidden="true" aria-label="Carrito">
        <div class="cart-drawer__header">
            <div>
                <p class="eyebrow">TU SELECCIÓN</p>
                <h2>Carrito</h2>
            </div>

            <button class="icon-button js-close-cart" type="button" aria-label="Cerrar carrito">×</button>
        </div>

        <div class="cart-drawer__items js-cart-items"></div>

        <div class="cart-empty js-cart-empty">
            <p>Tu carrito está vacío.</p>
            <button class="text-button js-close-cart" type="button">SEGUIR COMPRANDO</button>
        </div>

        <div class="cart-drawer__checkout js-cart-checkout" hidden>
            <div class="cart-total">
                <span>TOTAL</span>
                <strong class="js-cart-total">$0.00</strong>
            </div>

            <button class="button button--dark button--wide js-checkout-whatsapp" type="button">
                COMPRAR
            </button>

            <p class="checkout-note">
                Continuarás a la página de envío antes de abrir WhatsApp.
            </p>
        </div>
    </aside>
</body>
</html>