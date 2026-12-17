<?php
require_once dirname(__DIR__) . '/includes/init.php';
require_admin();

$page_title = 'Add Product';
$active_admin = 'products';

$categories = get_categories();

$is_edit = false;
$id = safe_int($_GET['id'] ?? 0);

$product = [
    'id' => 0,
    'category_id' => 0,
    'department' => null,
    'subcategory' => null,
    'name' => '',
    'slug' => '',
    'sku' => '',
    'short_description' => '',
    'description' => '',
    'price' => null,
    'specifications' => '',
    'image' => null,
    'availability' => 'on_request',
    'is_featured' => 0,
    'is_active' => 1,
];

if ($id > 0) {
    $stmt = db()->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();

    if (!$existing) {
        flash('error', 'That product could not be found.');
        redirect('admin/products.php');
    }

    $product = array_merge($product, $existing);
    $is_edit = true;
    $page_title = 'Edit Product';
}

$errors = [];

if (is_post()) {
    require_csrf();

    $product['name'] = clean_input($_POST['name'] ?? '', 160);
    $product['slug_input'] = clean_input($_POST['slug'] ?? '', 180);
    $product['sku'] = clean_input($_POST['sku'] ?? '', 60);
    $product['category_id'] = safe_int($_POST['category_id'] ?? 0);
    $product['department'] = clean_input($_POST['department'] ?? '', 40);
    if ($product['department'] !== '' && catalogue_department($product['department']) === null) {
        $product['department'] = '';
    }
    $product['subcategory'] = clean_input($_POST['subcategory'] ?? '', 120);
    $product['short_description'] = clean_input($_POST['short_description'] ?? '', 320);
    $product['description'] = clean_input($_POST['description'] ?? '', 8000);
    $product['price_input'] = trim((string) ($_POST['price'] ?? ''));
    $product['specifications'] = clean_input($_POST['specifications'] ?? '', 5000);
    $product['availability'] = clean_input($_POST['availability'] ?? 'on_request', 20);
    $product['is_featured'] = isset($_POST['is_featured']) ? 1 : 0;
    $product['is_active'] = isset($_POST['is_active']) ? 1 : 0;

    if (mb_strlen($product['name']) < 2) {
        $errors[] = 'Please enter the product name.';
    }

    $category_ids = array_map(static fn (array $category): int => (int) $category['id'], $categories);
    if (!in_array((int) $product['category_id'], $category_ids, true)) {
        $errors[] = 'Please choose a category for this product.';
    }

    if ($product['price_input'] !== '') {
        if (!is_numeric($product['price_input']) || (float) $product['price_input'] < 0) {
            $errors[] = 'The price must be a number of zero or more, or left empty for “Request Price”.';
        } elseif ((float) $product['price_input'] > 9999999999.99) {
            $errors[] = 'The price is too large.';
        }
    }

    if (!in_array($product['availability'], ['on_request', 'available', 'limited', 'unavailable'], true)) {
        $errors[] = 'Please choose a valid availability status.';
    }

    $slug = $product['slug_input'] !== '' ? generate_slug($product['slug_input']) : generate_slug($product['name']);
    $slug = unique_product_slug($slug, $is_edit ? (int) $product['id'] : null);

    $new_image_path = null;
    $image_upload = $_FILES['image'] ?? null;
    $has_upload = is_array($image_upload) && (int) ($image_upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

    if ($has_upload) {
        $upload = handle_image_upload($image_upload, 'products');
        if ($upload['ok'] && $upload['path'] !== null) {
            $new_image_path = $upload['path'];
        } else {
            $errors[] = $upload['error'] !== 'no_file' ? $upload['error'] : 'The image could not be uploaded.';
        }
    }

    $remove_image = isset($_POST['remove_image']) && $_POST['remove_image'] === '1';

    if ($errors === []) {
        $image_path = $product['image'] ?? null;

        if ($new_image_path !== null) {
            delete_uploaded_file($image_path);
            $image_path = $new_image_path;
        } elseif ($remove_image) {
            delete_uploaded_file($image_path);
            $image_path = null;
        }

        $price = $product['price_input'] !== '' ? number_format((float) $product['price_input'], 2, '.', '') : null;
        $sku = $product['sku'] !== '' ? $product['sku'] : null;
        $department = $product['department'] !== '' ? $product['department'] : null;
        $subcategory = $product['subcategory'] !== '' ? $product['subcategory'] : null;
        $short = $product['short_description'] !== '' ? $product['short_description'] : null;
        $description = $product['description'] !== '' ? $product['description'] : null;
        $specifications = $product['specifications'] !== '' ? $product['specifications'] : null;

        try {
            if ($is_edit) {
                $stmt = db()->prepare(
                    'UPDATE products SET category_id = ?, department = ?, subcategory = ?, name = ?, slug = ?, sku = ?,
                        short_description = ?, description = ?, price = ?, specifications = ?, image = ?, availability = ?,
                        is_featured = ?, is_active = ?
                     WHERE id = ?'
                );
                $stmt->execute([
                    (int) $product['category_id'],
                    $department,
                    $subcategory,
                    $product['name'],
                    $slug,
                    $sku,
                    $short,
                    $description,
                    $price,
                    $specifications,
                    $image_path,
                    $product['availability'],
                    (int) $product['is_featured'],
                    (int) $product['is_active'],
                    (int) $product['id'],
                ]);
                flash('success', 'Product updated successfully.');
            } else {
                $stmt = db()->prepare(
                    'INSERT INTO products (category_id, department, subcategory, name, slug, sku, short_description, description, price,
                        specifications, image, availability, is_featured, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    (int) $product['category_id'],
                    $department,
                    $subcategory,
                    $product['name'],
                    $slug,
                    $sku,
                    $short,
                    $description,
                    $price,
                    $specifications,
                    $image_path,
                    $product['availability'],
                    (int) $product['is_featured'],
                    (int) $product['is_active'],
                ]);
                flash('success', 'Product added to the catalogue.');
            }

            redirect('admin/products.php');
        } catch (Throwable $e) {
            error_log('[NOVA TILES] Product save failed: ' . $e->getMessage());
            if ($new_image_path !== null) {
                delete_uploaded_file($new_image_path);
            }
            $errors[] = 'The product could not be saved. Please try again.';
        }
    }

    $product['price'] = $product['price_input'] !== '' ? $product['price_input'] : null;
}

