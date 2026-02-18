# Phalar Dashboard

Simple PHP dashboard to create subdomain sites, upload files, and track views.

## Setup
1. Point your web server document root to `public`.
2. Ensure URL rewriting to `index.php` (Apache uses `public/.htaccess`).
3. Edit `config.php`:
   - `dashboard_host` is the host that shows the login + dashboard UI.
   - `base_domain` is the base for subdomains.
   - `auth` credentials.

### Local dev
`localhost` supports subdomains without DNS changes:
- Dashboard: `http://dashboard.localhost`
- Example site: `http://studio.localhost`

If you want real domains:
- Create a wildcard DNS record `*.yourdomain.com` -> your server.
- Point your web server to this project and set `base_domain`.

## Notes
- Upload limits depend on PHP settings (`upload_max_filesize`, `post_max_size`).
- View counts increment on HTML page requests (`index.html` and other `.html` pages).
- Uploaded files are stored in `data/sites/{subdomain}`.
