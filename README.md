# SATURNTYL for Pterodactyl 1.15.3

Package target: Pterodactyl Panel 1.15.x on Ubuntu 22.04.

## Included
- Reversible dark-purple stylesheet injection into the stock Panel Blade layout.
- Backup and rollback scripts.
- Standalone server-expiry worker using the Pterodactyl Application API.
- New servers receive a 30-day expiry based on their `created_at` timestamp.
- Due servers are suspended through the supported Application API endpoint.
- CLI commands to list and extend expiry records.
- Cron setup every five minutes.

## Important limitations
This release is an installable foundation, not a complete replacement frontend:
it does not replace all Pterodactyl branding, does not add custom React console
controls, and does not provide an admin web page or Catbox per-page UI. Those
require a separately built and tested Panel frontend integration. Do not claim
those features are present.

Existing servers are enrolled based on their original creation date when first
seen. Review the list before enabling the cron worker. Automatic deletion is
never implemented.

## Install
1. Extract ZIP.
2. Edit `config/config.php` and set the Panel URL and Application API key.
3. Run `sudo bash install.sh`.
4. Review `php bin/saturn-expiry.php list`.
5. Enable the worker only after reviewing the list:
   `sudo bash install.sh --enable-expiry`

## Rollback
`sudo bash uninstall.sh` restores the exact Blade layout backup and removes
SATURNTYL files/cron. It does not unsuspend servers already suspended by expiry.
Use the Panel UI to unsuspend them manually if required.

Take a full Panel + database backup and test on staging first.