$image_preview = image_url($product['image'] ?? null);

$type_options = [];
foreach (catalogue_departments() as $dept_slug => $dept_def) {
    foreach (catalogue_department_types($dept_slug) as $type_option) {
        $type_options[$type_option] = $type_option;
    }
}
try {
    $db_types = db()->query(
        'SELECT DISTINCT subcategory FROM products
         WHERE subcategory IS NOT NULL AND subcategory <> "" ORDER BY subcategory ASC'
    )->fetchAll(PDO::FETCH_COLUMN);
    foreach ($db_types as $type_option) {
        $type_option = (string) $type_option;
        if ($type_option !== '') {
            $type_options[$type_option] = $type_option;
        }
    }
} catch (Throwable $e) {
    error_log('[NOVA TILES] Type suggestions failed: ' . $e->getMessage());
}
asort($type_options, SORT_NATURAL | SORT_FLAG_CASE);

require __DIR__ . '/includes/header.php';
?>

<div class="admin-head">
    <div>
        <p class="admin-head__eyebrow">Catalogue / <?= $is_edit ? 'Edit' : 'New' ?></p>
        <h1><?= $is_edit ? 'Edit Product' : 'Add Product' ?></h1>
        <p><?= $is_edit ? 'Update the details, pricing and imagery for this product.' : 'Create a new product for the catalogue. Prices can be left empty and quoted on request.' ?></p>
    </div>
    <div class="admin-head__actions">
        <a class="btn btn--outline" href="<?= e(url('admin/products.php')) ?>"><?= icon('arrow-right') ?> Back to Products</a>
    </div>
</div>

