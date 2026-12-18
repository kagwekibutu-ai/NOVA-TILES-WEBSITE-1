<?php
/**
 * Catalogue organisation: the main categories, their product types and the
 * showroom displays that illustrate what we sell.
 */

declare(strict_types=1);

function catalogue_departments(): array
{
    static $departments = null;
    if ($departments !== null) {
        return $departments;
    }

    $departments = [
        'taps' => [
            'name'        => 'Taps',
            'eyebrow'     => 'Main Category · 01',
            'tagline'     => 'The right flow for every outlet.',
            'description' => 'Kitchen sink taps, basin mixers, wall-mounted spouts and specialty fittings in chrome, matte black and brushed brass — organised by type so you can find the fitting your scheme needs.',
            'image'       => 'assets/images/departments/taps.jpg',
            'showrooms'   => ['taps'],
            'types'       => [
                'Kitchen Sink Taps',
                'Bathroom Basin Taps',
                'Pillar Taps',
                'Mixer Taps',
                'Wall-Mounted Taps',
                'Deck-Mounted Taps',
                'Single-Lever Mixer Taps',
                'Double-Handle Taps',
                'Sensor/Automatic Taps',
                'Pull-Out Kitchen Taps',
                'Tall Basin Taps',
                'Bathtub Filler Taps',
                'Shower Mixer Taps',
                'Waterfall Taps',
                'Outdoor/Garden Taps',
            ],
            'accessories' => [],
            'extra_types' => [],
        ],
        'toilets' => [
            'name'        => 'Bathroom Toilets',
            'eyebrow'     => 'Main Category · 02',
            'tagline'     => 'Complete toilet suites and the details around them.',
            'description' => 'One-piece, two-piece, wall-hung, close-coupled, back-to-wall, rimless, smart, dual-flush, corner and squat toilets — together with seats, cisterns, flush plates, tanks and installation accessories.',
            'image'       => 'assets/images/departments/toilets.jpg',
            'showrooms'   => ['toilets'],
            'types'       => [
                'One-Piece Toilets',
                'Two-Piece Toilets',
                'Wall-Hung Toilets',
                'Floor-Mounted Toilets',
                'Close-Coupled Toilets',
                'Back-to-Wall Toilets',
                'Rimless Toilets',
                'Smart Toilets',
                'Squat Toilets',
                'Corner Toilets',
                'Concealed Cistern Toilets',
                'Dual-Flush Toilets',
            ],
            'accessories' => [
                'Toilet Seats',
                'Concealed Cisterns',
                'Toilet Flush Buttons',
                'Toilet Tanks',
                'Toilet Installation Accessories',
            ],
            'extra_types' => [],
        ],
        'basins' => [
            'name'        => 'Wash-Hand Basins',
            'eyebrow'     => 'Main Category · 03',
            'tagline'     => 'Basins and sinks for every counter and corner.',
            'description' => 'Wash-hand basins for every vanity layout — countertop, above-counter, under-counter, wall-hung, pedestal, semi-pedestal, vessel, corner, double and shaped basins — plus wastes, traps, mixers, pedestals and kitchen sinks.',
            'image'         => 'assets/images/departments/wash-basin-types.jpg',
            'image_alt'     => 'Illustrated guide to nine wash-hand basin types: drop-in, undermount, vessel, pedestal, wall-mount, corner, trough, semi-recessed and washstand',
            'image_caption' => 'Wash-Hand Basins · Basin types guide',
            'image_fit'     => 'contain',
            'image_width'   => 1061,
            'image_height'  => 1061,
            'showrooms'     => ['basins', 'sinks'],
            'types'       => [
                'Countertop Basins',
                'Above-Counter Basins',
                'Under-Counter Basins',
                'Wall-Hung Basins',
                'Pedestal Wash Basins',
                'Semi-Pedestal Basins',
                'Tabletop Basins',
                'Vessel Basins',
                'Corner Wash Basins',
                'Integrated Vanity Basins',
                'Double Wash Basins',
                'Rectangular Wash Basins',
                'Round Wash Basins',
                'Oval Wash Basins',
            ],
            'accessories' => [
                'Basin Waste Drains',
                'Basin Mixer Taps',
                'Basin Pedestals',
                'Basin Bottle Traps',
                'Basin Mounting Brackets',
            ],
            'extra_types' => ['Kitchen Sinks'],
        ],
        'showers' => [
            'name'        => 'Showers',
            'eyebrow'     => 'Main Category · 04',
            'tagline'     => 'From overhead rain to the final drain.',
            'description' => 'Rainfall and ceiling-mounted heads, exposed and concealed systems, thermostatic mixers, sliding rail sets, body jets and electric showers — plus hoses, arms, rails, valves, enclosures, trays and drains.',
            'image'       => 'assets/images/departments/showers.jpg',
            'showrooms'   => ['showers'],
            'types'       => [
                'Rainfall Showers',
                'Overhead Showers',
                'Handheld Showers',
                'Shower Sets',
                'Wall-Mounted Showers',
                'Ceiling-Mounted Showers',
                'Sliding Rail Shower Sets',
                'Shower Mixer Systems',
                'Thermostatic Showers',
                'Concealed Shower Systems',
                'Exposed Shower Systems',
                'Multi-Function Showers',
                'Body Jet Showers',
                'Waterfall Showers',
                'Electric Showers',
            ],
            'accessories' => [
                'Shower Hoses',
                'Shower Heads',
                'Shower Arms',
                'Shower Rails',
                'Shower Valves',
                'Shower Enclosures',
                'Shower Trays',
                'Shower Drains',
            ],
            'extra_types' => [],
        ],
        'tile-adhesive' => [
            'name'          => 'Tile Adhesive',
            'eyebrow'       => 'Main Category · 05',
            'tagline'       => 'Strong bond, lasting finish.',
            'description'   => 'High-strength tile adhesive for fixing floor and wall tiles securely across bathrooms, kitchens, living areas and outdoor tiling projects — sold in bags with guidance on coverage and application from our team.',
            'image'         => 'assets/images/departments/tile-adhesive.png',
            'image_alt'     => 'Bag of ADT Industries Tile Adhesive with the words strong bond, lasting finish',
            'image_caption' => 'Tile Adhesive · Strong bond, lasting finish',
            'image_fit'     => 'contain',
            'image_width'   => 305,
            'image_height'  => 305,
            'showrooms'     => [],
            'types'         => ['Tile Adhesive'],
            'accessories'   => [],
            'extra_types'   => [],
        ],
    ];

    return $departments;
}

