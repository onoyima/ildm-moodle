# Moodle 5.3 setup on an Ubuntu server

This guide installs **Moodle 5.3 + ILDM** in **isolated Docker containers**.

Target result:

- URL: `http://localhost:8081`
- Host port: `8081`
- Existing Moodle/CBT on ports `80`, `8080`, `3306`: untouched
- Host Ubuntu version: **20.04, 22.04 or 24.04**
- Moodle PHP/MariaDB: provided **inside Docker**, so the host OS does not need upgrading for PHP 8.3 or MariaDB 11.4

Use `sudo docker compose`. Do **not** use `docker-compose`; that old command is not installed here.

When Ubuntu prompts:

```text
[sudo] password for USER:
```

type your Linux account password. The characters are not shown while typing. That is normal.

---

## 1. Confirm Docker Compose V2

```bash
docker compose version
```

**What it does:** checks that the modern `docker compose` plugin is available.

**What it does not do:** install anything, start containers, or change Moodle.

If this prints a version, continue. If it says command not found, install it first:

```bash
sudo apt-get update
sudo apt-get install -y docker-compose-v2
```

**What it does:** installs the Compose V2 CLI package from Ubuntu.

**What it does not do:** create the Moodle site or touch existing Apache/MySQL data.

---

## 2. Get the project

Fresh server only:

```bash
sudo mkdir -p /var/www
sudo git clone https://github.com/onoyima/ildm-moodle.git /var/www/ildm-moodle
sudo chown -R "$USER:$USER" /var/www/ildm-moodle
cd /var/www/ildm-moodle
```

**What each command does:**

- `mkdir -p /var/www` — ensures the parent directory exists.
- `git clone ...` — downloads this repository.
- `chown -R "$USER:$USER"` — lets your account edit files without `sudo`.
- `cd ...` — moves into the project directory.

**What it does not do:** install Moodle, create databases, or modify existing sites.

If `/var/www/ildm-moodle` already exists, skip the clone and just:

```bash
cd /var/www/ildm-moodle
```

---

## 3. Create the configuration file

For a **fresh install**:

```bash
[ -f .env ] && cp .env .env.backup

cat > .env <<'EOF'
COMPOSE_PROJECT_NAME=ildm_test
MOODLE_WWWROOT=http://localhost:8081
MOODLE_DOMAIN=localhost
MOODLE_ADMIN=admin
MOODLE_TIMEZONE=UTC
MOODLE_SSL_PROXY=0
HTTP_PORT=8081
DB_NAME=ildm
DB_USER=ildm
DB_PASS=REPLACE_WITH_STRONG_DB_PASSWORD
DB_PREFIX=ildm_
DB_ROOT_PASSWORD=REPLACE_WITH_STRONG_ROOT_PASSWORD
SMTP_HOSTS=
SMTP_USER=
SMTP_PASS=
SMTP_SECURE=
NO_REPLY_ADDRESS=noreply@example.edu
FACE_TOLERANCE=0.6
EOF
```

**What it does:** writes the exact settings Docker Compose and Moodle will use.

**What it does not do:** download images, create containers, or install the Moodle database.

Important explanations:

- `COMPOSE_PROJECT_NAME=ildm_test` keeps containers, networks and volumes separate from other Docker projects.
- `MOODLE_WWWROOT` must match the browser URL exactly. For local testing use `http://localhost:8081`.
- `HTTP_PORT=8081` avoids the occupied host port `8080`.
- `DB_PASS` and `DB_ROOT_PASSWORD` must be changed to real strong values before real use.
- `MOODLE_SSL_PROXY=0` means plain HTTP for this test deployment.
- `FACE_TOLERANCE=0.6` is the normal dlib face-match tolerance.

If you already have a working `.env`, do **not** overwrite it. The first line backs it up to `.env.backup`.

---

## 4. Confirm port 8081 is free

```bash
sudo ss -ltnp | grep -E ':8081|:80|:8080|:3306'
```

**What it does:** lists services already listening on those ports.

**What it does not do:** stop or change any service.

Expected result:

- `80`, `8080`, `3306` may already be in use. That is fine.
- `8081` should not appear. If it does, choose another free port and update both `MOODLE_WWWROOT` and `HTTP_PORT` in `.env`.

---

## 5. Build and start the stack

```bash
sudo docker compose up -d --build
```

**What it does:**

- builds the Moodle web image with PHP 8.3,
- builds the Python face service,
- pulls MariaDB 11.4 and Caddy images,
- creates an isolated network,
- creates database and Moodle-data volumes,
- starts `db`, `face`, `web` and `cron`.

**What it does not do:**

- install the Moodle database yet,
- touch `/var/www/html/moodle`,
- touch `/var/moodledata`,
- touch host Apache, host MySQL, port `80`, `8080` or `3306`,
- start HTTPS. The Caddy `proxy` profile is off.

