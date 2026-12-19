-- ============================================================
-- NOVA TILES — Database schema and seed data
-- ------------------------------------------------------------
-- HOW TO IMPORT (XAMPP / phpMyAdmin):
--   1. Start Apache and MySQL from the XAMPP Control Panel.
--   2. Open http://localhost/phpmyadmin
--   3. Click "Import", choose this file and press "Go".
--   (Or from a terminal: mysql -u root < database.sql)
--
-- Default admin username: admin
-- Change the password after first login from Admin → Account.
--
-- NOTE: Office phone (0793947137) and WhatsApp (+254793947137) are seeded
-- below. Email is left empty; update any office details in Admin → Settings.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS nova_tiles
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE nova_tiles;

DROP TABLE IF EXISTS testimonials;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS product_categories;
DROP TABLE IF EXISTS admin_users;
DROP TABLE IF EXISTS site_settings;
DROP TABLE IF EXISTS contact_messages;

-- ------------------------------------------------------------
-- Admin users
-- ------------------------------------------------------------
CREATE TABLE admin_users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(60) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(190) DEFAULT NULL,
    full_name VARCHAR(120) DEFAULT NULL,
    last_login_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Product categories
-- ------------------------------------------------------------
CREATE TABLE product_categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(140) NOT NULL,
    category_group VARCHAR(100) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    image VARCHAR(255) DEFAULT NULL,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_category_slug (slug),
    KEY idx_category_featured (is_featured)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Products
