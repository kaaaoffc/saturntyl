# Known limitations

This package is deliberately explicit about its scope. It installs a CSS visual
layer and a separate API-based expiry worker. It does not inject arbitrary
React components, rewrite every upstream brand string, or add a new admin
web interface. It does not delete servers. Existing servers are assigned
expiry from their original `created_at`, so review `php bin/saturn-expiry.php
list` before enabling cron. Test on staging and back up the database first.