The first build can take several minutes because `dlib` is compiled for the face service.

Check status:

```bash
sudo docker compose ps
```

**What it does:** shows container names and health.

**What it does not do:** fix a failed service. It only reports state.

---

## 6. Install the Moodle database

```bash
sudo docker compose exec -T web php admin/cli/install_database.php \
  --adminuser=admin \
  --adminpass='REPLACE_WITH_ADMIN_PASSWORD' \
  --adminemail=admin@example.edu \
  --fullname="ILDM" \
  --shortname="ILDM" \
  --agree-license
```

**What it does:**

- creates all Moodle tables in the dedicated MariaDB container,
- creates the `admin` account,
- writes basic site name and admin email,
- accepts the Moodle license.

**What it does not do:**

- download Moodle files — they are already in the image,
- create demo courses or users,
- enable HTTPS,
- alter any external Moodle or CBT installation.

Replace the admin password and email before running this.

---

## 7. Apply plugin upgrades and demo data

```bash
sudo docker compose exec -T web php admin/cli/upgrade.php --non-interactive
sudo docker compose exec -T web php public/local/ildm/cli/seed_demo.php --force
sudo docker compose exec -T web php admin/cli/purge_caches.php
```

**What each command does:**

- `upgrade.php --non-interactive` — records plugin/theme versions and runs upgrade steps.
- `seed_demo.php --force` — creates the ILDM demo course, users, venues, sessions, reports and settings. Safe to rerun in this test stack.
- `purge_caches.php` — clears Moodle language, theme and UI caches.

**What they do not do:**

- upgrade Moodle core,
- recreate the database,
- delete existing users in a real production site.

Do **not** run `seed_demo.php --force` on a real production site.

---

## 8. Verify from the server

```bash
curl -I http://localhost:8081/
```

**What it does:** requests the Moodle homepage headers.

**What it does not do:** log in or test the full browser UI.

A `200 OK` or redirect to `/login/index.php` means Moodle is reachable.

Open in a browser:

```text
http://localhost:8081
```

Log in with the admin credentials from step 6.

---

## 9. Daily commands

Check state:

```bash
sudo docker compose ps
```

View web logs:

```bash
sudo docker compose logs -f web
```

View face-service logs:

```bash
sudo docker compose logs -f face
```

Restart web only:

```bash
sudo docker compose restart web
```

Stop without deleting data:

```bash
sudo docker compose down
```

Start again:

```bash
sudo docker compose up -d
```

Delete everything, including the database:

```bash
sudo docker compose down -v
```

**Warning:** `down -v` deletes the named volumes. Use it only when you intentionally want to wipe this test installation.

---

## 10. Backup

Dump the database:

```bash
sudo docker compose exec -T db mysqldump -uildm -p'REPLACE_WITH_STRONG_DB_PASSWORD' ildm > /tmp/opencode/ildm-db.sql
```

**What it does:** writes a SQL backup to `/tmp/opencode/ildm-db.sql`.

**What it does not do:** back up uploaded files or Moodle code.

Back up Docker volumes:

```bash
sudo docker run --rm \
  -v ildm_test_dbdata:/data \
  -v /tmp/opencode:/backup \
  busybox tar czf /backup/ildm_dbdata.tgz -C /data .

sudo docker run --rm \
  -v ildm_test_moodledata:/data \
  -v /tmp/opencode:/backup \
  busybox tar czf /backup/ildm_moodledata.tgz -C /data .
```

**What it does:** archives the database volume and Moodle data volume.

**What it does not do:** back up host Apache, host MySQL, `/var/www/html/moodle` or `/var/moodledata`.

The project source is already in Git. Commit and push changes separately.

---

## 11. HTTPS later

Browser geolocation from another computer requires HTTPS. To enable it later:

1. set a real DNS name in `MOODLE_DOMAIN`,
2. set `MOODLE_WWWROOT=https://your-real-domain`,
3. publish TCP `443`,
4. start the proxy:

```bash
sudo docker compose --profile proxy up -d
```

**What it does:** starts the Caddy HTTPS proxy container.

**What it does not do:** create DNS records, open the firewall, or automatically change an existing HTTP install to HTTPS. Set `MOODLE_WWWROOT` correctly before the first Moodle install, or update it and purge caches later.

---

## What this guide deliberately does not do

- It does not install Moodle directly under host Apache.
- It does not use host MySQL on port `3306`.
- It does not modify `/var/www/html/moodle`.
- It does not modify `/var/moodledata`.
- It does not stop existing CBT/exam portals.
- It does not enable HTTPS by default.
- It does not upgrade Ubuntu.
- It does not install Claude Desktop.

For daily usage after setup, read `USER-GUIDE.md`.
