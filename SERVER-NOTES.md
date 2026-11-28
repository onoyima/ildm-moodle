# ILDM deployment notes for this server

These notes record the server-specific changes made to the upstream repo.

## What was changed from the repo defaults

1. `web` service does not use `${HTTP_PORT}`. Host port **8080 is already in use**
   by another Apache/PHP application on this server. For the current test
   deployment, `web` publishes **8081:80** (see `TEST-DEPLOY.md`). For the later
   HTTPS-only deployment, comment out that `ports:` entry in `docker-compose.yml`;
   the Caddy proxy reaches Moodle internally as `web:80`.
2. `proxy` service publishes **only 443**, not 80. Host port **80 is already in
   use** by the existing Moodle/exam-portal Apache. Caddy obtains the certificate
   with the TLS-ALPN-01 challenge on 443.
3. `.env` was created with `MOODLE_SSL_PROXY=1`, `DB_PREFIX=ildm_`, and
   placeholder values that **must be replaced** before first start.

Nothing here uses `10.10.0.105`, port 80, port 8080, host MySQL 3306, or
`/var/moodledata`. The test deployment uses host port 8081 only. The existing Moodle and exam portals are untouched.

## Before starting

1. Edit `.env`:
   - `MOODLE_WWWROOT` and `MOODLE_DOMAIN` = your real DNS hostname.
   - `DB_PASS`, `DB_ROOT_PASSWORD` = strong unique values.
   - `MOODLE_TIMEZONE`, SMTP settings as needed.
2. Point that hostname's DNS A/AAAA record to this server and allow inbound TCP 443.
3. Install under `/var/www` (the staging dir is user-writable, `/var/www` is root-owned):

```bash
sudo cp -r /tmp/opencode/ildm-moodle /var/www/ildm-moodle
sudo chown -R root:root /var/www/ildm-moodle
cd /var/www/ildm-moodle
```

## Start and install

```bash
sudo docker compose --profile proxy up -d --build
sudo docker compose exec -T web php admin/cli/install_database.php \
  --adminuser=admin \
  --adminpass='REPLACE_WITH_ADMIN_PASSWORD' \
  --adminemail=admin@your-domain \
  --fullname="ILDM" \
  --shortname="ILDM" \
  --agree-license
```

Open `https://your-domain`.

You need sudo for Docker because your user is not in the `docker` group.

## Verified repo behaviour

- Moodle 5.3.0 is cloned by the Dockerfile; PHP 8.3 + MariaDB 11.4 are used.
- `local_ildm` provides geofenced check-in; browser geolocation requires HTTPS.
- Face verification is the bundled Python service at `http://face:8000/verify`.
  It is called server-side by Moodle, so there is no browser mixed-content issue.
- The `cron` service runs Moodle scheduled tasks every 60 seconds.
- Four contributed plugins are bundled and built into the image: `mod_customcert`,
  `mod_attendance`, `mod_checkin` and `block_configurable_reports`. Their source
  archives are in `plugins/`; see `docs/PLUGINS.md`.
