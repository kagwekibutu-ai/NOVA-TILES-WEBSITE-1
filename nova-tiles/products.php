<?php
require_once __DIR__ . '/includes/init.php';

$category_slug = clean_input($_GET['category'] ?? '', 140);
$search = clean_input($_GET['q'] ?? '', 80);
$sort = clean_input($_GET['sort'] ?? 'recommended', 20);
$page_num = max(1, safe_int($_GET['page'] ?? 1, 1));

$allowed_sorts = ['recommended', 'newest', 'name_asc', 'price_asc', 'price_desc'];
if (!in_array($sort, $allowed_sorts, true)) {
    $sort = 'recommended';
}

$active_category = null;
if ($category_slug !== '') {
    $active_category = get_category_by_slug($category_slug);
    if ($active_category === null) {
        $category_slug = '';
    }
}

$categories = get_categories(true);
$total_catalogue = 0;
foreach ($categories as $category) {
    $total_catalogue += (int) ($category['product_count'] ?? 0);
}

$per_page = 12;
$products = [];
$total_products = 0;
$total_pages = 1;

try {
    $where = ['p.is_active = 1'];
    $params = [];

    if ($active_category !== null) {
        $where[] = 'p.category_id = ?';
        $params[] = (int) $active_category['id'];
    }

    if ($search !== '') {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
        $where[] = '(p.name LIKE ? OR p.short_description LIKE ? OR p.subcategory LIKE ?)';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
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

    $sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug
            FROM products p
            JOIN product_categories c ON c.id = p.category_id
            WHERE $where_sql
            ORDER BY $order_sql
            LIMIT $per_page OFFSET $offset";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('[NOVA TILES] Catalogue query failed: ' . $e->getMessage());
}

$make_url = function (array $overrides = []) use ($category_slug, $search, $sort): string {
    $query = [
        'category' => $overrides['category'] ?? $category_slug,
        'q'        => $overrides['q'] ?? $search,
        'sort'     => $overrides['sort'] ?? $sort,
        'page'     => $overrides['page'] ?? 0,
    ];
    $query = array_filter($query, static fn ($value): bool => $value !== '' && $value !== 0 && $value !== null);
    if (($query['sort'] ?? '') === 'recommended') {
        unset($query['sort']);
    }
    return url('products.php' . ($query !== [] ? '?' . http_build_query($query) : ''));
};

if ($active_category !== null) {
    $page_title = $active_category['name'] . ' — NOVA TILES';
    $page_description = $active_category['description'] !== null && trim((string) $active_category['description']) !== ''
        ? (string) $active_category['description']
        : 'Shop ' . $active_category['name'] . ' at NOVA TILES in Ruiru, Kiambu County.';
} elseif ($search !== '') {
    $page_title = 'Search results for “' . $search . '” — NOVA TILES';
    $page_description = 'Search the NOVA TILES catalogue for premium tiles, taps, sanitary ware and bathroom accessories.';
} else {
    $page_title = 'All Products — NOVA TILES, Ruiru';
    $page_description = 'Browse the complete NOVA TILES collection of floor and wall tiles, wooden and marble-effect tiles, bathroom taps, kitchen taps, sinks, sanitary ware and washroom accessories.';
}

$active_nav = 'products';
$body_class = 'page-products';

$help_wa = whatsapp_configured()
    ? whatsapp_url('Hello NOVA TILES, I would like some help choosing products for my project.')
    : null;

require __DIR__ . '/includes/header.php';
?>

<main id="main">
    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="<?= e(url('index.php')) ?>">Home</a>
                <span class="breadcrumb__sep">/</span>
                <?php if ($active_category !== null): ?>
                    <a href="<?= e(url('products.php')) ?>">Products</a>
                    <span class="breadcrumb__sep">/</span>
                    <span><?= e((string) $active_category['name']) ?></span>
                <?php else: ?>
                    <span>Products</span>
                <?php endif; ?>
            </nav>

            <p class="eyebrow"><?= $active_category !== null ? 'Collection' : 'Full Catalogue' ?></p>
            <h1>
                <?php if ($active_category !== null): ?>
                    <?= e((string) $active_category['name']) ?>
                <?php elseif ($search !== ''): ?>
                    Search results for “<?= e($search) ?>”
                <?php else: ?>
                    The NOVA TILES Collection
                <?php endif; ?>
            </h1>
            <p class="page-hero__text">
                <?php if ($active_category !== null && trim((string) $active_category['description']) !== ''): ?>
                    <?= e((string) $active_category['description']) ?>
                <?php elseif ($active_category !== null): ?>
                    Explore our <?= e(strtolower((string) $active_category['name'])) ?> selection. Add pieces to your order list and continue on WhatsApp.
                <?php else: ?>
                    Browse every tile, tap, sanitary piece and accessory in the collection. Filter by category or search for a specific finish.
                <?php endif; ?>
            </p>
        </div>
    </section>

    <section class="shop-section">
        <div class="container">
            <div class="filter-overlay" data-filters-overlay hidden></div>

            <div class="shop-layout">
                <aside class="shop-filters" id="shop-filters" aria-label="Product filters">
                    <div class="filters-head">
                        <h2>Filters</h2>
                        <button class="icon-btn filters-close" type="button" data-filters-close aria-label="Close filters">
                            <?= icon('close') ?>
                        </button>
                    </div>

                    <div class="filter-group">
                        <h3>Search</h3>
                        <form class="search-form" method="get" action="<?= e(url('products.php')) ?>">
                            <?php if ($category_slug !== ''): ?>
                                <input type="hidden" name="category" value="<?= e($category_slug) ?>">
                            <?php endif; ?>
                            <?php if ($sort !== 'recommended'): ?>
                                <input type="hidden" name="sort" value="<?= e($sort) ?>">
                            <?php endif; ?>
                            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Tiles, taps, basins…" aria-label="Search products">
                            <button type="submit" aria-label="Search"><?= icon('search') ?></button>
                        </form>
                        <?php if ($search !== ''): ?>
                            <p class="field-hint" style="margin-top:8px;">
                                <a class="text-link" href="<?= e($make_url(['q' => ''])) ?>">Clear search</a>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="filter-group">
                        <h3>Categories</h3>
                        <ul class="filter-list">
                            <li>
                                <a class="<?= $active_category === null ? 'is-active' : '' ?>" href="<?= e($make_url(['category' => ''])) ?>">
                                    <span>All Products</span>
                                    <span class="filter-list__count"><?= $total_catalogue ?></span>
                                </a>
                            </li>
                            <?php foreach ($categories as $category): ?>
                                <li>
                                    <a class="<?= $active_category !== null && (int) $active_category['id'] === (int) $category['id'] ? 'is-active' : '' ?>"
                                       href="<?= e($make_url(['category' => (string) $category['slug']])) ?>">
                                        <span><?= e((string) $category['name']) ?></span>
                                        <span class="filter-list__count"><?= (int) ($category['product_count'] ?? 0) ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div class="filter-note">
                        <strong>Need help choosing?</strong>
                        Tell us about your space and we will help you match tiles, taps and finishes.
                        <?php if ($help_wa !== null): ?>
                            <a class="text-link" style="margin-top:10px;" href="<?= e($help_wa) ?>" target="_blank" rel="noopener">Ask on WhatsApp <?= icon('arrow-right') ?></a>
                        <?php else: ?>
                            <a class="text-link" style="margin-top:10px;" href="<?= e(url('contact.php')) ?>">Contact our team <?= icon('arrow-right') ?></a>
                        <?php endif; ?>
                    </div>
                </aside>

                <div class="shop-main">
                    <div class="shop-toolbar">
                        <p class="shop-toolbar__count">
                            <?php if ($total_products > 0): ?>
                                Showing <strong><?= $offset + 1 ?>–<?= min($offset + $per_page, $total_products) ?></strong>
                                of <strong><?= $total_products ?></strong> products
                            <?php else: ?>
                                <strong>0</strong> products
                            <?php endif; ?>
                        </p>

                        <div class="shop-toolbar__actions">
                            <button class="filter-toggle" type="button" data-filters-open aria-controls="shop-filters" aria-expanded="false">
                                <?= icon('filter') ?> Filters
                            </button>

                            <form class="sort-form" method="get" action="<?= e(url('products.php')) ?>">
                                <?php if ($category_slug !== ''): ?>
                                    <input type="hidden" name="category" value="<?= e($category_slug) ?>">
                                <?php endif; ?>
                                <?php if ($search !== ''): ?>
                                    <input type="hidden" name="q" value="<?= e($search) ?>">
                                <?php endif; ?>
                                <label for="sort">Sort by</label>
                                <select name="sort" id="sort">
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
                        <div class="shop-grid">
                            <?php foreach ($products as $card_product): ?>
                                <?php include __DIR__ . '/includes/product-card.php'; ?>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($total_pages > 1): ?>
                            <nav class="pagination" aria-label="Product pages">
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
                                <?php if ($search !== ''): ?>
                                    We could not find products matching “<?= e($search) ?>”. Try a different term or browse the full catalogue.
                                <?php else: ?>
                                    There are no products in this category yet. Browse the full catalogue or contact our team for help.
                                <?php endif; ?>
                            </p>
                            <a class="btn btn--gold" href="<?= e(url('products.php')) ?>">View all products</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
