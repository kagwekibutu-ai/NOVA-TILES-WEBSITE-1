# Nova-Tiles-Website

NOVA TILES is a PHP + MySQL catalogue and WhatsApp ordering website for tiles, taps, bathroom and sanitary ware in Ruiru, Kenya.

## Live Website

**Live site:** [Open NOVA TILES](https://YOUR-LIVE-SITE-URL)

> Not deployed yet: replace `https://YOUR-LIVE-SITE-URL` with the public hosting address after deployment. You can also set it as the repository Website link in **Settings → General → Website** or with:
>
> `gh repo edit kagwekibutu-ai/Nova-Tiles-Website --homepage "https://your-domain"`

## What is included

- Public website in `nova-tiles/`: homepage, catalogue, collections, department pages, product detail, cart, checkout, order confirmation and contact.
- Admin panel at `/admin` for products, categories, orders, messages and site settings.
- Responsive sandstone/ARTA design with GSAP + ScrollTrigger animations and reduced-motion support.
- `nova-tiles/database.sql` schema and seed data.

## Deployment

Requirements: PHP 8.1+ with `pdo_mysql`, MySQL/MariaDB, and Apache with `.htaccess` support (or the included Docker setup).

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

- Change the default `admin` password immediately after first login.
- Keep `config.local.php` and `.env` out of Git (already ignored).
- Keep `NOVA_DEBUG` off in production.
- Enable HTTPS/SSL on your hosting account before sharing the site publicly.

## Project structure

```text
index.html                  Local launcher for the website
Dockerfile                  PHP 8.4 + Apache production image
docker-compose.yml          Local/production web + MariaDB stack
docker/                     Apache and PHP configuration for Docker
nova-tiles/                 Website document root
  config/config.php         Loads environment variables or config.local.php
  config/config.example.php Template for hosting database credentials
  assets/                   CSS, JS (including GSAP), images
  admin/                    Admin panel
  api/                      JSON endpoints
  includes/                 Shared PHP bootstrap and partials
  uploads/                  Admin-uploaded images (must be writable)
  database.sql              Schema and seed data
```
