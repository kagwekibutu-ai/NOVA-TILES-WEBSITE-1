<?php
require_once dirname(__DIR__) . '/includes/init.php';
require_admin();

$page_title = 'Products';
$active_admin = 'products';

if (is_post()) {
    require_csrf();

    $action = clean_input($_POST['action'] ?? '', 30);
    $id = safe_int($_POST['id'] ?? 0);

    if ($id > 0 && in_array($action, ['toggle_active', 'delete'], true)) {
        try {
            if ($action === 'toggle_active') {
                $stmt = db()->prepare('UPDATE products SET is_active = 1 - is_active WHERE id = ?');
                $stmt->execute([$id]);
                flash('success', 'Product visibility updated.');
            } else {
                $stmt = db()->prepare('SELECT name, image FROM products WHERE id = ? LIMIT 1');
                $stmt->execute([$id]);
                $product = $stmt->fetch();

                if ($product) {
                    $stmt = db()->prepare('DELETE FROM products WHERE id = ?');
                    $stmt->execute([$id]);
                    delete_uploaded_file($product['image'] ?? null);
                    flash('success', '“' . $product['name'] . '” was deleted.');
                } else {
                    flash('error', 'That product no longer exists.');
                }
            }
        } catch (Throwable $e) {
            error_log('[NOVA TILES] Product action failed: ' . $e->getMessage());
            flash('error', 'The action could not be completed. Please try again.');
        }
    }

    redirect('admin/products.php');
}

$categories = get_categories();

$q = trim(clean_input($_GET['q'] ?? '', 120));
$category_id = safe_int($_GET['category'] ?? 0);
$department = clean_input($_GET['department'] ?? '', 40);
if ($department !== '' && catalogue_department($department) === null) {
    $department = '';
}
$status = clean_input($_GET['status'] ?? '', 20);
$page = max(1, safe_int($_GET['page'] ?? 1, 1));
$per_page = 15;

$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.sku LIKE ? OR p.short_description LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}

if ($category_id > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $category_id;
}

if ($department !== '') {
    $where[] = 'p.department = ?';
    $params[] = $department;
}

if ($status === 'active') {
    $where[] = 'p.is_active = 1';
} elseif ($status === 'inactive') {
    $where[] = 'p.is_active = 0';
} elseif ($status === 'featured') {
    $where[] = 'p.is_featured = 1';
}

$where_sql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

$total = 0;
$products = [];

try {
    $count = db()->prepare('SELECT COUNT(*) FROM products p' . $where_sql);
    $count->execute($params);
    $total = (int) $count->fetchColumn();

    $pages = max(1, (int) ceil($total / $per_page));
    $page = min($page, $pages);
    $offset = ($page - 1) * $per_page;

    $stmt = db()->prepare(
        'SELECT p.*, c.name AS category_name
         FROM products p
         JOIN product_categories c ON c.id = p.category_id' . $where_sql . '
         ORDER BY p.id DESC
         LIMIT ' . $per_page . ' OFFSET ' . $offset
    );
    $stmt->execute($params);
    $products = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('[NOVA TILES] Product list failed: ' . $e->getMessage());
    flash('error', 'The product list could not be loaded.');
}

$pages = $pages ?? 1;
$query_params = array_filter(
    ['q' => $q, 'category' => $category_id > 0 ? $category_id : '', 'department' => $department, 'status' => $status !== '' ? $status : ''],
    static fn ($value): bool => $value !== ''
);
$page_link = static function (int $target) use ($query_params): string {
    $query_params['page'] = $target;
    return url('admin/products.php?' . http_build_query($query_params));
};

require __DIR__ . '/includes/header.php';
?>

<div class="admin-head">
    <div>
        <p class="admin-head__eyebrow">Catalogue</p>
        <h1>Products</h1>
        <p><?= (int) $total ?> product<?= $total === 1 ? '' : 's' ?> in the catalogue. Prices left empty display “Request Price” on the storefront.</p>
    </div>
    <div class="admin-head__actions">
        <a class="btn btn--gold" href="<?= e(url('admin/product-form.php')) ?>"><?= icon('plus') ?> Add Product</a>
    </div>
</div>

