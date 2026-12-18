<?php
require_once __DIR__ . '/includes/init.php';

$slug = clean_input($_GET['slug'] ?? '', 40);
$department = catalogue_department($slug);

if ($department === null) {
    http_response_code(404);
    $page_title = 'Category Not Found — NOVA TILES';
    $page_description = 'The main category you requested could not be found. Explore taps, toilets, basins, showers and tile adhesive at NOVA TILES.';
    $active_nav = 'products';
    require __DIR__ . '/includes/header.php';
    ?>
    <main id="main">
        <section class="page-hero page-hero--center">
            <div class="container">
                <p class="eyebrow">Category</p>
                <h1>That main category could not be found.</h1>
                <p class="page-hero__text">Explore taps, bathroom toilets, wash-hand basins, showers and tile adhesive from the main categories.</p>
                <p style="margin-top:24px;">
                    <a class="btn btn--gold" href="<?= e(url('index.php#main-categories')) ?>">View main categories <?= icon('arrow-right') ?></a>
                </p>
            </div>
        </section>
    </main>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$type = clean_input($_GET['type'] ?? '', 120);
$sort = clean_input($_GET['sort'] ?? 'recommended', 20);
$page_num = max(1, safe_int($_GET['page'] ?? 1, 1));

$allowed_sorts = ['recommended', 'newest', 'name_asc', 'price_asc', 'price_desc'];
if (!in_array($sort, $allowed_sorts, true)) {
    $sort = 'recommended';
}

try {
    $count_stmt = db()->prepare('SELECT COUNT(*) FROM products WHERE department = ? AND is_active = 1');
    $count_stmt->execute([$slug]);
    $department_total = (int) $count_stmt->fetchColumn();

    $type_stmt = db()->prepare(
        'SELECT subcategory, COUNT(*) AS total FROM products
         WHERE department = ? AND is_active = 1 AND subcategory IS NOT NULL AND subcategory <> ""
         GROUP BY subcategory'
    );
    $type_stmt->execute([$slug]);
    $type_totals = [];
    foreach ($type_stmt->fetchAll() as $row) {
        $type_totals[(string) $row['subcategory']] = (int) $row['total'];
    }
} catch (Throwable $e) {
    error_log('[NOVA TILES] Department summary failed: ' . $e->getMessage());
    $department_total = 0;
    $type_totals = [];
}

$available_types = catalogue_department_db_types($slug);
if ($type !== '' && !in_array($type, $available_types, true)) {
    $type = '';
}

$type_groups = [];
$config_groups = [
    'Types' => $department['types'],
    'Accessories' => $department['accessories'],
    'Also in this department' => $department['extra_types'],
];
$grouped_types = [];
foreach ($config_groups as $group_label => $group_types) {
    $present = [];
    foreach ($group_types as $candidate) {
        if (($type_totals[$candidate] ?? 0) > 0) {
            $present[$candidate] = $type_totals[$candidate];
            $grouped_types[$candidate] = true;
        }
    }
    if ($present !== []) {
        $type_groups[$group_label] = $present;
    }
}
$other_types = [];
foreach ($available_types as $candidate) {
    if (!isset($grouped_types[$candidate]) && ($type_totals[$candidate] ?? 0) > 0) {
        $other_types[$candidate] = $type_totals[$candidate];
    }
}
if ($other_types !== []) {
    $type_groups['More types'] = $other_types;
}

$per_page = 12;
$products = [];
$total_products = 0;
$total_pages = 1;
$page_num = 1;
$offset = 0;

try {
    $where = ['p.is_active = 1', 'p.department = ?'];
    $params = [$slug];
    if ($type !== '') {
        $where[] = 'p.subcategory = ?';
        $params[] = $type;
    }
    $where_sql = implode(' AND ', $where);

    $count_stmt = db()->prepare("SELECT COUNT(*) FROM products p WHERE $where_sql");
    $count_stmt->execute($params);
    $total_products = (int) $count_stmt->fetchColumn();
    $total_pages = max(1, (int) ceil($total_products / $per_page));
    $page_num = min($page_num, $total_pages);
    $offset = ($page_num - 1) * $per_page;

    $order_sql = match ($sort) {
        'newest'     => 'p.created_at DESC, p.id DESC',
        'name_asc'   => 'p.name ASC',
        'price_asc'  => '(p.price IS NULL) ASC, p.price ASC, p.name ASC',
        'price_desc' => '(p.price IS NULL) ASC, p.price DESC, p.name ASC',
        default      => 'p.is_featured DESC, p.id ASC',
    };

    $stmt = db()->prepare(
        "SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM products p
         JOIN product_categories c ON c.id = p.category_id
         WHERE $where_sql
         ORDER BY $order_sql
         LIMIT $per_page OFFSET $offset"
    );
    $stmt->execute($params);
    $products = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('[NOVA TILES] Department products failed: ' . $e->getMessage());
}

$make_url = function (array $overrides = []) use ($slug, $type, $sort): string {
    $query = [
        'slug' => $slug,
        'type' => $overrides['type'] ?? $type,
        'sort' => $overrides['sort'] ?? $sort,
        'page' => $overrides['page'] ?? 0,
    ];
    $query = array_filter($query, static fn ($value): bool => $value !== '' && $value !== 0 && $value !== null);
    if (($query['sort'] ?? '') === 'recommended') {
        unset($query['sort']);
    }
    return url('department.php?' . http_build_query($query));
};

$department_name = (string) $department['name'];
$department_image_alt = (string) ($department['image_alt'] ?? $department_name . ' display at the NOVA TILES showroom');
$department_image_caption = (string) ($department['image_caption'] ?? $department_name . ' · NOVA TILES showroom');
$department_media_class = 'dept-hero__media' . (($department['image_fit'] ?? 'cover') === 'contain' ? ' dept-hero__media--contain' : '');
$department_image_width = (int) ($department['image_width'] ?? 900);
$department_image_height = (int) ($department['image_height'] ?? 675);
$department_displays = array_values(array_filter(
    showroom_displays(),
    static fn (array $display): bool => in_array((string) $display['key'], $department['showrooms'], true)
));
$types_count = count($available_types);

$page_title = ($type !== '' ? $type . ' — ' : '') . $department_name . ' — NOVA TILES, Ruiru';
$page_description = mb_substr((string) $department['description'], 0, 160);
$active_nav = 'products';
$body_class = 'page-department';

require __DIR__ . '/includes/header.php';
?>

<main id="main">
    <section class="dept-hero">
        <div class="container dept-hero__inner">
            <div class="dept-hero__content">
                <nav class="breadcrumb breadcrumb--light" aria-label="Breadcrumb">
                    <a href="<?= e(url('index.php')) ?>">Home</a>
                    <span class="breadcrumb__sep">/</span>
                    <a href="<?= e(url('products.php')) ?>">Products</a>
                    <span class="breadcrumb__sep">/</span>
                    <span><?= e($department_name) ?></span>
                </nav>

                <p class="eyebrow"><?= e((string) $department['eyebrow']) ?></p>
                <h1><?= e($department_name) ?></h1>
                <p class="dept-hero__tagline"><?= e((string) $department['tagline']) ?></p>
                <p class="dept-hero__text"><?= e((string) $department['description']) ?></p>

                <ul class="dept-hero__stats" aria-label="Department summary">
                    <li>
                        <strong><?= $department_total ?></strong>
                        <span><?= $department_total === 1 ? 'Product' : 'Products' ?></span>
                    </li>
                    <li>
                        <strong><?= $types_count ?></strong>
                        <span><?= $types_count === 1 ? 'Type &amp; accessory' : 'Types &amp; accessories' ?></span>
                    </li>
                    <?php if ($department_displays !== []): ?>
                        <li>
                            <strong><?= count($department_displays) ?></strong>
                            <span>Showroom <?= count($department_displays) === 1 ? 'display' : 'displays' ?></span>
                        </li>
                    <?php endif; ?>
                </ul>

                <div class="dept-hero__actions">
                    <a class="btn btn--gold" href="#catalogue">Browse the range <?= icon('arrow-right') ?></a>
                    <?php if ($department_displays !== []): ?>
                        <a class="btn btn--light-outline" href="#showroom">See showroom display</a>
                    <?php endif; ?>
                </div>
            </div>

            <figure class="<?= e($department_media_class) ?>">
                <img src="<?= e(image_url((string) $department['image'])) ?>" alt="<?= e($department_image_alt) ?>" fetchpriority="high" width="<?= $department_image_width ?>" height="<?= $department_image_height ?>">
                <figcaption><?= e($department_image_caption) ?></figcaption>
            </figure>
        </div>
    </section>

    <?php if ($department_displays !== []): ?>
        <section class="section dept-showroom" id="showroom">
            <div class="container">
                <div class="section-head">
                    <div class="section-head__text">
                        <p class="eyebrow">As Displayed In Store</p>
                        <h2>See the showroom, then shop the list.</h2>
                        <p>These are our own showroom photographs. The items they feature are listed alongside each display — examples of the stock we sell at the shop.</p>
                    </div>
                    <a class="section-link" href="<?= e(url('index.php#showroom')) ?>">All showroom displays <?= icon('arrow-right') ?></a>
                </div>

                <div class="dept-showroom__list">
                    <?php foreach ($department_displays as $display): ?>
                        <?php include __DIR__ . '/includes/showroom-display.php'; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section class="section shop-section dept-catalogue" id="catalogue">
        <div class="container">
            <div class="section-head">
                <div class="section-head__text">
                    <p class="eyebrow">Browse by Type</p>
                    <h2>The <?= e($department_name) ?> catalogue.</h2>
                    <p>Choose a product type from the dropdown to narrow the range, or view everything in this main category.</p>
                </div>
                <a class="section-link" href="<?= e(url('products.php')) ?>">Full catalogue <?= icon('arrow-right') ?></a>
            </div>

            <div class="type-filter-panel">
                <form class="type-filter-form" method="get" action="<?= e(url('department.php')) ?>" data-auto-submit>
                    <input type="hidden" name="slug" value="<?= e($slug) ?>">
                    <?php if ($sort !== 'recommended'): ?>
                        <input type="hidden" name="sort" value="<?= e($sort) ?>">
                    <?php endif; ?>
                    <label for="type-filter">Product type</label>
                    <select id="type-filter" name="type">
                        <option value="">All types &amp; accessories (<?= $department_total ?>)</option>
                        <?php foreach ($type_groups as $group_label => $group_types): ?>
                            <optgroup label="<?= e($group_label) ?>">
                                <?php foreach ($group_types as $type_name => $type_count): ?>
                                    <option value="<?= e($type_name) ?>" <?= $type === $type_name ? 'selected' : '' ?>>
                                        <?= e($type_name) ?> (<?= $type_count ?>)
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                    <noscript><button class="btn btn--dark btn--sm" type="submit">Apply filter</button></noscript>
                    <?php if ($type !== ''): ?>
                        <a class="btn btn--outline btn--sm type-filter-form__clear" href="<?= e($make_url(['type' => '', 'page' => 1])) ?>"><?= icon('close') ?> Clear type</a>
                    <?php endif; ?>
                </form>

                <div class="type-filter-panel__meta">
                    <p class="shop-toolbar__count">
                        <?php if ($total_products > 0): ?>
                            Showing <strong><?= $offset + 1 ?>–<?= min($offset + $per_page, $total_products) ?></strong>
                            of <strong><?= $total_products ?></strong>
                            <?= $total_products === 1 ? 'product' : 'products' ?>
                            <?php if ($type !== ''): ?>
                                in <strong><?= e($type) ?></strong>
                            <?php endif; ?>
                        <?php else: ?>
                            <strong>0</strong> products
                        <?php endif; ?>
                    </p>

                    <form class="sort-form" method="get" action="<?= e(url('department.php')) ?>">
                        <input type="hidden" name="slug" value="<?= e($slug) ?>">
                        <?php if ($type !== ''): ?>
                            <input type="hidden" name="type" value="<?= e($type) ?>">
                        <?php endif; ?>
                        <label for="dept-sort">Sort by</label>
                        <select name="sort" id="dept-sort">
                            <option value="recommended" <?= $sort === 'recommended' ? 'selected' : '' ?>>Recommended</option>
                            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                            <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Name A–Z</option>
                            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                        </select>
                        <noscript><button class="btn btn--sm btn--dark" type="submit">Apply</button></noscript>
                    </form>
                </div>
            </div>

            <?php if ($products): ?>
                <div class="product-grid">
                    <?php foreach ($products as $card_product): ?>
                        <?php include __DIR__ . '/includes/product-card.php'; ?>
                    <?php endforeach; ?>
                </div>

                <?php if ($total_pages > 1): ?>
                    <nav class="pagination" aria-label="<?= e($department_name) ?> product pages">
                        <?php if ($page_num > 1): ?>
                            <a href="<?= e($make_url(['page' => $page_num - 1])) ?>" aria-label="Previous page">&larr;</a>
                        <?php else: ?>
                            <span class="is-disabled" aria-hidden="true">&larr;</span>
                        <?php endif; ?>

                        <?php
                        $window_start = max(1, $page_num - 2);
                        $window_end = min($total_pages, $page_num + 2);
                        ?>
                        <?php if ($window_start > 1): ?>
                            <a href="<?= e($make_url(['page' => 1])) ?>">1</a>
                            <?php if ($window_start > 2): ?>
                                <span class="is-disabled" aria-hidden="true">…</span>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php for ($i = $window_start; $i <= $window_end; $i++): ?>
                            <?php if ($i === $page_num): ?>
                                <span class="is-current" aria-current="page"><?= $i ?></span>
                            <?php else: ?>
                                <a href="<?= e($make_url(['page' => $i])) ?>"><?= $i ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($window_end < $total_pages): ?>
                            <?php if ($window_end < $total_pages - 1): ?>
                                <span class="is-disabled" aria-hidden="true">…</span>
                            <?php endif; ?>
                            <a href="<?= e($make_url(['page' => $total_pages])) ?>"><?= $total_pages ?></a>
                        <?php endif; ?>

                        <?php if ($page_num < $total_pages): ?>
                            <a href="<?= e($make_url(['page' => $page_num + 1])) ?>" aria-label="Next page">&rarr;</a>
                        <?php else: ?>
                            <span class="is-disabled" aria-hidden="true">&rarr;</span>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state">
                    <?= icon('search') ?>
                    <h2>No products found</h2>
                    <p>
                        <?php if ($type !== ''): ?>
                            We could not find any <?= e(strtolower($type)) ?> listed at the moment. Clear the type filter or browse everything in <?= e($department_name) ?>.
                        <?php else: ?>
                            There are no products in this main category yet. Browse another category or contact our team for help.
                        <?php endif; ?>
                    </p>
                    <?php if ($type !== ''): ?>
                        <a class="btn btn--gold" href="<?= e($make_url(['type' => '', 'page' => 1])) ?>">View all <?= e($department_name) ?></a>
                    <?php else: ?>
                        <a class="btn btn--gold" href="<?= e(url('index.php#main-categories')) ?>">View main categories</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
