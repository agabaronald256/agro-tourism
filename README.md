# ATA custom multi-page website

This is a custom PHP/MySQL site with its own page-management admin area. It is not WordPress and does not require a CMS plugin or framework.

## Included

- A responsive public website with home, about, programmes, five programme details, projects, six project profiles, resources and contact pages.
- A custom admin area for editing page titles, URL slugs, menu labels/order, banner copy and images, repeatable content sections, publication status, logo, contact information and footer copy.
- ATA logo and selected public-site imagery stored locally in `public/assets/images/`.
- Password-hashed admin credentials, CSRF-protected write forms, prepared database queries, image type/size checks, and upload script restrictions.
- A one-time setup page that creates the initial pages and first administrator.

## Hosting requirements

- PHP 8.1 or newer
- MySQL 5.7+ or MariaDB 10.4+
- PHP extensions: PDO MySQL and Fileinfo
- Apache/LiteSpeed with `mod_rewrite` and `.htaccess` enabled
- HTTPS enabled for the live site

## Install

1. Create an empty MySQL database and a database user with permission to create tables.
2. Upload the contents of this folder to the website’s document folder.
3. Open `https://your-domain.example/install.php`.
4. Enter the database details, set the organisation’s contact information, and create a unique admin email and password of at least 12 characters.
5. After setup completes, remove `public/install.php` from the server.
6. Sign in at `https://your-domain.example/admin/login`.

The site stores database credentials in `app/config.local.php`, outside the public route. Keep that file private and back it up securely.

## Manage pages

In the admin area, open **Pages** to create or edit pages. Each page has a title, URL slug, navigation label, short introduction, banner, publication setting and repeatable content sections. The home page’s four audience pathways are editable in its content sections. You can upload replacement images in the page editor and turn pages on or off in the main navigation. **Site settings** controls the logo, public contact details and footer copy.

## Contabo subdomain handoff

The package is ready for a subdomain document root. Configure that domain to use PHP 8.1 or newer, an empty MySQL database, Apache with `mod_rewrite`, and HTTPS. Upload and extract the ZIP into the subdomain’s document root, open `/install.php`, and follow the setup form. Once installation is complete, remove `public/install.php` from the server. The site package does not include hosting credentials and has not been uploaded.

For launch, confirm all contact details, programme status, project results, fees and impact figures with ATA. The seeded content avoids carrying forward the contradictory totals found on the old site.

## Routes

Public pages use clean paths such as `/about`, `/programs`, `/projects` and `/contact`. The home page is served at `/`.
