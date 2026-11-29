<?php
/**
 * PRO upsell content, generated from the plogins.com registry by
 * scripts/gen-pro-upsell.mjs. The admin upsell renders this; curate the
 * feature list to fit this plugin's settings screen (do not invent features).
 *
 * @package plogins-swatch-pro
 */

defined('ABSPATH') || exit;

return [
    'name'       => 'Swatch Pro',
    'url'        => 'https://plogins.com/plogins-swatch-pro/pricing/',
    'campaign'   => 'plogins-swatch',
    'locales'    => ['pl', 'de', 'es'],
    'sellable'   => true,
    'price_from' => 19,
    'currency'   => 'EUR',
    'lead'       => [
        'en' => 'Image swatches on the product page and in the shop loop, per-variation galleries, rich tooltips and custom sizing. Feature-complete PRO.',
        'pl' => 'Próbki obrazkowe, galeria per wariant, próbki na listach, tooltipy i rozmiary. Kompletna wersja PRO.',
    ],
    'features'   => [
        [
            'en' => ['title' => 'Image swatches', 'desc' => 'Upload an image per attribute term rendered as a thumbnail swatch on the product page.'],
            'pl' => ['title' => 'Próbki obrazkowe', 'desc' => 'Obraz dla każdego terminu atrybutu, wyświetlany jako miniatura próbki na karcie produktu.'],
        ],
        [
            'en' => ['title' => 'Per-variation gallery (WooCommerce before 11.1)', 'desc' => 'Extra gallery images per variation with a thumbnail strip below the main gallery. From WooCommerce 11.1 its own variation gallery field does this, and galleries already set keep working.'],
            'pl' => ['title' => 'Galeria wariantu (WooCommerce przed 11.1)', 'desc' => 'Dodatkowe obrazy galerii dla każdego wariantu z paskiem miniatur pod główną galerią. Od WooCommerce 11.1 robi to własne pole galerii wariantu WooCommerce, a już przypisane obrazy działają dalej.'],
        ],
        [
            'en' => ['title' => 'Image swatches in the shop loop', 'desc' => 'Swap the colour chip for the term image on shop, category, tag and search listings. The loop swatches themselves are in the free plugin; this adds the image.'],
            'pl' => ['title' => 'Próbki obrazkowe na listach', 'desc' => 'Obraz terminu atrybutu zamiast koloru w próbkach na liście sklepu, kategorii, znaczników i wyszukiwania. Same próbki na listach są w darmowej wtyczce.'],
        ],
        [
            'en' => ['title' => 'Rich tooltips', 'desc' => 'Preview the colour chip, label or swatch image on hover and keyboard focus on product and archive pages.'],
            'pl' => ['title' => 'Rozbudowane podpowiedzi', 'desc' => 'Podgląd koloru, etykiety lub obrazu po najechaniu kursorem i przejściu klawiaturą, na karcie produktu i listach sklepu.'],
        ],
        [
            'en' => ['title' => 'Custom sizes and shapes', 'desc' => 'Small/large swatches and circle, square, rounded or pill shapes per global attribute.'],
            'pl' => ['title' => 'Własne rozmiary i kształty', 'desc' => 'Małe lub duże próbki w kształcie koła, kwadratu, zaokrąglonego prostokąta lub pigułki, osobno dla każdego atrybutu globalnego.'],
        ],
        [
            'en' => ['title' => 'Linked products', 'desc' => 'Sell each colour as a separate product: products in one group show each other as linked colour tiles above the add to cart form.'],
            'pl' => ['title' => 'Powiązane produkty', 'desc' => 'Każdy kolor jako osobny produkt: produkty z jednej grupy pokazują się nawzajem jako kafelki kolorów z linkiem, nad formularzem dodania do koszyka.'],
        ],
    ],
];