function catalogue_department(string $slug): ?array
{
    $departments = catalogue_departments();
    return $departments[$slug] ?? null;
}

/**
 * @return array<int, string>
 */
function catalogue_department_types(string $slug, bool $includeAccessories = true): array
{
    $department = catalogue_department($slug);
    if ($department === null) {
        return [];
    }
    $types = $department['types'];
    if ($includeAccessories) {
        $types = array_merge($types, $department['accessories'], $department['extra_types']);
    }
    return $types;
}

function catalogue_type_kind(string $slug, string $type): string
{
    $department = catalogue_department($slug);
    if ($department === null) {
        return '';
    }
    if (in_array($type, $department['types'], true)) {
        return 'type';
    }
    if (in_array($type, $department['accessories'], true)) {
        return 'accessory';
    }
    if (in_array($type, $department['extra_types'], true)) {
        return 'extra';
    }
    return '';
}

/**
 * Product counts per main category, keyed by department slug.
 *
 * @return array<string, int>
 */
function catalogue_department_counts(): array
{
    static $counts = null;
    if ($counts !== null) {
        return $counts;
    }

    $counts = [];
    try {
        $rows = db()->query(
            'SELECT department, COUNT(*) AS total FROM products
             WHERE is_active = 1 AND department IS NOT NULL
             GROUP BY department'
        )->fetchAll();
    } catch (Throwable $e) {
        error_log('[NOVA TILES] Department counts failed: ' . $e->getMessage());
        $rows = [];
    }
    foreach ($rows as $row) {
        $counts[(string) $row['department']] = (int) $row['total'];
    }
    return $counts;
}

/**
 * All product types present in a department (including any added through the
 * admin dashboard that sit outside the preset list).
 *
 * @return array<int, string>
 */
function catalogue_department_db_types(string $slug): array
{
    $types = catalogue_department_types($slug);
    try {
        $stmt = db()->prepare(
            'SELECT DISTINCT subcategory FROM products
             WHERE department = ? AND is_active = 1 AND subcategory IS NOT NULL AND subcategory <> ""
             ORDER BY subcategory ASC'
        );
        $stmt->execute([$slug]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $type) {
            $type = (string) $type;
            if ($type !== '' && !in_array($type, $types, true)) {
                $types[] = $type;
            }
        }
    } catch (Throwable $e) {
        error_log('[NOVA TILES] Department types failed: ' . $e->getMessage());
    }
    return $types;
}

