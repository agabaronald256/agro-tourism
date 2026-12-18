# ATA custom multi-page website

This is a custom PHP/MySQL site with its own page-management admin area. It is not WordPress and does not require a CMS plugin or framework.

## Included

- A responsive public website with home, about, programmes, five programme details, projects, six project profiles, resources and contact pages.
- A custom admin area for editing page titles, URL slugs, menu labels/order, banner copy, repeatable content sections and image display sizes, publication status, homepage partner logos, organisation logo, contact information and footer copy.
- ATA logo and selected public-site imagery stored locally in `public/assets/images/`.
- Password-hashed admin credentials, CSRF-protected write forms, prepared database queries, image type/size checks, and upload script restrictions.
- A one-time setup page that creates the initial pages and first administrator.

## Hosting requirements

- PHP 8.1 or newer
- MySQL 5.7+ or MariaDB 10.4+
- PHP extensions: PDO MySQL and Fileinfo
- Apache/LiteSpeed with `mod_rewrite` and `.htaccess` enabled
- HTTPS enabled for the live site

## Coolify / Docker deployment

The included `Dockerfile` runs the site with PHP 8.3 and Apache, enables URL rewriting, and installs PDO MySQL. In Coolify, choose the Dockerfile build pack and expose container port `80`. Add a MariaDB/MySQL service in the same environment and set these variables on the website app:

- `ATA_DB_HOST` — database service hostname on the Coolify network
- `ATA_DB_NAME` — database name
- `ATA_DB_USER` — database user
- `ATA_DB_PASS` — database password

Keep the database service's data directory on persistent storage. Add persistent storage for `/var/www/html/public/uploads` so images uploaded from the admin area survive redeployments. After setting the database variables, open `/install.php` over HTTPS to create the first administrator and seed the pages. The installer detects an existing administrator after redeployments and locks itself.

## Install

1. Create an empty MySQL database and a database user with permission to create tables.
2. Upload the contents of this folder to the website’s document folder.
3. Open `https://your-domain.example/install.php`.
4. Enter the database details, set the organisation’s contact information, and create a unique admin email and password of at least 12 characters.
5. After setup completes, remove `public/install.php` from the server.
6. Sign in at `https://your-domain.example/admin/login`.

For traditional hosting, the site stores database credentials in `app/config.local.php`, outside the public route. For Coolify, supply credentials as private environment variables instead; these remain available when the app container is rebuilt.

## Manage pages

In the admin area, open **Pages** to create or edit page copy, banners and repeatable content sections. Image upload, description and display-size controls are kept with their page content. The **Home** page editor manages the introduction photo and a repeatable partner-logo list where you can add, remove, replace and resize logos. Home audience pathways and the programme images shown on the homepage are editable in their page sections. **Site settings** controls the organisation logo and its display size, public contact details and footer copy.

## Contabo subdomain handoff

The package supports either a PHP/Apache document root or Coolify with the included Dockerfile. For a subdomain, configure HTTPS, connect a persistent MySQL/MariaDB database, and then open `/install.php`. The installer creates the initial pages and admin account. The site package does not include hosting credentials.

For launch, confirm all contact details, programme status, project results, fees and impact figures with ATA. The seeded content avoids carrying forward the contradictory totals found on the old site.

## Routes

Public pages use clean paths such as `/about`, `/programs`, `/projects` and `/contact`. The home page is served at `/`.
