# NOVA-TILES-WEBSITE-1

NOVA TILES is a catalogue and WhatsApp ordering website for tiles, taps, bathroom and sanitary ware in Ruiru, Kenya. The public website is hosted on GitHub Pages as a static site, and the full PHP + MySQL version (with admin panel) lives in `nova-tiles/`.

## Live Website

**Live site:** [Open NOVA TILES](https://kagwekibutu-ai.github.io/NOVA-TILES-WEBSITE-1/)

The live site is served by GitHub Pages from the `docs/` folder on the `main` branch. It is a static snapshot of the catalogue: browsing, category and type filters, search, sorting, pagination, the order list, and WhatsApp checkout/contact all work without a server.

> The admin panel, MySQL database, and server-side saving of orders and messages are not part of the GitHub Pages site. Use the PHP hosting options below for those features.

The live address is also set as the repository Website link:

`gh repo edit kagwekibutu-ai/NOVA-TILES-WEBSITE-1 --homepage "https://kagwekibutu-ai.github.io/NOVA-TILES-WEBSITE-1/"`

## What is included

- Static GitHub Pages site in `docs/`: homepage, full catalogue, 4 department pages, 107 product pages, collections, about, cart, checkout, contact and a 404 page. Catalogue data is in `docs/data/products.json`.
- Public PHP website in `nova-tiles/`: the same public pages plus an order confirmation page and server-side form handling.
- Admin panel at `/admin` for products, categories, orders, messages and site settings (PHP hosting only).
- Responsive sandstone/ARTA design with GSAP + ScrollTrigger animations and reduced-motion support.
- `nova-tiles/database.sql` schema and seed data.

## Deployment

### GitHub Pages (static site)

GitHub Pages is configured to deploy from `main` / `docs`. Any push to `main` that changes `docs/` triggers a new deployment; no build step is required because the HTML, assets and catalogue JSON are committed.

```bash
gh api --method POST repos/kagwekibutu-ai/NOVA-TILES-WEBSITE-1/pages \
  -f "source[branch]=main" -f "source[path]=/docs"
```

The `docs/` version is a static snapshot. If products, categories, prices or settings change in the PHP admin/database, refresh the affected files in `docs/` (or re-export the pages) to update the live site.

### PHP hosting requirements

PHP 8.1+ with `pdo_mysql`, MySQL/MariaDB, and Apache with `.htaccess` support (or the included Docker setup).

### Option A — Shared PHP hosting (cPanel, InfinityFree, AwardSpace, etc.)

1. Create a MySQL database and database user in the hosting control panel. Note the host, port, database name, username and password.
2. Import `nova-tiles/database.sql` in phpMyAdmin. If your host does not allow creating databases from SQL, remove the `CREATE DATABASE ...;` and `USE nova_tiles;` lines first and import into your hosting database.
3. Upload the contents of `nova-tiles/` to your public web root (`public_html`, `htdocs`, etc.). For the cleanest URL, point your domain or subdomain document root at the folder containing `index.php`.
4. Copy `nova-tiles/config/config.example.php` to `nova-tiles/config/config.local.php` and enter your database credentials. `config.local.php` is ignored by Git.
5. Make `nova-tiles/uploads/` writable by PHP (for example `chmod 755` or `775`).
6. Open your domain, sign in at `/admin`, and change the admin password from **Admin → Account**.

### Option B — Docker (VPS, Railway, Render, Fly.io)

```bash
cp .env.example .env
# edit the database passwords in .env
docker compose up --build -d
```

Open http://localhost:8080. The database is created and `database.sql` is imported automatically on first start.

For cloud platforms that deploy directly from GitHub, choose **Docker** as the environment and add a MySQL service with these variables:

| Variable | Value |
| --- | --- |
| `NOVA_DB_HOST` | MySQL host |
| `NOVA_DB_PORT` | `3306` (or your provider's port) |
| `NOVA_DB_NAME` | `nova_tiles` |
| `NOVA_DB_USER` | Database user |
| `NOVA_DB_PASS` | Database password |
| `NOVA_DEBUG` | `0` |
| `NOVA_WHATSAPP` | Office WhatsApp number in full international format, e.g. `254793947137` |
| `NOVA_PHONE` | Office phone number, e.g. `0793947137` |

Add a persistent disk or volume mounted at `/var/www/html/uploads` so uploaded product images survive redeployments. The container exposes port `80`.

### Environment variables

| Variable | Default | Purpose |
| --- | --- | --- |
| `NOVA_DB_HOST` | `127.0.0.1` | MySQL server host |
| `NOVA_DB_PORT` | `3306` | MySQL server port |
| `NOVA_DB_NAME` | `nova_tiles` | Database name |
| `NOVA_DB_USER` | `root` | Database user |
| `NOVA_DB_PASS` | empty | Database password |
| `NOVA_DEBUG` | `0` | Set to `1` only for local debugging |
| `NOVA_WHATSAPP` | `254793947137` | Office WhatsApp number |
| `NOVA_PHONE` | `0793947137` | Office phone number |
| `NOVA_EMAIL` | empty | Office email address |
| `NOVA_ADDRESS` | `Ruiru, Kiambu County, Kenya` | Office address |

## Security checklist

- Change the default `admin` password immediately after first login on PHP hosting.
- Keep `config.local.php` and `.env` out of Git (already ignored).
- Keep `NOVA_DEBUG` off in production.
- Enable HTTPS/SSL on your PHP hosting account before sharing it publicly (GitHub Pages provides HTTPS automatically).
- Older commits in this public repository contain a legacy default admin password; never reuse that password, and consider rewriting history if the repo must be fully clean.

## Project structure

```text
index.html                  Local launcher for the PHP website
docs/                       GitHub Pages static site
  index.html                Static homepage
  products.html             Catalogue with static filters/search/sort
  department-*.html         Department catalogue pages
  product-*.html            Product detail pages
  cart.html / checkout.html Static cart and WhatsApp checkout
  data/products.json        Static catalogue data
  assets/                   Copied CSS, JS and images
Dockerfile                  PHP 8.4 + Apache production image
docker-compose.yml          Local/production web + MariaDB stack
docker/                     Apache and PHP configuration for Docker
nova-tiles/                 PHP website document root
  config/config.php         Loads environment variables or config.local.php
  config/config.example.php Template for hosting database credentials
  assets/                   CSS, JS (including GSAP and static-site scripts), images
  admin/                    Admin panel
  api/                      JSON endpoints
  includes/                 Shared PHP bootstrap and partials
  uploads/                  Admin-uploaded images (must be writable)
  database.sql              Schema and seed data
```