<div class="admin-card">
    <div class="admin-toolbar">
        <form method="get" action="<?= e(url('admin/products.php')) ?>">
            <label class="search-input">
                <?= icon('search') ?>
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search products or SKU" aria-label="Search products">
            </label>

            <select name="category" aria-label="Filter by category">
                <option value="">All categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= $category_id === (int) $category['id'] ? 'selected' : '' ?>>
                        <?= e((string) $category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="department" aria-label="Filter by main category">
                <option value="">All main categories</option>
                <?php foreach (catalogue_departments() as $dept_slug => $dept_def): ?>
                    <option value="<?= e($dept_slug) ?>" <?= $department === $dept_slug ? 'selected' : '' ?>>
                        <?= e($dept_def['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="status" aria-label="Filter by status">
                <option value="">Any status</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                <option value="featured" <?= $status === 'featured' ? 'selected' : '' ?>>Featured</option>
            </select>

            <button class="btn btn--dark btn--sm" type="submit"><?= icon('filter') ?> Filter</button>

            <?php if ($q !== '' || $category_id > 0 || $department !== '' || $status !== ''): ?>
                <a class="btn btn--outline btn--sm" href="<?= e(url('admin/products.php')) ?>">Reset</a>
            <?php endif; ?>

            <span class="spacer"></span>
        </form>
    </div>

    <?php if ($products): ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Availability</th>
                        <th>Status</th>
                        <th>Updated</th>
                        <th class="align-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td>
                                <div class="cell-product">
                                    <img class="thumb" src="<?= e(image_url($product['image'] ?? null)) ?>" alt="" loading="lazy">
                                    <div>
                                        <strong><?= e((string) $product['name']) ?></strong>
                                        <small><?= e((string) $product['slug']) ?></small>
                                        <?php if ((int) $product['is_featured'] === 1): ?>
                                            <span class="pill pill--featured" style="margin-top:4px;">Featured</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?= e((string) $product['category_name']) ?>
                                <?php
                                $dept_name = $product['department'] !== null && catalogue_department((string) $product['department']) !== null
                                    ? catalogue_department((string) $product['department'])['name']
                                    : '';
                                if ($dept_name !== '' || $product['subcategory'] !== null):
                                ?>
                                    <small class="muted" style="display:block;">
                                        <?= e($dept_name) ?><?= $dept_name !== '' && $product['subcategory'] !== null ? ' · ' : '' ?><?= e((string) ($product['subcategory'] ?? '')) ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td><?= e($product['price'] !== null ? format_price($product['price']) : 'Request Price') ?></td>
                            <td><span class="pill pill--<?= e((string) $product['availability']) ?>"><?= e(availability_label($product['availability'])) ?></span></td>
                            <td><span class="pill pill--<?= (int) $product['is_active'] === 1 ? 'active' : 'inactive' ?>"><?= (int) $product['is_active'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                            <td class="muted"><?= e(date('j M Y', strtotime((string) $product['updated_at']))) ?></td>
                            <td class="cell-actions">
                                <a class="icon-btn" href="<?= e(url('product.php?slug=' . rawurlencode((string) $product['slug']))) ?>" target="_blank" rel="noopener" title="View on storefront" aria-label="View <?= e((string) $product['name']) ?> on the storefront"><?= icon('eye') ?></a>
                                <a class="icon-btn" href="<?= e(url('admin/product-form.php?id=' . (int) $product['id'])) ?>" title="Edit product" aria-label="Edit <?= e((string) $product['name']) ?>"><?= icon('design') ?></a>
                                <form method="post" action="<?= e(url('admin/products.php')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_active">
                                    <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                    <button class="icon-btn" type="submit" title="<?= (int) $product['is_active'] === 1 ? 'Deactivate' : 'Activate' ?>" aria-label="<?= (int) $product['is_active'] === 1 ? 'Deactivate' : 'Activate' ?> <?= e((string) $product['name']) ?>">
                                        <?= icon((int) $product['is_active'] === 1 ? 'close' : 'check') ?>
                                    </button>
                                </form>
                                <form method="post" action="<?= e(url('admin/products.php')) ?>" data-confirm="Delete “<?= e((string) $product['name']) ?>” permanently? This cannot be undone.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                    <button class="icon-btn icon-btn--danger" type="submit" title="Delete product" aria-label="Delete <?= e((string) $product['name']) ?>"><?= icon('trash') ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="pagination" aria-label="Product pages">
                <?php if ($page > 1): ?>
                    <a href="<?= e($page_link($page - 1)) ?>" aria-label="Previous page">‹</a>
                <?php else: ?>
                    <span class="is-disabled">‹</span>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="is-current" aria-current="page"><?= $i ?></span>
                    <?php else: ?>
                        <a href="<?= e($page_link($i)) ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $pages): ?>
                    <a href="<?= e($page_link($page + 1)) ?>" aria-label="Next page">›</a>
                <?php else: ?>
                    <span class="is-disabled">›</span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <div class="table-empty">
            <?= icon('box') ?>
            <p>
                <?= ($q !== '' || $category_id > 0 || $status !== '') ? 'No products match these filters.' : 'Your catalogue is empty. Add your first product to get started.' ?>
            </p>
            <?php if ($q === '' && $category_id === 0 && $status === ''): ?>
                <a class="btn btn--gold btn--sm" href="<?= e(url('admin/product-form.php')) ?>"><?= icon('plus') ?> Add Product</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