function get_products_by_slugs(array $slugs): array
{
    $slugs = array_values(array_unique(array_filter(array_map('strval', $slugs), static fn (string $s): bool => $s !== '')));
    if ($slugs === []) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($slugs), '?'));
    try {
        $stmt = db()->prepare(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p
             JOIN product_categories c ON c.id = p.category_id
             WHERE p.is_active = 1 AND p.slug IN ($placeholders)"
        );
        $stmt->execute($slugs);
    } catch (Throwable $e) {
        error_log('[NOVA TILES] Showroom products failed: ' . $e->getMessage());
        return [];
    }
    $bySlug = [];
    foreach ($stmt->fetchAll() as $row) {
        $bySlug[(string) $row['slug']] = $row;
    }
    $ordered = [];
    foreach ($slugs as $slug) {
        if (isset($bySlug[$slug])) {
            $ordered[] = $bySlug[$slug];
        }
    }
    return $ordered;
}

/**
 * The showroom display photos supplied by NOVA TILES, mapped to the examples
 * of items sold that each display highlights.
 */
function showroom_displays(): array
{
    return [
        [
            'key'         => 'taps',
            'eyebrow'     => 'Showroom Display · Taps',
            'title'       => 'The basin mixer wall.',
            'description' => 'A full counter of single-lever, tall, waterfall and double-handle mixers in chrome, matte black, white and brushed brass — a live look at the tap finishes we source.',
            'image'       => 'assets/images/showroom/taps.jpg',
            'image_alt'   => 'Showroom counter displaying basin mixer taps in brass, matte black, chrome and white finishes',
            'link_label'  => 'Explore all taps',
            'link'        => ['page' => 'department.php', 'params' => ['slug' => 'taps']],
            'slugs'       => [
                'chrome-single-lever-basin-mixer',
                'matte-black-tall-basin-mixer',
                'brushed-brass-tall-basin-mixer',
                'waterfall-basin-mixer',
                'double-handle-basin-mixer',
                'wall-mounted-basin-mixer',
            ],
        ],
        [
            'key'         => 'toilets',
            'eyebrow'     => 'Showroom Display · Bathroom Toilets',
            'title'       => 'The toilet suite wall.',
            'description' => 'Close-coupled, one-piece, two-piece, wall-hung and squat toilets displayed side by side, showing the silhouettes and proportions available for your bathroom.',
            'image'       => 'assets/images/showroom/toilets.jpg',
            'image_alt'   => 'Showroom wall displaying close-coupled, one-piece and wall-hung toilets beneath a row of basins',
            'link_label'  => 'Explore bathroom toilets',
            'link'        => ['page' => 'department.php', 'params' => ['slug' => 'toilets']],
            'slugs'       => [
                'wall-hung-ceramic-toilet',
                'close-coupled-ceramic-toilet',
                'one-piece-ceramic-toilet',
                'two-piece-toilet-suite',
                'squat-toilet-pan',
                'floor-mounted-ceramic-toilet',
            ],
        ],
        [
            'key'         => 'basins',
            'eyebrow'     => 'Showroom Display · Wash-Hand Basins',
            'title'       => 'The basin shelf.',
            'description' => 'Round, rectangular and wall-hung basins on show above the toilet displays — a simple way to compare bowl shapes and sizes for your vanity or counter.',
            'image'       => 'assets/images/showroom/basins.jpg',
            'image_alt'   => 'Showroom shelf displaying round and rectangular wall-hung wash basins',
            'link_label'  => 'Explore wash-hand basins',
            'link'        => ['page' => 'department.php', 'params' => ['slug' => 'basins']],
            'slugs'       => [
                'stone-effect-countertop-basin',
                'wall-hung-ceramic-basin',
                'round-wash-basin',
                'oval-wash-basin',
                'white-pedestal-washbasin',
                'rectangular-wash-basin',
            ],
        ],
        [
            'key'         => 'showers',
            'eyebrow'     => 'Showroom Display · Showers',
            'title'       => 'The shower systems wall.',
            'description' => 'Exposed shower columns, rainfall heads, body jets and handheld sets mounted across a full display wall — a clear view of how the different systems sit in a bathroom.',
            'image'       => 'assets/images/showroom/showers.jpg',
            'image_alt'   => 'Showroom wall of exposed shower columns, rainfall shower heads and body jets in gold, chrome and matte black',
            'link_label'  => 'Explore showers',
            'link'        => ['page' => 'department.php', 'params' => ['slug' => 'showers']],
            'slugs'       => [
                'round-rainfall-shower-head',
                'exposed-shower-mixer-column',
                'wall-mounted-shower-column',
                'handheld-shower-head',
                'complete-shower-set',
                'body-jet-shower-set',
            ],
        ],
        [
            'key'         => 'sinks',
            'eyebrow'     => 'Showroom Display · Kitchen Sinks',
            'title'       => 'The stainless sink wall.',
            'description' => 'Single-bowl, double-bowl, drainboard and round stainless steel kitchen sinks, alongside a black composite sink on the counter — practical options for kitchens and utility areas.',
            'image'       => 'assets/images/showroom/sinks.jpg',
            'image_alt'   => 'Showroom wall displaying stainless steel kitchen sinks in single-bowl, double-bowl, drainboard and round designs',
            'link_label'  => 'Explore kitchen sinks',
            'link'        => ['page' => 'department.php', 'params' => ['slug' => 'basins', 'type' => 'Kitchen Sinks']],
            'slugs'       => [
                'black-composite-kitchen-sink',
                'stainless-steel-single-bowl-kitchen-sink',
                'stainless-steel-double-bowl-kitchen-sink',
                'stainless-steel-drainboard-kitchen-sink',
                'stainless-steel-round-kitchen-sink',
            ],
        ],
        [
            'key'         => 'floor',
            'eyebrow'     => 'Showroom Display · Floor Tiles',
            'title'       => 'The stone-look floor.',
            'description' => 'Large-format grey stone-look porcelain tiles laid through a contemporary living room — a calm, seamless base that works with warm wood, soft greys and matte black.',
            'image'       => 'assets/images/showroom/floor.jpg',
            'image_alt'   => 'Contemporary living room finished with large-format grey stone-look porcelain floor tiles',
            'link_label'  => 'Explore floor tiles',
            'link'        => ['page' => 'products.php', 'params' => ['category' => 'floor-tiles']],
            'slugs'       => [
                'grey-stone-look-porcelain-floor-tile',
                'grey-stone-effect-outdoor-tile',
                'ivory-polished-porcelain-floor-tile',
                'charcoal-matte-ceramic-floor-tile',
            ],
        ],
        [
            'key'         => 'marble',
            'eyebrow'     => 'Showroom Display · Marble-Effect Tiles',
            'title'       => 'The marble-effect grid.',
            'description' => 'A full grid of marble-effect tiles — white veined, black and gold, amber onyx, grey striped and more — so you can compare the movement and tone of each finish at a glance.',
            'image'       => 'assets/images/showroom/marble.jpg',
            'image_alt'   => 'Showroom wall grid displaying sixteen marble-effect tile panels in white, black, amber, grey and brown finishes',
            'link_label'  => 'Explore marble-effect tiles',
            'link'        => ['page' => 'products.php', 'params' => ['category' => 'marble-effect-tiles']],
            'slugs'       => [
                'calacatta-white-marble-effect-tile',
                'nero-gold-marble-effect-tile',
                'amber-onyx-marble-effect-tile',
                'bardiglio-grey-marble-effect-tile',
                'statuario-white-marble-effect-tile',
                'verde-green-marble-effect-tile',
            ],
        ],
        [
            'key'         => 'wall',
            'eyebrow'     => 'Showroom Display · Wall Tiles',
            'title'       => 'The polished wall tile gallery.',
            'description' => 'Large polished wall tiles from warm tobacco onyx and deep green marble-effect to black-and-gold and crisp white — displayed on the wall as they would sit in a bathroom or feature wall.',
            'image'       => 'assets/images/showroom/wall.jpg',
            'image_alt'   => 'Showroom wall display of polished marble-effect wall tiles in brown, cream, black and green finishes',
            'link_label'  => 'Explore wall tiles',
            'link'        => ['page' => 'products.php', 'params' => ['category' => 'wall-tiles']],
            'slugs'       => [
                'noir-gold-polished-wall-tile',
                'tobacco-onyx-polished-wall-tile',
                'green-marble-effect-polished-wall-tile',
                'white-gloss-ceramic-wall-tile',
                'sage-green-gloss-wall-tile',
                'monochrome-patterned-decorative-tile',
            ],
        ],
    ];
}

function showroom_display_url(array $display): string
{
    $link = $display['link'] ?? [];
    $page = (string) ($link['page'] ?? 'products.php');
    $params = $link['params'] ?? [];
    $query = $params !== [] ? '?' . http_build_query($params) : '';
    return url($page . $query);
}