<?php if ($errors): ?>
    <div class="admin-error">
        <?= icon('close') ?>
        <div>
            <strong>Please check the following:</strong>
            <ul style="margin:6px 0 0;padding-left:18px;">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<form class="admin-form" method="post" action="<?= e(url('admin/product-form.php' . ($is_edit ? '?id=' . (int) $product['id'] : ''))) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="two-col">
        <div>
            <div class="admin-card">
                <div class="card-head">
                    <div>
                        <h2>Product Details</h2>
                        <p>The information customers see on the product page.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="form-grid">
                        <div class="form-field form-field--full">
                            <label for="name">Product Name</label>
                            <input type="text" id="name" name="name" value="<?= e((string) $product['name']) ?>" required maxlength="160" placeholder="e.g. Ivory Polished Porcelain Floor Tile">
                        </div>

                        <div class="form-field form-field--full">
                            <label for="slug">URL Slug <span class="optional">optional</span></label>
                            <input type="text" id="slug" name="slug" value="<?= e((string) ($product['slug_input'] ?? $product['slug'])) ?>" maxlength="180" placeholder="ivory-polished-porcelain-floor-tile">
                            <p class="field-help">Leave blank to generate automatically. Used in the product page address.</p>
                        </div>

                        <div class="form-field form-field--full">
                            <label for="short_description">Short Description</label>
                            <input type="text" id="short_description" name="short_description" value="<?= e((string) $product['short_description']) ?>" maxlength="320" placeholder="One concise sentence for product cards and meta description.">
                            <p class="field-help">Up to 320 characters. Shown on product cards.</p>
                        </div>

                        <div class="form-field form-field--full">
                            <label for="description">Full Description</label>
                            <textarea id="description" name="description" rows="6" placeholder="Describe the finish, application and character of the product."><?= e((string) $product['description']) ?></textarea>
                        </div>

                        <div class="form-field form-field--full">
                            <label for="specifications">Specifications</label>
                            <textarea id="specifications" name="specifications" rows="6" placeholder="One specification per line, e.g.&#10;Size: 600 x 600 mm&#10;Finish: Polished&#10;Material: Porcelain"><?= e((string) $product['specifications']) ?></textarea>
                            <p class="field-help">One specification per line. Each line appears as a detail on the product page.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <div class="admin-card">
                <div class="card-head">
                    <div>
                        <h2>Organisation</h2>
                        <p>Catalogue placement and visibility.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="form-field">
                        <label for="category_id">Category</label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Select a category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= (int) $category['id'] ?>" <?= (int) $product['category_id'] === (int) $category['id'] ? 'selected' : '' ?>>
                                    <?= e((string) $category['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-field">
                        <label for="department">Main Category / Department</label>
                        <select id="department" name="department">
                            <option value="">None (tiles, accessories &amp; other)</option>
                            <?php foreach (catalogue_departments() as $dept_slug => $dept_def): ?>
                                <option value="<?= e($dept_slug) ?>" <?= (string) $product['department'] === $dept_slug ? 'selected' : '' ?>>
                                    <?= e($dept_def['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="field-help">Places the product inside one of the four main category pages and its type filter.</p>
                    </div>

                    <div class="form-field">
                        <label for="subcategory">Product Type <span class="optional">optional</span></label>
                        <input type="text" id="subcategory" name="subcategory" value="<?= e((string) $product['subcategory']) ?>" list="product-type-options" maxlength="120" placeholder="e.g. Wall-Hung Toilets">
                        <datalist id="product-type-options">
                            <?php foreach ($type_options as $type_option): ?>
                                <option value="<?= e($type_option) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                        <p class="field-help">Used for the type filter and product labels. Pick a listed type or enter your own.</p>
                    </div>

                    <div class="form-field">
                        <label for="sku">SKU <span class="optional">optional</span></label>
                        <input type="text" id="sku" name="sku" value="<?= e((string) $product['sku']) ?>" maxlength="60" placeholder="Internal product code">
                    </div>

                    <div class="form-field">
                        <label class="checkbox-row">
                            <input type="checkbox" name="is_featured" value="1" <?= (int) $product['is_featured'] === 1 ? 'checked' : '' ?>>
                            Feature on the homepage
                        </label>
                        <label class="checkbox-row">
                            <input type="checkbox" name="is_active" value="1" <?= (int) $product['is_active'] === 1 ? 'checked' : '' ?>>
                            Visible on the storefront
                        </label>
                    </div>
                </div>
            </div>

            <div class="admin-card">
                <div class="card-head">
                    <div>
                        <h2>Pricing &amp; Availability</h2>
                        <p>Leave the price empty to request a quotation.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="form-field">
                        <label for="price">Price (KSh) <span class="optional">optional</span></label>
                        <input class="input-narrow" type="number" id="price" name="price" value="<?= e($product['price'] !== null ? (string) $product['price'] : '') ?>" min="0" step="0.01" placeholder="Leave empty for Request Price">
                        <p class="field-help">When empty, the storefront displays “Request Price” and the order is quoted manually.</p>
                    </div>

                    <div class="form-field">
                        <label for="availability">Availability</label>
                        <select id="availability" name="availability">
                            <?php foreach (['on_request', 'available', 'limited', 'unavailable'] as $option): ?>
                                <option value="<?= e($option) ?>" <?= $product['availability'] === $option ? 'selected' : '' ?>>
                                    <?= e(availability_label($option)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="admin-card">
                <div class="card-head">
                    <div>
                        <h2>Product Image</h2>
                        <p>JPG, PNG or WebP up to 4&nbsp;MB.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="image-field">
                        <img class="image-preview" id="product-image-preview" src="<?= e($image_preview) ?>" alt="Product image preview">
                        <div class="image-field__controls">
                            <input type="file" id="product-image" name="image" accept="image/jpeg,image/png,image/webp">
                            <p class="field-help">A landscape image of at least 800&nbsp;px wide works best. Leave blank to keep the current image.</p>

                            <?php if (!empty($product['image'])): ?>
                                <label class="checkbox-row">
                                    <input type="checkbox" name="remove_image" value="1" <?= !empty($_POST['remove_image']) ? 'checked' : '' ?> data-remove-image="product-image-preview">
                                    Remove the current image
                                </label>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="admin-card">
                <div class="card-body">
                    <div class="form-actions">
                        <button class="btn btn--gold" type="submit"><?= icon('check') ?> <?= $is_edit ? 'Save Changes' : 'Add Product' ?></button>
                        <a class="btn btn--outline" href="<?= e(url('admin/products.php')) ?>">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