-- ------------------------------------------------------------
CREATE TABLE products (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id INT UNSIGNED NOT NULL,
    subcategory VARCHAR(120) DEFAULT NULL,
    department VARCHAR(40) DEFAULT NULL,
    name VARCHAR(160) NOT NULL,
    slug VARCHAR(180) NOT NULL,
    sku VARCHAR(60) DEFAULT NULL,
    short_description VARCHAR(320) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    price DECIMAL(12,2) DEFAULT NULL,
    specifications TEXT DEFAULT NULL,
    image VARCHAR(255) DEFAULT NULL,
    availability ENUM('on_request','available','limited','unavailable') NOT NULL DEFAULT 'on_request',
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_product_slug (slug),
    KEY idx_product_category (category_id),
    KEY idx_product_active (is_active),
    KEY idx_product_featured (is_featured),
    KEY idx_product_department (department),
    KEY idx_product_subcategory (subcategory),
    CONSTRAINT fk_product_category FOREIGN KEY (category_id)
        REFERENCES product_categories (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Customers (captured during checkout, no accounts)
-- ------------------------------------------------------------
CREATE TABLE customers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(120) NOT NULL,
    phone VARCHAR(40) NOT NULL,
    phone_normalized VARCHAR(20) NOT NULL,
    email VARCHAR(190) DEFAULT NULL,
    location VARCHAR(190) DEFAULT NULL,
    preferred_contact ENUM('whatsapp','phone_call','sms','email') NOT NULL DEFAULT 'whatsapp',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_customer_phone (phone_normalized)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Orders
-- ------------------------------------------------------------
CREATE TABLE orders (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_ref VARCHAR(24) NOT NULL,
    view_token CHAR(32) NOT NULL,
    customer_id INT UNSIGNED DEFAULT NULL,
    customer_name VARCHAR(120) NOT NULL,
    customer_phone VARCHAR(40) NOT NULL,
    phone_normalized VARCHAR(20) NOT NULL,
    customer_email VARCHAR(190) DEFAULT NULL,
    customer_location VARCHAR(190) DEFAULT NULL,
    preferred_contact ENUM('whatsapp','phone_call','sms','email') NOT NULL DEFAULT 'whatsapp',
    fulfillment_method ENUM('delivery','pickup') NOT NULL DEFAULT 'delivery',
    notes TEXT DEFAULT NULL,
    subtotal DECIMAL(12,2) DEFAULT NULL,
    total_items INT UNSIGNED NOT NULL DEFAULT 0,
    has_unpriced_items TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('new','contacted','quotation_sent','confirmed','processing','completed','cancelled')
        NOT NULL DEFAULT 'new',
    admin_notes TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_order_ref (order_ref),
    UNIQUE KEY uq_order_token (view_token),
    KEY idx_order_status (status),
    KEY idx_order_created (created_at),
    KEY idx_order_phone (phone_normalized),
    CONSTRAINT fk_order_customer FOREIGN KEY (customer_id)
        REFERENCES customers (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Order items (snapshot of the product at time of order)
-- ------------------------------------------------------------
CREATE TABLE order_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED DEFAULT NULL,
    product_name VARCHAR(160) NOT NULL,
    category_name VARCHAR(120) NOT NULL,
    subcategory VARCHAR(120) DEFAULT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    specifications TEXT DEFAULT NULL,
    unit_price DECIMAL(12,2) DEFAULT NULL,
    line_total DECIMAL(12,2) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_item_order (order_id),
    CONSTRAINT fk_item_order FOREIGN KEY (order_id)
        REFERENCES orders (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_item_product FOREIGN KEY (product_id)
        REFERENCES products (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Customer testimonials (one per completed order, moderated)
-- ------------------------------------------------------------
CREATE TABLE testimonials (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id INT UNSIGNED NOT NULL,
    customer_name VARCHAR(120) NOT NULL,
    display_name VARCHAR(80) NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    title VARCHAR(140) DEFAULT NULL,
    message TEXT NOT NULL,
    is_approved TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_testimonial_order (order_id),
    KEY idx_testimonial_approved (is_approved, created_at),
    CONSTRAINT fk_testimonial_order FOREIGN KEY (order_id)
        REFERENCES orders (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Site settings
-- ------------------------------------------------------------
CREATE TABLE site_settings (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    setting_key VARCHAR(80) NOT NULL,
    setting_value TEXT DEFAULT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_setting_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Contact messages
-- ------------------------------------------------------------
CREATE TABLE contact_messages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(40) DEFAULT NULL,
    subject VARCHAR(160) DEFAULT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_message_read (is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Admin account: admin / NovaTiles@2026
INSERT INTO admin_users (id, username, password_hash, email, full_name) VALUES
(1, 'admin', '$2y$12$4.e9OpNK4K4SH5Sui0hM4OWIrmLK7Eu.VVL9.JV6wGftOapATnpk6', NULL, 'NOVA TILES Administrator');

-- Categories
INSERT INTO product_categories
    (id, name, slug, category_group, description, image, is_featured, sort_order)
VALUES
(1, 'Floor Tiles', 'floor-tiles', 'Floor & Wall Tiles',
 'Porcelain, ceramic and stone-effect floor tiles for living areas, hallways, kitchens and outdoor spaces.',
 'assets/images/categories/floor-tiles.jpg', 1, 1),
(2, 'Wall Tiles', 'wall-tiles', 'Floor & Wall Tiles',
 'Gloss, matte and decorative wall tiles for bathrooms, kitchens and statement feature walls.',
 'assets/images/categories/wall-tiles.jpg', 0, 2),
(3, 'Wooden Tiles', 'wooden-tiles', 'Wooden & Marble-Effect Tiles',
 'Wood-effect porcelain tiles that bring the warmth of timber with the practicality of porcelain.',
 'assets/images/categories/wooden-tiles.jpg', 0, 3),
(4, 'Marble-Effect Tiles', 'marble-effect-tiles', 'Wooden & Marble-Effect Tiles',
 'Marble-inspired finishes with veining and movement for floors, walls and bathrooms.',
 'assets/images/categories/marble-effect-tiles.jpg', 1, 4),
(5, 'Bathroom Taps', 'bathroom-taps', 'Bathroom Taps',
 'Basin mixers, wall-mounted taps and mixer styles in chrome, black and brushed brass.',
 'assets/images/categories/bathroom-taps.jpg', 1, 5),
(6, 'Kitchen Taps', 'kitchen-taps', 'Kitchen Taps & Sinks',
 'Pull-out, gooseneck and mixer kitchen taps in contemporary finishes.',
 'assets/images/categories/kitchen-taps.jpg', 0, 6),
(7, 'Sinks & Washbasins', 'sinks-washbasins', 'Kitchen Taps & Sinks',
 'Kitchen sinks, countertop basins, pedestal basins and washbasins for modern interiors.',
 'assets/images/categories/sinks-washbasins.jpg', 0, 7),
(8, 'Toilets & Sanitary Ware', 'toilets-sanitary-ware', 'Sanitary Ware, Showers & Bathroom Cabinetry',
 'Toilets, bathtubs, shower systems and bathroom cabinetry for complete bathroom schemes.',
 'assets/images/categories/toilets-sanitary-ware.jpg', 0, 8),
(9, 'Shower Equipment', 'shower-equipment', 'Sanitary Ware, Showers & Bathroom Cabinetry',
 'Walk-in enclosures, rainfall heads and exposed shower mixers for modern bathrooms.',
 'assets/images/categories/shower-equipment.jpg', 0, 9),
(10, 'Bathroom Accessories', 'bathroom-accessories', 'Bathroom & Washroom Accessories',
 'Mirrors, bathroom sets and finishing accessories to complete the space.',
 'assets/images/categories/bathroom-accessories.jpg', 0, 10),
(11, 'Washroom Equipment', 'washroom-equipment', 'Bathroom & Washroom Accessories',
 'Towel holders, soap dispensers and practical washroom details.',
 'assets/images/categories/washroom-equipment.jpg', 0, 11),
(12, 'Tile Adhesive', 'tile-adhesive', 'Tiles & Fixing',
 'High-strength tile adhesive for fixing floor and wall tiles with a strong, lasting bond.',
 'assets/images/categories/tile-adhesive.png', 0, 12);

-- Products
INSERT INTO products
    (id, category_id, department, subcategory, name, slug, sku, short_description, description, price, specifications, image, availability, is_featured, is_active)
VALUES
(1, 1, NULL, 'Floor Tiles', 'Ivory Polished Porcelain Floor Tile', 'ivory-polished-porcelain-floor-tile', NULL, 'A luminous ivory porcelain tile with a polished, reflective finish for bright, seamless floors.', 'Bring a sense of openness to living areas and hallways with a polished porcelain floor tile in a soft ivory tone. Its smooth surface reflects light beautifully and pairs effortlessly with both warm and cool interior palettes.', NULL, NULL, 'assets/images/products/ivory-polished-porcelain-floor-tile.jpg', 'on_request', 0, 1),
(2, 1, NULL, 'Floor Tiles', 'Grey Stone-Effect Outdoor Tile', 'grey-stone-effect-outdoor-tile', NULL, 'A durable stone-effect tile designed for terraces, patios and outdoor living areas.', 'A restrained grey stone-effect finish for outdoor spaces. The structured surface and neutral tone work well with modern architecture, garden furniture and natural planting.', NULL, NULL, 'assets/images/products/grey-stone-effect-outdoor-tile.jpg', 'on_request', 0, 1),
(3, 1, NULL, 'Floor Tiles', 'Charcoal Matte Ceramic Floor Tile', 'charcoal-matte-ceramic-floor-tile', NULL, 'Deep charcoal matte ceramic for grounded, contemporary floors.', 'A matte charcoal tile that adds depth and definition to modern interiors. The low-sheen finish is a refined choice for living spaces, corridors and commercial interiors.', NULL, NULL, 'assets/images/products/charcoal-matte-ceramic-floor-tile.jpg', 'on_request', 0, 1),
(4, 2, NULL, 'Wall Tiles', 'White Gloss Ceramic Wall Tile', 'white-gloss-ceramic-wall-tile', NULL, 'A crisp white gloss wall tile for clean, light-filled bathrooms and kitchens.', 'Classic white ceramic with a gloss finish, designed to brighten walls and create a calm, seamless backdrop. Suited to bathrooms, kitchens and utility spaces.', NULL, NULL, 'assets/images/products/white-gloss-ceramic-wall-tile.jpg', 'on_request', 0, 1),
(5, 2, NULL, 'Wall Tiles', 'Sage Green Gloss Wall Tile', 'sage-green-gloss-wall-tile', NULL, 'A soft sage green tile that brings colour and character to feature walls.', 'An understated green wall tile with a glossy finish, ideal for bathroom feature walls, splashbacks and powder rooms. A subtle way to introduce colour into a modern interior.', NULL, NULL, 'assets/images/products/sage-green-gloss-wall-tile.jpg', 'on_request', 0, 1),
(6, 2, NULL, 'Wall Tiles', 'Monochrome Patterned Decorative Tile', 'monochrome-patterned-decorative-tile', NULL, 'Graphic black-and-white patterning for expressive feature walls.', 'A decorative tile with a monochrome pattern that adds movement and personality to a room. Use it as a shower feature, a splashback or a considered accent within a neutral scheme.', NULL, NULL, 'assets/images/products/monochrome-patterned-decorative-tile.jpg', 'on_request', 0, 1),
(7, 3, NULL, 'Wooden Tiles', 'Natural Oak Wood-Effect Tile', 'natural-oak-wood-effect-tile', NULL, 'The warmth of natural oak with the practicality of porcelain.', 'An oak-effect porcelain tile with a soft natural grain, bringing warmth to floors without the maintenance of timber. A versatile choice for living rooms, bedrooms and open-plan interiors.', NULL, NULL, 'assets/images/products/natural-oak-wood-effect-tile.jpg', 'on_request', 1, 1),
(8, 3, NULL, 'Wooden Tiles', 'Walnut Dark Wood-Effect Tile', 'walnut-dark-wood-effect-tile', NULL, 'Rich walnut tones for deeper, more dramatic floors.', 'A dark wood-effect tile with a deep walnut character. Its rich tone grounds larger spaces and pairs well with lighter walls, brass details and textured fabrics.', NULL, NULL, 'assets/images/products/walnut-dark-wood-effect-tile.jpg', 'on_request', 0, 1),
(9, 3, NULL, 'Wooden Tiles', 'Textured Ash Wood-Effect Tile', 'textured-ash-wood-effect-tile', NULL, 'A tactile ash-effect finish with subtle texture and movement.', 'Designed to echo the look of natural ash, this textured wood-effect tile adds tactile interest underfoot. A contemporary alternative to timber for busy interiors.', NULL, NULL, 'assets/images/products/textured-ash-wood-effect-tile.jpg', 'on_request', 0, 1),
(10, 4, NULL, 'Marble-Effect Tiles', 'Calacatta White Marble-Effect Tile', 'calacatta-white-marble-effect-tile', NULL, 'Soft white marble-effect porcelain with delicate grey veining.', 'A marble-effect tile inspired by classic white marble, with fine grey veining that brings a sense of quiet luxury. Suited to floors, walls and statement bathroom schemes.', NULL, NULL, 'assets/images/products/calacatta-white-marble-effect-tile.jpg', 'on_request', 1, 1),
(11, 4, NULL, 'Marble-Effect Tiles', 'Nero Gold Marble-Effect Tile', 'nero-gold-marble-effect-tile', NULL, 'A dramatic black marble-effect tile with warm gold veining.', 'Deep black marble-effect porcelain crossed with warm metallic veining. A bold finish for feature walls, vanity areas and interiors with a more nocturnal mood.', NULL, NULL, 'assets/images/products/nero-gold-marble-effect-tile.jpg', 'on_request', 0, 1),
(12, 4, NULL, 'Marble-Effect Tiles', 'Verde Green Marble-Effect Tile', 'verde-green-marble-effect-tile', NULL, 'A distinctive green marble-effect finish for spa-like spaces.', 'An elegant green marble-effect tile with natural movement and depth. Ideal for bathroom walls and floors, bringing a calm, considered feel to the room.', NULL, NULL, 'assets/images/products/verde-green-marble-effect-tile.jpg', 'on_request', 0, 1),
(13, 5, 'taps', 'Single-Lever Mixer Taps', 'Chrome Single-Lever Basin Mixer', 'chrome-single-lever-basin-mixer', NULL, 'A clean chrome basin mixer with a smooth single-lever control.', 'A contemporary chrome basin tap with a single-lever handle for easy temperature and flow control. Its simple, balanced profile works with modern and transitional bathrooms alike.', NULL, NULL, 'assets/images/products/chrome-single-lever-basin-mixer.jpg', 'on_request', 1, 1),
(14, 5, 'taps', 'Tall Basin Taps', 'Matte Black Tall Basin Mixer', 'matte-black-tall-basin-mixer', NULL, 'A tall matte black mixer for vessel basins and modern bathrooms.', 'A tall basin mixer in a soft matte black finish, designed for countertop basins and contemporary vanity setups. Its darker tone adds definition to light bathrooms.', NULL, NULL, 'assets/images/products/matte-black-tall-basin-mixer.jpg', 'on_request', 0, 1),
(15, 5, 'taps', 'Bathroom Basin Taps', 'Brushed Brass Tall Basin Mixer', 'brushed-brass-tall-basin-mixer', NULL, 'Warm brushed brass for a refined, tactile bathroom detail.', 'A tall basin mixer in a brushed brass finish, bringing warmth and a subtle golden accent to modern bathrooms. Pairs beautifully with stone, marble and timber finishes.', NULL, NULL, 'assets/images/products/brushed-brass-tall-basin-mixer.jpg', 'on_request', 0, 1),
(16, 6, 'taps', 'Pull-Out Kitchen Taps', 'Chrome Pull-Out Kitchen Mixer', 'chrome-pull-out-kitchen-mixer', NULL, 'A practical pull-out kitchen mixer in polished chrome.', 'A pull-out kitchen tap designed for everyday flexibility, with a chrome finish that suits both modern and classic kitchens. The extendable head makes rinsing and filling easier.', NULL, NULL, 'assets/images/products/chrome-pull-out-kitchen-mixer.jpg', 'on_request', 0, 1),
(17, 6, 'taps', 'Kitchen Sink Taps', 'Brushed Nickel Gooseneck Kitchen Tap', 'brushed-nickel-gooseneck-kitchen-tap', NULL, 'A graceful gooseneck kitchen tap with a brushed nickel finish.', 'A tall gooseneck kitchen mixer with a brushed nickel finish, offering generous clearance for washing and filling. A refined, understated choice for contemporary kitchens.', NULL, NULL, 'assets/images/products/brushed-nickel-gooseneck-kitchen-tap.jpg', 'on_request', 0, 1),
(18, 6, 'taps', 'Kitchen Sink Taps', 'Matte Black Kitchen Sink Mixer', 'matte-black-kitchen-sink-mixer', NULL, 'A matte black kitchen mixer for a confident modern statement.', 'A matte black kitchen tap with a clean, architectural silhouette. Its deep finish contrasts beautifully with stone countertops and pale cabinetry.', NULL, NULL, 'assets/images/products/matte-black-kitchen-sink-mixer.jpg', 'on_request', 0, 1),
(19, 7, 'basins', 'Kitchen Sinks', 'Black Composite Kitchen Sink', 'black-composite-kitchen-sink', NULL, 'A dark composite sink for a sleek, contemporary kitchen.', 'A composite kitchen sink with a deep black finish and practical proportions. The darker tone brings a modern edge to kitchen islands and worktops.', NULL, NULL, 'assets/images/products/black-composite-kitchen-sink.jpg', 'on_request', 0, 1),
(20, 7, 'basins', 'Countertop Basins', 'Stone-Effect Countertop Basin', 'stone-effect-countertop-basin', NULL, 'A stone-effect vessel basin with a natural, sculptural presence.', 'A countertop basin with a soft stone-effect finish, designed to sit above the vanity surface as a quiet focal point. Its organic texture pairs naturally with timber, marble and warm neutral schemes.', NULL, NULL, 'assets/images/products/stone-effect-countertop-basin.jpg', 'on_request', 0, 1),
(21, 7, 'basins', 'Pedestal Wash Basins', 'White Pedestal Washbasin', 'white-pedestal-washbasin', NULL, 'A classic white pedestal basin for bathrooms and guest washrooms.', 'A clean white pedestal basin with a timeless profile. Its freestanding design suits bathrooms and washrooms where floor space allows a more traditional layout.', NULL, NULL, 'assets/images/products/white-pedestal-washbasin.jpg', 'on_request', 0, 1),
(22, 8, 'toilets', 'Wall-Hung Toilets', 'Wall-Hung Ceramic Toilet', 'wall-hung-ceramic-toilet', NULL, 'A minimal wall-hung toilet for a clean, open bathroom floor.', 'A wall-hung ceramic toilet with a pared-back profile, designed to keep the bathroom floor clear and easy to maintain. A contemporary solution for modern bathrooms.', NULL, NULL, 'assets/images/products/wall-hung-ceramic-toilet.jpg', 'on_request', 0, 1),
(23, 8, NULL, 'Bathtubs', 'Freestanding Oval Bathtub', 'freestanding-oval-bathtub', NULL, 'A sculptural freestanding bathtub for a spa-inspired bathroom.', 'An oval freestanding bathtub with a smooth, generous form. A statement piece for contemporary bathrooms, best paired with stone-effect or marble finishes.', NULL, NULL, 'assets/images/products/freestanding-oval-bathtub.jpg', 'on_request', 0, 1),
(24, 8, NULL, 'Bathroom Vanities', 'Floating Bathroom Vanity Cabinet', 'floating-bathroom-vanity-cabinet', NULL, 'A floating vanity cabinet for a lighter, more spacious bathroom.', 'A wall-mounted vanity cabinet that keeps the floor clear and the room feeling open. Its clean lines and warm finish suit a range of modern bathroom styles.', NULL, NULL, 'assets/images/products/floating-bathroom-vanity-cabinet.jpg', 'on_request', 0, 1),
(25, 9, 'showers', 'Shower Enclosures', 'Frameless Walk-In Shower Enclosure', 'frameless-walk-in-shower-enclosure', NULL, 'A frameless glass enclosure for a seamless walk-in shower.', 'A minimal glass shower enclosure designed to open up the bathroom and let light move through the space. The frameless detailing keeps the focus on the tile and stone finishes.', NULL, NULL, 'assets/images/products/frameless-walk-in-shower-enclosure.jpg', 'on_request', 1, 1),
(26, 9, 'showers', 'Rainfall Showers', 'Round Rainfall Shower Head', 'round-rainfall-shower-head', NULL, 'A generous round rainfall head for a more immersive shower.', 'A round rainfall shower head designed to deliver a soft, even flow. A simple upgrade that brings a spa-like feel to a contemporary bathroom.', NULL, NULL, 'assets/images/products/round-rainfall-shower-head.jpg', 'on_request', 0, 1),
(27, 9, 'showers', 'Exposed Shower Systems', 'Exposed Shower Mixer Column', 'exposed-shower-mixer-column', NULL, 'An exposed shower column with a clean, practical layout.', 'A shower mixer column that combines the control valve and shower head in one considered piece. Suited to modern bathrooms where function and finish are equally important.', NULL, NULL, 'assets/images/products/exposed-shower-mixer-column.jpg', 'on_request', 0, 1),
(28, 10, NULL, 'Bathroom Accessories', 'Round Backlit Wall Mirror', 'round-backlit-wall-mirror', NULL, 'A round illuminated mirror with a soft, flattering glow.', 'A round wall mirror with integrated backlighting, designed to bring light and definition to vanity areas. Its simple silhouette works in bathrooms, powder rooms and dressing spaces.', NULL, NULL, 'assets/images/products/round-backlit-wall-mirror.jpg', 'on_request', 0, 1),
(29, 10, NULL, 'Bathroom Accessories', 'Minimalist Wooden Bathroom Set', 'minimalist-wooden-bathroom-set', NULL, 'A pared-back set of bathroom essentials in warm wood tones.', 'A considered bathroom accessory set in natural wood tones, designed to keep everyday essentials organised without visual clutter.', NULL, NULL, 'assets/images/products/minimalist-wooden-bathroom-set.jpg', 'on_request', 0, 1),
(30, 10, NULL, 'Bathroom Accessories', 'Spa Towel & Soap Set', 'spa-towel-soap-set', NULL, 'Soft towels and a simple soap dish for an everyday spa feel.', 'A simple pairing of soft towels and a soap dish, styled to bring a calm, spa-like touch to bathrooms and guest washrooms.', NULL, NULL, 'assets/images/products/spa-towel-soap-set.jpg', 'on_request', 0, 1),
(31, 11, NULL, 'Washroom Equipment', 'Chrome Towel Holder', 'chrome-towel-holder', NULL, 'A wall-mounted chrome towel holder for a tidy bathroom.', 'A slim wall-mounted towel holder in polished chrome, designed to keep hand and bath towels within easy reach. A practical finishing detail for modern bathrooms.', NULL, NULL, 'assets/images/products/chrome-towel-holder.jpg', 'on_request', 0, 1),
(32, 11, NULL, 'Washroom Equipment', 'Chrome Soap Dispenser', 'chrome-soap-dispenser', NULL, 'A sleek chrome pump dispenser for basins and washrooms.', 'A refillable soap dispenser with a chrome pump and a clean, compact profile. Ideal for bathroom basins, kitchens and guest washrooms.', NULL, NULL, 'assets/images/products/chrome-soap-dispenser.jpg', 'on_request', 0, 1),
(33, 11, NULL, 'Washroom Equipment', 'Amber Glass Amenity Dispenser', 'amber-glass-amenity-dispenser', NULL, 'An amber glass dispenser for a warmer, more tactile detail.', 'An amber glass amenity dispenser that brings warmth and texture to bathroom counters. Suitable for soap, lotion or hand wash in homes and hospitality spaces.', NULL, NULL, 'assets/images/products/amber-glass-amenity-dispenser.jpg', 'on_request', 0, 1),
(34, 5, 'taps', 'Wall-Mounted Taps', 'Wall-Mounted Basin Mixer', 'wall-mounted-basin-mixer', NULL, 'A wall-mounted basin mixer that keeps the counter clear and the lines minimal.', 'A wall-mounted basin mixer that keeps the counter clear and the lines minimal.

Designed for daily use in bathrooms, kitchens and utility spaces, this piece is part of the NOVA TILES taps range. Add it to your order list with other items and send the list to our team on WhatsApp; finish options, sizing, availability and pricing are confirmed when we review your order.', NULL, NULL, 'assets/images/products/tap-wall-mounted-basin-mixer.jpg', 'on_request', 0, 1),
(35, 5, 'taps', 'Pillar Taps', 'Pillar Basin Taps (Pair)', 'pillar-basin-taps', NULL, 'A classic pair of pillar basin taps, one for hot and one for cold.', 'A classic pair of pillar basin taps, one for hot and one for cold.

Designed for daily use in bathrooms, kitchens and utility spaces, this piece is part of the NOVA TILES taps range. Add it to your order list with other items and send the list to our team on WhatsApp; finish options, sizing, availability and pricing are confirmed when we review your order.', NULL, NULL, 'assets/images/products/tap-pillar-basin-taps.jpg', 'on_request', 0, 1),
(36, 5, 'taps', 'Deck-Mounted Taps', 'Deck-Mounted Basin Mixer', 'deck-mounted-basin-mixer', NULL, 'A deck-mounted basin mixer with a balanced profile for everyday basins.', 'A deck-mounted basin mixer with a balanced profile for everyday basins.

Designed for daily use in bathrooms, kitchens and utility spaces, this piece is part of the NOVA TILES taps range. Add it to your order list with other items and send the list to our team on WhatsApp; finish options, sizing, availability and pricing are confirmed when we review your order.', NULL, NULL, 'assets/images/products/tap-deck-mounted-basin-mixer.jpg', 'on_request', 0, 1),
(37, 5, 'taps', 'Double-Handle Taps', 'Double-Handle Basin Mixer', 'double-handle-basin-mixer', NULL, 'A dual-handle basin mixer for precise, familiar control of hot and cold.', 'A dual-handle basin mixer for precise, familiar control of hot and cold.

Designed for daily use in bathrooms, kitchens and utility spaces, this piece is part of the NOVA TILES taps range. Add it to your order list with other items and send the list to our team on WhatsApp; finish options, sizing, availability and pricing are confirmed when we review your order.', NULL, NULL, 'assets/images/products/tap-double-handle-basin-mixer.jpg', 'on_request', 0, 1),
(38, 5, 'taps', 'Sensor/Automatic Taps', 'Sensor Basin Tap', 'sensor-basin-tap', NULL, 'A touch-free sensor basin tap for a clean, efficient hand-washing routine.', 'A touch-free sensor basin tap for a clean, efficient hand-washing routine.

Designed for daily use in bathrooms, kitchens and utility spaces, this piece is part of the NOVA TILES taps range. Add it to your order list with other items and send the list to our team on WhatsApp; finish options, sizing, availability and pricing are confirmed when we review your order.', NULL, NULL, 'assets/images/products/tap-sensor-basin-tap.jpg', 'on_request', 0, 1),
(39, 5, 'taps', 'Bathtub Filler Taps', 'Bathtub Filler Mixer', 'bathtub-filler-mixer', NULL, 'A bath filler mixer that combines a generous spout with simple control.', 'A bath filler mixer that combines a generous spout with simple control.

Designed for daily use in bathrooms, kitchens and utility spaces, this piece is part of the NOVA TILES taps range. Add it to your order list with other items and send the list to our team on WhatsApp; finish options, sizing, availability and pricing are confirmed when we review your order.', NULL, NULL, 'assets/images/products/tap-bathtub-filler-mixer.jpg', 'on_request', 0, 1),
(40, 5, 'taps', 'Shower Mixer Taps', 'Wall-Mounted Shower Mixer', 'wall-mounted-shower-mixer', NULL, 'A wall-mounted shower mixer for a clean, uncluttered shower area.', 'A wall-mounted shower mixer for a clean, uncluttered shower area.

Designed for daily use in bathrooms, kitchens and utility spaces, this piece is part of the NOVA TILES taps range. Add it to your order list with other items and send the list to our team on WhatsApp; finish options, sizing, availability and pricing are confirmed when we review your order.', NULL, NULL, 'assets/images/products/tap-shower-mixer.jpg', 'on_request', 0, 1),
(41, 5, 'taps', 'Waterfall Taps', 'Waterfall Basin Mixer', 'waterfall-basin-mixer', NULL, 'A waterfall basin mixer with a broad, open spout for a gentle cascade.', 'A waterfall basin mixer with a broad, open spout for a gentle cascade.

Designed for daily use in bathrooms, kitchens and utility spaces, this piece is part of the NOVA TILES taps range. Add it to your order list with other items and send the list to our team on WhatsApp; finish options, sizing, availability and pricing are confirmed when we review your order.', NULL, NULL, 'assets/images/products/tap-waterfall-basin-mixer.jpg', 'on_request', 0, 1),
(42, 6, 'taps', 'Outdoor/Garden Taps', 'Outdoor Garden Tap', 'outdoor-garden-tap', NULL, 'A durable outdoor tap for gardens, utility areas and exterior hose points.', 'A durable outdoor tap for gardens, utility areas and exterior hose points.

Designed for daily use in bathrooms, kitchens and utility spaces, this piece is part of the NOVA TILES taps range. Add it to your order list with other items and send the list to our team on WhatsApp; finish options, sizing, availability and pricing are confirmed when we review your order.', NULL, NULL, 'assets/images/products/tap-outdoor-garden-tap.jpg', 'on_request', 0, 1),
(43, 5, 'taps', 'Mixer Taps', 'Chrome Mixer Basin Tap', 'chrome-mixer-basin-tap', NULL, 'A chrome mixer basin tap with a clean single-body silhouette.', 'A chrome mixer basin tap with a clean single-body silhouette.

Designed for daily use in bathrooms, kitchens and utility spaces, this piece is part of the NOVA TILES taps range. Add it to your order list with other items and send the list to our team on WhatsApp; finish options, sizing, availability and pricing are confirmed when we review your order.', NULL, NULL, 'assets/images/products/tap-chrome-mixer-basin-tap.jpg', 'on_request', 0, 1),
(44, 8, 'toilets', 'One-Piece Toilets', 'One-Piece Ceramic Toilet', 'one-piece-ceramic-toilet', NULL, 'A seamless one-piece ceramic toilet with a smooth, easy-clean profile.', 'A seamless one-piece ceramic toilet with a smooth, easy-clean profile.

Part of our bathroom toilets range, this piece can be planned alongside your basin, shower and tile selections for a complete scheme. Add it to your order list and send the list to our team on WhatsApp; availability, sizing and pricing are confirmed on review.', NULL, NULL, 'assets/images/products/toilet-one-piece.jpg', 'on_request', 0, 1),
(45, 8, 'toilets', 'Two-Piece Toilets', 'Two-Piece Toilet Suite', 'two-piece-toilet-suite', NULL, 'A practical two-piece toilet suite with a separate cistern and pan.', 'A practical two-piece toilet suite with a separate cistern and pan.

Part of our bathroom toilets range, this piece can be planned alongside your basin, shower and tile selections for a complete scheme. Add it to your order list and send the list to our team on WhatsApp; availability, sizing and pricing are confirmed on review.', NULL, NULL, 'assets/images/products/toilet-two-piece.jpg', 'on_request', 0, 1),
(46, 8, 'toilets', 'Floor-Mounted Toilets', 'Floor-Mounted Ceramic Toilet', 'floor-mounted-ceramic-toilet', NULL, 'A floor-mounted ceramic toilet for a secure, familiar installation.', 'A floor-mounted ceramic toilet for a secure, familiar installation.

Part of our bathroom toilets range, this piece can be planned alongside your basin, shower and tile selections for a complete scheme. Add it to your order list and send the list to our team on WhatsApp; availability, sizing and pricing are confirmed on review.', NULL, NULL, 'assets/images/products/toilet-floor-mounted.jpg', 'on_request', 0, 1),
(47, 8, 'toilets', 'Close-Coupled Toilets', 'Close-Coupled Ceramic Toilet', 'close-coupled-ceramic-toilet', NULL, 'A close-coupled toilet that pairs the cistern neatly with the pan.', 'A close-coupled toilet that pairs the cistern neatly with the pan.

Part of our bathroom toilets range, this piece can be planned alongside your basin, shower and tile selections for a complete scheme. Add it to your order list and send the list to our team on WhatsApp; availability, sizing and pricing are confirmed on review.', NULL, NULL, 'assets/images/products/toilet-close-coupled.jpg', 'on_request', 0, 1),
(48, 8, 'toilets', 'Back-to-Wall Toilets', 'Back-to-Wall Ceramic Toilet', 'back-to-wall-ceramic-toilet', NULL, 'A back-to-wall toilet for a streamlined look with a concealed service area.', 'A back-to-wall toilet for a streamlined look with a concealed service area.

Part of our bathroom toilets range, this piece can be planned alongside your basin, shower and tile selections for a complete scheme. Add it to your order list and send the list to our team on WhatsApp; availability, sizing and pricing are confirmed on review.', NULL, NULL, 'assets/images/products/toilet-back-to-wall.jpg', 'on_request', 0, 1),
(49, 8, 'toilets', 'Rimless Toilets', 'Rimless Wall-Hung Toilet', 'rimless-wall-hung-toilet', NULL, 'A rimless wall-hung toilet designed for easier cleaning and a lighter floor.', 'A rimless wall-hung toilet designed for easier cleaning and a lighter floor.

Part of our bathroom toilets range, this piece can be planned alongside your basin, shower and tile selections for a complete scheme. Add it to your order list and send the list to our team on WhatsApp; availability, sizing and pricing are confirmed on review.', NULL, NULL, 'assets/images/products/toilet-rimless.jpg', 'on_request', 0, 1),
(50, 8, 'toilets', 'Smart Toilets', 'Smart Toilet', 'smart-toilet', NULL, 'A smart toilet with integrated features for a more comfortable bathroom routine.', 'A smart toilet with integrated features for a more comfortable bathroom routine.

Part of our bathroom toilets range, this piece can be planned alongside your basin, shower and tile selections for a complete scheme. Add it to your order list and send the list to our team on WhatsApp; availability, sizing and pricing are confirmed on review.', NULL, NULL, 'assets/images/products/toilet-smart.jpg', 'on_request', 0, 1),
(51, 8, 'toilets', 'Squat Toilets', 'Squat Toilet Pan', 'squat-toilet-pan', NULL, 'A ceramic squat toilet pan for traditional and high-use washrooms.', 'A ceramic squat toilet pan for traditional and high-use washrooms.

Part of our bathroom toilets range, this piece can be planned alongside your basin, shower and tile selections for a complete scheme. Add it to your order list and send the list to our team on WhatsApp; availability, sizing and pricing are confirmed on review.', NULL, NULL, 'assets/images/products/toilet-squat.jpg', 'on_request', 0, 1),
(52, 8, 'toilets', 'Corner Toilets', 'Corner Ceramic Toilet', 'corner-ceramic-toilet', NULL, 'A space-conscious corner toilet for compact bathrooms and cloakrooms.', 'A space-conscious corner toilet for compact bathrooms and cloakrooms.

Part of our bathroom toilets range, this piece can be planned alongside your basin, shower and tile selections for a complete scheme. Add it to your order list and send the list to our team on WhatsApp; availability, sizing and pricing are confirmed on review.', NULL, NULL, 'assets/images/products/toilet-corner.jpg', 'on_request', 0, 1),
(53, 8, 'toilets', 'Concealed Cistern Toilets', 'Concealed Cistern Toilet', 'concealed-cistern-toilet', NULL, 'A concealed-cistern toilet for a minimal wall and a seamless finish.', 'A concealed-cistern toilet for a minimal wall and a seamless finish.

Part of our bathroom toilets range, this piece can be planned alongside your basin, shower and tile selections for a complete scheme. Add it to your order list and send the list to our team on WhatsApp; availability, sizing and pricing are confirmed on review.', NULL, NULL, 'assets/images/products/toilet-concealed.jpg', 'on_request', 0, 1),
(54, 8, 'toilets', 'Dual-Flush Toilets', 'Dual-Flush Ceramic Toilet', 'dual-flush-ceramic-toilet', NULL, 'A dual-flush ceramic toilet for flexible water use with every flush.', 'A dual-flush ceramic toilet for flexible water use with every flush.

Part of our bathroom toilets range, this piece can be planned alongside your basin, shower and tile selections for a complete scheme. Add it to your order list and send the list to our team on WhatsApp; availability, sizing and pricing are confirmed on review.', NULL, NULL, 'assets/images/products/toilet-dual-flush.jpg', 'on_request', 0, 1),
(55, 8, 'toilets', 'Toilet Seats', 'Soft-Close Toilet Seat', 'soft-close-toilet-seat', NULL, 'A soft-close toilet seat that lowers quietly and can be lifted for cleaning.', 'A soft-close toilet seat that lowers quietly and can be lifted for cleaning.

Part of our bathroom toilets range, this piece can be planned alongside your basin, shower and tile selections for a complete scheme. Add it to your order list and send the list to our team on WhatsApp; availability, sizing and pricing are confirmed on review.', NULL, NULL, 'assets/images/products/toilet-seat.jpg', 'on_request', 0, 1),
(56, 8, 'toilets', 'Concealed Cisterns', 'Concealed Cistern', 'concealed-cistern', NULL, 'A concealed cistern designed to sit neatly inside a bathroom wall or duct.', 'A concealed cistern designed to sit neatly inside a bathroom wall or duct.

Part of our bathroom toilets range, this piece can be planned alongside your basin, shower and tile selections for a complete scheme. Add it to your order list and send the list to our team on WhatsApp; availability, sizing and pricing are confirmed on review.', NULL, NULL, 'assets/images/products/concealed-cistern.jpg', 'on_request', 0, 1),
(57, 8, 'toilets', 'Toilet Flush Buttons', 'Dual-Flush Flush Plate', 'dual-flush-flush-plate', NULL, 'A dual-flush flush plate for wall-hung and concealed-cistern toilets.', 'A dual-flush flush plate for wall-hung and concealed-cistern toilets.

Part of our bathroom toilets range, this piece can be planned alongside your basin, shower and tile selections for a complete scheme. Add it to your order list and send the list to our team on WhatsApp; availability, sizing and pricing are confirmed on review.', NULL, NULL, 'assets/images/products/flush-plate.jpg', 'on_request', 0, 1),
(58, 8, 'toilets', 'Toilet Tanks', 'Toilet Cistern Tank', 'toilet-cistern-tank', NULL, 'A replacement toilet cistern tank for close-coupled and two-piece suites.', 'A replacement toilet cistern tank for close-coupled and two-piece suites.

Part of our bathroom toilets range, this piece can be planned alongside your basin, shower and tile selections for a complete scheme. Add it to your order list and send the list to our team on WhatsApp; availability, sizing and pricing are confirmed on review.', NULL, NULL, 'assets/images/products/toilet-cistern-tank.jpg', 'on_request', 0, 1),
(59, 8, 'toilets', 'Toilet Installation Accessories', 'Toilet Installation Kit', 'toilet-installation-kit', NULL, 'A practical installation kit for fitting your toilet securely and neatly.', 'A practical installation kit for fitting your toilet securely and neatly.

Part of our bathroom toilets range, this piece can be planned alongside your basin, shower and tile selections for a complete scheme. Add it to your order list and send the list to our team on WhatsApp; availability, sizing and pricing are confirmed on review.', NULL, NULL, 'assets/images/products/toilet-installation-kit.jpg', 'on_request', 0, 1),
(60, 7, 'basins', 'Above-Counter Basins', 'Above-Counter Ceramic Basin', 'above-counter-ceramic-basin', NULL, 'An above-counter ceramic basin that sits proud of the vanity as a clean focal point.', 'An above-counter ceramic basin that sits proud of the vanity as a clean focal point.

Part of our wash-hand basins and kitchen sinks range, it can be paired with a matching mixer, waste and vanity for a finished installation. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/basin-above-counter.jpg', 'on_request', 0, 1),
(61, 7, 'basins', 'Under-Counter Basins', 'Under-Counter Ceramic Basin', 'under-counter-ceramic-basin', NULL, 'An under-counter ceramic basin that keeps the worktop clear and uncluttered.', 'An under-counter ceramic basin that keeps the worktop clear and uncluttered.

Part of our wash-hand basins and kitchen sinks range, it can be paired with a matching mixer, waste and vanity for a finished installation. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/basin-under-counter.jpg', 'on_request', 0, 1),
(62, 7, 'basins', 'Wall-Hung Basins', 'Wall-Hung Ceramic Basin', 'wall-hung-ceramic-basin', NULL, 'A wall-hung ceramic basin that frees the floor and simplifies cleaning.', 'A wall-hung ceramic basin that frees the floor and simplifies cleaning.

Part of our wash-hand basins and kitchen sinks range, it can be paired with a matching mixer, waste and vanity for a finished installation. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/basin-wall-hung.jpg', 'on_request', 0, 1),
(63, 7, 'basins', 'Semi-Pedestal Basins', 'Semi-Pedestal Wash Basin', 'semi-pedestal-wash-basin', NULL, 'A semi-pedestal wash basin that conceals pipework without the full footprint of a pedestal.', 'A semi-pedestal wash basin that conceals pipework without the full footprint of a pedestal.

Part of our wash-hand basins and kitchen sinks range, it can be paired with a matching mixer, waste and vanity for a finished installation. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/basin-semi-pedestal.jpg', 'on_request', 0, 1),
(64, 7, 'basins', 'Tabletop Basins', 'Tabletop Ceramic Basin', 'tabletop-ceramic-basin', NULL, 'A tabletop ceramic basin designed to sit on a counter or vanity top.', 'A tabletop ceramic basin designed to sit on a counter or vanity top.

Part of our wash-hand basins and kitchen sinks range, it can be paired with a matching mixer, waste and vanity for a finished installation. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/basin-tabletop.jpg', 'on_request', 0, 1),
(65, 7, 'basins', 'Vessel Basins', 'Ceramic Vessel Basin', 'ceramic-vessel-basin', NULL, 'A ceramic vessel basin with a sculptural bowl for a countertop installation.', 'A ceramic vessel basin with a sculptural bowl for a countertop installation.

Part of our wash-hand basins and kitchen sinks range, it can be paired with a matching mixer, waste and vanity for a finished installation. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/basin-vessel.jpg', 'on_request', 0, 1),
(66, 7, 'basins', 'Corner Wash Basins', 'Corner Wash Basin', 'corner-wash-basin', NULL, 'A corner wash basin for making the most of compact bathrooms and powder rooms.', 'A corner wash basin for making the most of compact bathrooms and powder rooms.

Part of our wash-hand basins and kitchen sinks range, it can be paired with a matching mixer, waste and vanity for a finished installation. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/basin-corner.jpg', 'on_request', 0, 1),
(67, 7, 'basins', 'Integrated Vanity Basins', 'Integrated Vanity Basin', 'integrated-vanity-basin', NULL, 'An integrated vanity basin that combines the bowl and vanity top in one considered unit.', 'An integrated vanity basin that combines the bowl and vanity top in one considered unit.

Part of our wash-hand basins and kitchen sinks range, it can be paired with a matching mixer, waste and vanity for a finished installation. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/floating-bathroom-vanity-cabinet.jpg', 'on_request', 0, 1),
(68, 7, 'basins', 'Double Wash Basins', 'Double Wash Basin', 'double-wash-basin', NULL, 'A double wash basin for shared bathrooms and busier family routines.', 'A double wash basin for shared bathrooms and busier family routines.

Part of our wash-hand basins and kitchen sinks range, it can be paired with a matching mixer, waste and vanity for a finished installation. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/basin-double.jpg', 'on_request', 0, 1),
(69, 7, 'basins', 'Rectangular Wash Basins', 'Rectangular Wash Basin', 'rectangular-wash-basin', NULL, 'A rectangular wash basin with clean lines for contemporary vanities and countertops.', 'A rectangular wash basin with clean lines for contemporary vanities and countertops.

Part of our wash-hand basins and kitchen sinks range, it can be paired with a matching mixer, waste and vanity for a finished installation. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/stone-effect-countertop-basin.jpg', 'on_request', 0, 1),
(70, 7, 'basins', 'Round Wash Basins', 'Round Wash Basin', 'round-wash-basin', NULL, 'A round wash basin with a soft, familiar shape for everyday bathrooms.', 'A round wash basin with a soft, familiar shape for everyday bathrooms.

Part of our wash-hand basins and kitchen sinks range, it can be paired with a matching mixer, waste and vanity for a finished installation. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/basin-round.jpg', 'on_request', 0, 1),
(71, 7, 'basins', 'Oval Wash Basins', 'Oval Wash Basin', 'oval-wash-basin', NULL, 'An oval wash basin for a gentle, classic profile on counters and vanities.', 'An oval wash basin for a gentle, classic profile on counters and vanities.

Part of our wash-hand basins and kitchen sinks range, it can be paired with a matching mixer, waste and vanity for a finished installation. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/basin-oval.jpg', 'on_request', 0, 1),
(72, 7, 'basins', 'Basin Waste Drains', 'Basin Waste Drain', 'basin-waste-drain', NULL, 'A basin waste drain for a neat, reliable outlet in your wash basin.', 'A basin waste drain for a neat, reliable outlet in your wash basin.

Part of our wash-hand basins and kitchen sinks range, it can be paired with a matching mixer, waste and vanity for a finished installation. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/basin-waste-drain.jpg', 'on_request', 0, 1),
(73, 7, 'basins', 'Basin Mixer Taps', 'Basin Mixer Tap', 'basin-mixer-tap', NULL, 'A basin mixer tap designed to pair with countertop, vessel and wall-hung basins.', 'A basin mixer tap designed to pair with countertop, vessel and wall-hung basins.

Part of our wash-hand basins and kitchen sinks range, it can be paired with a matching mixer, waste and vanity for a finished installation. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/tap-basin-mixer.jpg', 'on_request', 0, 1),
(74, 7, 'basins', 'Basin Pedestals', 'Basin Pedestal', 'basin-pedestal', NULL, 'A ceramic basin pedestal to support a wash basin and conceal the waste pipework.', 'A ceramic basin pedestal to support a wash basin and conceal the waste pipework.

Part of our wash-hand basins and kitchen sinks range, it can be paired with a matching mixer, waste and vanity for a finished installation. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/white-pedestal-washbasin.jpg', 'on_request', 0, 1),
(75, 7, 'basins', 'Basin Bottle Traps', 'Basin Bottle Trap', 'basin-bottle-trap', NULL, 'A bottle trap for exposed basin wastes, keeping the finish considered and the pipework tidy.', 'A bottle trap for exposed basin wastes, keeping the finish considered and the pipework tidy.

Part of our wash-hand basins and kitchen sinks range, it can be paired with a matching mixer, waste and vanity for a finished installation. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/basin-bottle-trap.jpg', 'on_request', 0, 1),
(76, 7, 'basins', 'Basin Mounting Brackets', 'Basin Mounting Bracket Set', 'basin-mounting-bracket-set', NULL, 'A set of mounting brackets for securely fixing a wall-hung basin to the wall.', 'A set of mounting brackets for securely fixing a wall-hung basin to the wall.

Part of our wash-hand basins and kitchen sinks range, it can be paired with a matching mixer, waste and vanity for a finished installation. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/basin-wall-hung.jpg', 'on_request', 0, 1),
(77, 7, 'basins', 'Kitchen Sinks', 'Stainless Steel Single-Bowl Kitchen Sink', 'stainless-steel-single-bowl-kitchen-sink', NULL, 'A stainless steel single-bowl kitchen sink with a practical, easy-clean bowl.', 'A stainless steel single-bowl kitchen sink with a practical, easy-clean bowl.

Part of our wash-hand basins and kitchen sinks range, it can be paired with a matching mixer, waste and vanity for a finished installation. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/sink-single-bowl.jpg', 'on_request', 0, 1),
(78, 7, 'basins', 'Kitchen Sinks', 'Stainless Steel Double-Bowl Kitchen Sink', 'stainless-steel-double-bowl-kitchen-sink', NULL, 'A stainless steel double-bowl kitchen sink for washing and prep side by side.', 'A stainless steel double-bowl kitchen sink for washing and prep side by side.

Part of our wash-hand basins and kitchen sinks range, it can be paired with a matching mixer, waste and vanity for a finished installation. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/sink-double-bowl.jpg', 'on_request', 0, 1),
(79, 7, 'basins', 'Kitchen Sinks', 'Stainless Steel Drainboard Kitchen Sink', 'stainless-steel-drainboard-kitchen-sink', NULL, 'A stainless steel kitchen sink with an integrated drainboard for everyday washing up.', 'A stainless steel kitchen sink with an integrated drainboard for everyday washing up.

Part of our wash-hand basins and kitchen sinks range, it can be paired with a matching mixer, waste and vanity for a finished installation. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/sink-drainboard.jpg', 'on_request', 0, 1),
(80, 7, 'basins', 'Kitchen Sinks', 'Stainless Steel Round Kitchen Sink', 'stainless-steel-round-kitchen-sink', NULL, 'A round stainless steel kitchen sink for a compact prep area or utility space.', 'A round stainless steel kitchen sink for a compact prep area or utility space.

Part of our wash-hand basins and kitchen sinks range, it can be paired with a matching mixer, waste and vanity for a finished installation. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/sink-round.jpg', 'on_request', 0, 1),
(81, 9, 'showers', 'Overhead Showers', 'Overhead Shower Head', 'overhead-shower-head', NULL, 'An overhead shower head that delivers a broad, even spray from above.', 'An overhead shower head that delivers a broad, even spray from above.

Part of the NOVA TILES showers range, it can be specified with a compatible mixer, rail or enclosure for a cohesive bathroom scheme. Add it to your order list and our team will confirm specifications, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/shower-overhead-head.jpg', 'on_request', 0, 1),
(82, 9, 'showers', 'Handheld Showers', 'Handheld Shower Head', 'handheld-shower-head', NULL, 'A handheld shower head for flexible rinsing and easy cleaning.', 'A handheld shower head for flexible rinsing and easy cleaning.

Part of the NOVA TILES showers range, it can be specified with a compatible mixer, rail or enclosure for a cohesive bathroom scheme. Add it to your order list and our team will confirm specifications, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/shower-handheld.jpg', 'on_request', 0, 1),
(83, 9, 'showers', 'Shower Sets', 'Complete Shower Set', 'complete-shower-set', NULL, 'A complete shower set combining the overhead, handheld and controls in one scheme.', 'A complete shower set combining the overhead, handheld and controls in one scheme.

Part of the NOVA TILES showers range, it can be specified with a compatible mixer, rail or enclosure for a cohesive bathroom scheme. Add it to your order list and our team will confirm specifications, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/shower-set.jpg', 'on_request', 0, 1),
(84, 9, 'showers', 'Wall-Mounted Showers', 'Wall-Mounted Shower Column', 'wall-mounted-shower-column', NULL, 'A wall-mounted shower column that keeps the riser and controls neatly together.', 'A wall-mounted shower column that keeps the riser and controls neatly together.

Part of the NOVA TILES showers range, it can be specified with a compatible mixer, rail or enclosure for a cohesive bathroom scheme. Add it to your order list and our team will confirm specifications, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/shower-wall-mounted.jpg', 'on_request', 0, 1),
(85, 9, 'showers', 'Ceiling-Mounted Showers', 'Ceiling-Mounted Shower Head', 'ceiling-mounted-shower-head', NULL, 'A ceiling-mounted shower head for a clean, rain-like overhead experience.', 'A ceiling-mounted shower head for a clean, rain-like overhead experience.

Part of the NOVA TILES showers range, it can be specified with a compatible mixer, rail or enclosure for a cohesive bathroom scheme. Add it to your order list and our team will confirm specifications, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/shower-ceiling-mounted.jpg', 'on_request', 0, 1),
(86, 9, 'showers', 'Sliding Rail Shower Sets', 'Sliding Rail Shower Set', 'sliding-rail-shower-set', NULL, 'A sliding rail shower set with an adjustable height for different users.', 'A sliding rail shower set with an adjustable height for different users.

Part of the NOVA TILES showers range, it can be specified with a compatible mixer, rail or enclosure for a cohesive bathroom scheme. Add it to your order list and our team will confirm specifications, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/shower-sliding-rail.jpg', 'on_request', 0, 1),
(87, 9, 'showers', 'Shower Mixer Systems', 'Shower Mixer System', 'shower-mixer-system', NULL, 'A shower mixer system for balanced temperature and flow control.', 'A shower mixer system for balanced temperature and flow control.

Part of the NOVA TILES showers range, it can be specified with a compatible mixer, rail or enclosure for a cohesive bathroom scheme. Add it to your order list and our team will confirm specifications, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/shower-mixer-system.jpg', 'on_request', 0, 1),
(88, 9, 'showers', 'Thermostatic Showers', 'Thermostatic Shower Mixer', 'thermostatic-shower-mixer', NULL, 'A thermostatic shower mixer that helps hold a steady water temperature.', 'A thermostatic shower mixer that helps hold a steady water temperature.

Part of the NOVA TILES showers range, it can be specified with a compatible mixer, rail or enclosure for a cohesive bathroom scheme. Add it to your order list and our team will confirm specifications, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/shower-thermostatic.jpg', 'on_request', 0, 1),
(89, 9, 'showers', 'Concealed Shower Systems', 'Concealed Shower System', 'concealed-shower-system', NULL, 'A concealed shower system for a minimal wall with hidden pipework and fittings.', 'A concealed shower system for a minimal wall with hidden pipework and fittings.

Part of the NOVA TILES showers range, it can be specified with a compatible mixer, rail or enclosure for a cohesive bathroom scheme. Add it to your order list and our team will confirm specifications, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/shower-concealed.jpg', 'on_request', 0, 1),
(90, 9, 'showers', 'Multi-Function Showers', 'Multi-Function Shower Head', 'multi-function-shower-head', NULL, 'A multi-function shower head with several spray patterns for different routines.', 'A multi-function shower head with several spray patterns for different routines.

Part of the NOVA TILES showers range, it can be specified with a compatible mixer, rail or enclosure for a cohesive bathroom scheme. Add it to your order list and our team will confirm specifications, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/shower-multi-function.jpg', 'on_request', 0, 1),
(91, 9, 'showers', 'Body Jet Showers', 'Body Jet Shower Set', 'body-jet-shower-set', NULL, 'A body jet shower set for a more immersive, spa-inspired shower experience.', 'A body jet shower set for a more immersive, spa-inspired shower experience.

Part of the NOVA TILES showers range, it can be specified with a compatible mixer, rail or enclosure for a cohesive bathroom scheme. Add it to your order list and our team will confirm specifications, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/shower-body-jets.jpg', 'on_request', 0, 1),
(92, 9, 'showers', 'Waterfall Showers', 'Waterfall Shower Head', 'waterfall-shower-head', NULL, 'A waterfall shower head with a wide, curtain-like flow for a relaxing shower.', 'A waterfall shower head with a wide, curtain-like flow for a relaxing shower.

Part of the NOVA TILES showers range, it can be specified with a compatible mixer, rail or enclosure for a cohesive bathroom scheme. Add it to your order list and our team will confirm specifications, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/shower-waterfall.jpg', 'on_request', 0, 1),
(93, 9, 'showers', 'Electric Showers', 'Electric Shower Unit', 'electric-shower-unit', NULL, 'An electric shower unit for a straightforward, self-contained shower installation.', 'An electric shower unit for a straightforward, self-contained shower installation.

Part of the NOVA TILES showers range, it can be specified with a compatible mixer, rail or enclosure for a cohesive bathroom scheme. Add it to your order list and our team will confirm specifications, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/shower-electric.jpg', 'on_request', 0, 1),
(94, 9, 'showers', 'Shower Hoses', 'Shower Hose', 'shower-hose', NULL, 'A flexible shower hose for connecting a handheld shower head to the mixer.', 'A flexible shower hose for connecting a handheld shower head to the mixer.

Part of the NOVA TILES showers range, it can be specified with a compatible mixer, rail or enclosure for a cohesive bathroom scheme. Add it to your order list and our team will confirm specifications, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/shower-hose.jpg', 'on_request', 0, 1),
(95, 9, 'showers', 'Shower Heads', 'Universal Shower Head', 'universal-shower-head', NULL, 'A universal shower head for replacing or upgrading an existing fitting.', 'A universal shower head for replacing or upgrading an existing fitting.

Part of the NOVA TILES showers range, it can be specified with a compatible mixer, rail or enclosure for a cohesive bathroom scheme. Add it to your order list and our team will confirm specifications, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/shower-head.jpg', 'on_request', 0, 1),
(96, 9, 'showers', 'Shower Arms', 'Shower Arm', 'shower-arm', NULL, 'A shower arm for mounting an overhead shower head at the right height and reach.', 'A shower arm for mounting an overhead shower head at the right height and reach.

Part of the NOVA TILES showers range, it can be specified with a compatible mixer, rail or enclosure for a cohesive bathroom scheme. Add it to your order list and our team will confirm specifications, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/shower-arm.jpg', 'on_request', 0, 1),
(97, 9, 'showers', 'Shower Rails', 'Shower Rail', 'shower-rail', NULL, 'A shower rail for holding and adjusting a handheld shower head.', 'A shower rail for holding and adjusting a handheld shower head.

Part of the NOVA TILES showers range, it can be specified with a compatible mixer, rail or enclosure for a cohesive bathroom scheme. Add it to your order list and our team will confirm specifications, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/shower-rail.jpg', 'on_request', 0, 1),
(98, 9, 'showers', 'Shower Valves', 'Shower Valve', 'shower-valve', NULL, 'A shower valve for regulating water flow and temperature in a concealed or exposed shower.', 'A shower valve for regulating water flow and temperature in a concealed or exposed shower.

Part of the NOVA TILES showers range, it can be specified with a compatible mixer, rail or enclosure for a cohesive bathroom scheme. Add it to your order list and our team will confirm specifications, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/shower-valve.jpg', 'on_request', 0, 1),
(99, 9, 'showers', 'Shower Trays', 'Shower Tray', 'shower-tray', NULL, 'A shower tray for a neat, low-profile shower base in a walk-in or enclosed shower.', 'A shower tray for a neat, low-profile shower base in a walk-in or enclosed shower.

Part of the NOVA TILES showers range, it can be specified with a compatible mixer, rail or enclosure for a cohesive bathroom scheme. Add it to your order list and our team will confirm specifications, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/shower-tray.jpg', 'on_request', 0, 1),
(100, 9, 'showers', 'Shower Drains', 'Shower Drain', 'shower-drain', NULL, 'A shower drain for a clean, efficient outlet in a tiled shower area.', 'A shower drain for a clean, efficient outlet in a tiled shower area.

Part of the NOVA TILES showers range, it can be specified with a compatible mixer, rail or enclosure for a cohesive bathroom scheme. Add it to your order list and our team will confirm specifications, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/shower-drain.jpg', 'on_request', 0, 1),
(101, 1, NULL, 'Porcelain Floor Tiles', 'Grey Stone-Look Porcelain Floor Tile', 'grey-stone-look-porcelain-floor-tile', NULL, 'A large-format grey porcelain floor tile with a subtle stone-look character for modern living spaces.', 'A large-format grey porcelain floor tile with a subtle stone-look character for modern living spaces.

A display piece from our Ruiru showroom, sold as part of the NOVA TILES tile collection. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/grey-stone-look-porcelain-floor-tile.jpg', 'on_request', 0, 1),
(102, 4, NULL, 'Marble-Effect Tiles', 'Amber Onyx Marble-Effect Tile', 'amber-onyx-marble-effect-tile', NULL, 'A warm amber onyx-effect tile with rich golden veining for statement floors and walls.', 'A warm amber onyx-effect tile with rich golden veining for statement floors and walls.

A display piece from our Ruiru showroom, sold as part of the NOVA TILES tile collection. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/amber-onyx-marble-effect-tile.jpg', 'on_request', 0, 1),
(103, 4, NULL, 'Marble-Effect Tiles', 'Bardiglio Grey Marble-Effect Tile', 'bardiglio-grey-marble-effect-tile', NULL, 'A cool grey marble-effect tile with fine diagonal veining for calm, contemporary spaces.', 'A cool grey marble-effect tile with fine diagonal veining for calm, contemporary spaces.

A display piece from our Ruiru showroom, sold as part of the NOVA TILES tile collection. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/bardiglio-grey-marble-effect-tile.jpg', 'on_request', 0, 1),
(104, 4, NULL, 'Marble-Effect Tiles', 'Statuario White Marble-Effect Tile', 'statuario-white-marble-effect-tile', NULL, 'A bright white marble-effect tile with dramatic grey veining for light, elegant interiors.', 'A bright white marble-effect tile with dramatic grey veining for light, elegant interiors.

A display piece from our Ruiru showroom, sold as part of the NOVA TILES tile collection. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/statuario-white-marble-effect-tile.jpg', 'on_request', 0, 1),
(105, 2, NULL, 'Polished Wall Tiles', 'Noir Gold Polished Wall Tile', 'noir-gold-polished-wall-tile', NULL, 'A polished black wall tile crossed with warm gold veining for a confident feature wall.', 'A polished black wall tile crossed with warm gold veining for a confident feature wall.

A display piece from our Ruiru showroom, sold as part of the NOVA TILES tile collection. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/noir-gold-polished-wall-tile.jpg', 'on_request', 0, 1),
(106, 2, NULL, 'Polished Wall Tiles', 'Tobacco Onyx Polished Wall Tile', 'tobacco-onyx-polished-wall-tile', NULL, 'A rich tobacco-brown onyx-effect wall tile with natural movement for warm, grounded interiors.', 'A rich tobacco-brown onyx-effect wall tile with natural movement for warm, grounded interiors.

A display piece from our Ruiru showroom, sold as part of the NOVA TILES tile collection. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/tobacco-onyx-polished-wall-tile.jpg', 'on_request', 0, 1),
(107, 2, NULL, 'Polished Wall Tiles', 'Green Marble-Effect Polished Wall Tile', 'green-marble-effect-polished-wall-tile', NULL, 'A deep green marble-effect wall tile that brings a calm, spa-like mood to bathrooms and feature walls.', 'A deep green marble-effect wall tile that brings a calm, spa-like mood to bathrooms and feature walls.

A display piece from our Ruiru showroom, sold as part of the NOVA TILES tile collection. Add it to your order list and our team will confirm sizes, finishes, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/green-marble-effect-polished-wall-tile.jpg', 'on_request', 0, 1),
(108, 12, 'tile-adhesive', 'Tile Adhesive', 'Tile Adhesive', 'tile-adhesive', NULL, 'High-strength tile adhesive with a strong, lasting bond for floor and wall tiles.', 'A high-strength tile adhesive for fixing floor and wall tiles securely in bathrooms, kitchens, living areas and outdoor tiling projects. The bag carries a strong-bond, lasting-finish promise from ADT Industries. Add it to your order list and our team will confirm pack sizes, coverage, availability and pricing on WhatsApp.', NULL, NULL, 'assets/images/products/tile-adhesive.jpg', 'on_request', 1, 1);
-- Site settings
INSERT INTO site_settings (setting_key, setting_value) VALUES
('whatsapp_number', '254793947137'),
('whatsapp_greeting', 'Hello NOVA TILES, I would like to make an enquiry about your interior finishing products.'),
('phone_number', '0793947137'),
('email', ''),
('address', 'Ruiru, Kiambu County, Kenya'),
('business_hours', ''),
('maps_embed', ''),
('promo_enabled', '0'),
('promo_text', ''),
('hero_image', 'assets/images/hero-interior.jpg'),
('hero_eyebrow', 'NOVA TILES · INTERIOR FINISHING & SANITARY WARE'),
('hero_heading', 'Redefining Modern Interior Spaces.'),
('hero_text', 'Discover premium tiles, sanitary ware and contemporary interior finishing solutions designed to transform your spaces into something extraordinary.');

SET FOREIGN_KEY_CHECKS = 1;
