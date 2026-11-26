# ILDM installation

## Configure the server

Requirements: Docker Engine and the Compose plugin on the Ubuntu server. Moodle 5.3 needs PHP 8.3 and MariaDB 11.4; both are provided by the supplied Docker files.

```bash
git clone https://github.com/onoyima/ildm-moodle.git
cd ildm-moodle
cp .env.example .env
nano .env
```

Set at least:

- `MOODLE_WWWROOT` to the exact URL users will open.
- `MOODLE_DOMAIN` to the DNS name for HTTPS access.
- `DB_PASS` and `DB_ROOT_PASSWORD` to strong values before first start.
- `MOODLE_TIMEZONE` to the university timezone.
- `SMTP_HOSTS` and related SMTP values if the university provides mail relay.

The site must be installed with the final `MOODLE_WWWROOT`, so choose the LAN or HTTPS URL before running the install command.

## LAN access only

Use this when users are on the university LAN and the server IP is `192.168.1.50`:

```env
MOODLE_WWWROOT=http://192.168.1.50:8080
HTTP_PORT=8080
```

Then start and install:

```bash
docker compose up -d --build
docker compose exec -T web php admin/cli/install_database.php --adminuser=admin --adminpass='CHANGE_ME' --adminemail=admin@example.com --fullname="ILDM" --shortname="ILDM" --agree-license
```

Open `http://192.168.1.50:8080`. Allow TCP `8080` through the server firewall.

Browser geolocation normally requires HTTPS, except on `localhost`. For geospatial check-in, use the HTTPS option below.

## HTTPS URL and LAN access

Point the university DNS record, for example `moodle.example.edu`, to the server IP. Allow TCP `80` and `443` through the firewall. Caddy will obtain and renew the HTTPS certificate.

```env
MOODLE_WWWROOT=https://moodle.example.edu
MOODLE_DOMAIN=moodle.example.edu
MOODLE_SSL_PROXY=1
HTTP_PORT=8080
```

Start the site and the HTTPS proxy together:

```bash
docker compose --profile proxy up -d --build
docker compose exec -T web php admin/cli/install_database.php --adminuser=admin --adminpass='CHANGE_ME' --adminemail=admin@example.com --fullname="ILDM" --shortname="ILDM" --agree-license
```

Open `https://moodle.example.edu`. LAN users can use the same HTTPS URL.

If the university already terminates SSL at its own reverse proxy, do not start the Caddy profile. Set `MOODLE_WWWROOT` to the university HTTPS URL, set `MOODLE_SSL_PROXY=1`, and route the university proxy to port `8080`.

## Useful commands

```bash
docker compose ps
docker compose logs -f web
docker compose logs -f cron
docker compose logs -f face
docker compose exec -T web php admin/cli/upgrade.php --non-interactive
docker compose exec -T web php admin/cli/purge_caches.php
docker compose down
docker compose down -v
```

The `web` image clones Moodle `v5.3.0`, installs Composer dependencies, copies the `local/ildm` and `theme/ildm` customizations into it, copies `docker/config.php` to `config.php`, and serves `public/` as the document root. The `db` service runs `mariadb:11.4`. The `cron` service runs Moodle scheduled tasks every 60 seconds. `docker compose down -v` deletes the database, Moodle data and proxy certificates.

## Enable ILDM

After installation:

1. Sign in with the admin account created above.
2. Go to **Site administration > ILDM > Control centre**.
3. Open **Features and plugins** and enable the required features.
4. Open **Branding** and save the site name, colours, logo, compact logo and favicon.
5. Open the admin workspace pages for **Training sessions**, **Saved reports**, **Data migration**, **External integrations**, **Content repository** and **Training and support** to configure the deployment without editing PHP.
6. Go to **Appearance > Themes > Theme selector** and choose **ILDM**.
7. Go to **Site administration > Users > Define roles** and assign `local/ildm:view`, `local/ildm:submit`, `local/ildm:approve` and `local/ildm:manage`.
8. Purge all caches from **Site administration > Development > Purge all caches**.

## Geospatial and facial check-in

1. Configure HTTPS before enabling check-in.
2. Go to **ILDM > Features and plugins**.
3. Add the default latitude, longitude and allowed radius.
4. Set the maximum accepted GPS accuracy in metres.
5. Add each venue under **ILDM > Attendance venues** with its own coordinates and radius.
6. Enable **Use external facial recognition service**.
7. Keep `http://face:8000/verify` as the endpoint when using the bundled face service.
8. Set `FACE_TOLERANCE` in `.env` to adjust matching strictness. Lower is stricter.

Each user must open **ILDM > Facial recognition enrolment** and upload one clear front-facing photo. The upload is validated as a real JPG/PNG image by MIME type, decoding, dimensions and face detection; extension alone is not accepted. The reference image is stored in the user's Moodle file area.

Check-in captures browser location and a selfie. The selfie is validated as a real image, the venue distance is calculated, and the selfie is compared with the stored reference image by the bundled face service. The service detects exactly one face in each image, generates face encodings, compares them, and returns `verified`, `distance` and `tolerance`. Attendance records store both geofence status and face verification status.

## Checklist

- `local_ildm` appears under **Site administration > ILDM**.
- Theme **ILDM** is selected.
- ILDM tables exist for nominations, budgets, venues, check-ins, sessions, reports, migrations, integrations, content, training and support.
- The ILDM link appears in the primary navigation for users with `local/ildm:view`.
- Branding changes apply after cache purge.
- HTTPS URL opens from both the university network and outside, if DNS/firewall allow it.
- Check-in succeeds only inside a configured venue radius.
