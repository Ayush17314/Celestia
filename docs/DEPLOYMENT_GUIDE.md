# Deploy to PHP shared hosting

## Hosting prerequisites

A maintained 64-bit PHP version, required PHP extensions, Composer-built dependencies, HTTPS and a persistent private filesystem that supports advisory locks and file replacement. Budget enough PHP memory for the workbook and exports. Use a single application server for this storage design.

1. Use staging to verify the theme, links, roles and owner-approved candidate privacy wording. Resolve the pamphlet's gender-based eligibility wording before publication.
2. Run `composer install --no-dev --prefer-dist --optimize-autoloader`, `composer check-platform-reqs` and `composer audit` against the target platform. If the host cannot run Composer, prepare `vendor/` on a matching build environment and upload it with the locked package manifest.
3. Upload the project into a dedicated directory outside the host's existing web root. Configure the site's document root to that project's `public/` directory. Keep `src/`, `vendor/`, `.env`, `bin/` and `storage/` outside **all** webroots and writable areas served by another virtual host. Use a host that supports a custom document root.
4. Create restricted private storage for the PHP account. Ensure session creation, temporary workbook writes, replacement of an existing workbook and backup creation work under the host's PHP user. If using `CELESTIA_STORAGE`, point it to an existing private directory outside the Git checkout using an absolute path.
5. Configure `CELESTIA_ENV=production` and `CELESTIA_BASE_URL=https://celestiaaviation.in`. Set the admin username and password hash via server variables or private `.env`. Make secrets available only to authorised operators and the PHP runtime.
6. Install the host's TLS certificate and enable HTTP-to-HTTPS redirects at the web server. If TLS terminates at a reverse proxy, configure the trusted server interface to set PHP's `HTTPS=on` on secure requests. The application does not trust a public forwarded-protocol header. For Apache, keep directory indexes disabled and allow the supplied public `.htaccess`; for other servers configure the equivalent restrictions. Disable PHP error display and direct PHP runtime logs to private storage.
7. Confirm the live canonical URLs, robots file and sitemap. Verify that HTTPS responses carry HSTS and that the session cookies include Secure and HttpOnly. Check that the workbook, backups, environment files and source paths are unavailable through HTTP, including any alternate domain or site alias.
8. On staging, run one end-to-end synthetic registration, open the resulting XLSX, change a status and download the filtered workbook. Confirm the real root site begins with empty private storage unless migrating an authorised existing workbook. Verify the call, WhatsApp, email and map destinations on a device.

If hosting at a different canonical domain, change `CELESTIA_BASE_URL` and update the sitemap and robots sitemap URL before publication.

## Backups and recovery

Each successful write after initial creation retains a private copy of the previous workbook, with up to ten revisions. All copies contain candidate information. Maintain separate access-controlled, encrypted backups according to the owner's retention plan. Include the private workbook in regular host backups using a consistent snapshot or schedule backup copies during a maintenance window. Keep secrets out of general-purpose workbook backup archives.

For a restore, take the recruitment site offline or stop PHP workers and preserve the current workbook and the candidate revisions in protected storage. Inspect the chosen backup using Excel on a secure workstation and confirm the `Applications` worksheet, 17-column header and expected application references. Export or re-enter any records added after the snapshot only with the owner's approval. Copy the verified snapshot into private storage as `celestia_applications.xlsx` while writes are stopped, restore ownership and permissions, restart the site, and check the dashboard counts and a sample export. Keep the lock file in place while the site is in service.

If the workbook is inaccessible or locked by an external viewer, the API reports failure and the prior saved workbook remains. Review PHP and application logs and restore directory or file permissions before retrying. Use copies or downloads for staff review to avoid external Excel locks on the live XLSX.

