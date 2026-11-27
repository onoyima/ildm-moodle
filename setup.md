# Moodle 5.3 setup on a remote Ubuntu server

This guide installs **Moodle 5.3 + ILDM** on **another Ubuntu computer** and you do the work remotely over SSH.

Target result:

- Server URL: `http://SERVER_IP:8081`
- Host port on the server: `8081`
- Existing services on the server (`80`, `8080`, `3306`): untouched
- Your local computer: only used to connect and open the browser
- Host Ubuntu version: **20.04, 22.04 or 24.04**
- PHP 8.3 and MariaDB 11.4 come from Docker containers, so the remote Ubuntu version does not need upgrading for Moodle

Use `sudo docker compose`. Do **not** use `docker-compose`; that old command is not used here.

Commands marked **LOCAL** run on your current computer. Commands marked **REMOTE** run after you SSH into the Ubuntu server.

When Ubuntu prompts:

```text
[sudo] password for USER:
```

type the remote server account password. The characters are not shown while typing. That is normal.

---

## 0. Replace the placeholders

Before running anything, replace these:

| Placeholder | Meaning | Example |
| --- | --- | --- |
| `USER` | your remote Ubuntu username | `ubuntu`, `vuna`, `admin` |
| `SERVER_IP` | remote server LAN IP or DNS name | `192.168.1.50`, `moodle.local` |
| `ADMIN_EMAIL` | Moodle admin email | `admin@example.edu` |
| `ADMIN_PASSWORD` | Moodle admin password | strong unique value |
| `DB_PASSWORD` | database password | strong unique value |
| `ROOT_DB_PASSWORD` | MariaDB root password | different strong value |

Use the **same** `SERVER_IP` in SSH and in `MOODLE_WWWROOT`. Moodle will not work correctly if those do not match.

---

## 1. LOCAL — connect to the remote server

If you have physical access to the server first, get its IP:

```bash
hostname -I
```

**What it does:** prints the server's IP address.

**What it does not do:** configure networking or guarantee the IP is reachable from your computer.

From your current computer:

```bash
ssh USER@SERVER_IP
```

**What it does:** opens a secure terminal session on the remote Ubuntu server.

**What it does not do:** install Moodle or copy files. It only gives you remote command access.

Optional one-time key setup from your local computer:

```bash
ssh-keygen -t ed25519 -C "moodle-setup"
ssh-copy-id USER@SERVER_IP
ssh USER@SERVER_IP
```

**What each command does:**

- `ssh-keygen` — creates an SSH key pair on your local computer.
- `ssh-copy-id` — installs your public key on the remote server so you can log in without typing the password each time.
- `ssh USER@SERVER_IP` — logs in again using the key.

**What it does not do:** change Moodle, Docker, Apache or MySQL.

If your remote access is through a GUI/RDP tool, open a terminal on the remote desktop and treat it as **REMOTE** from step 2 onward.

---

## 2. REMOTE — confirm Docker Compose V2

```bash
docker compose version
```

**What it does:** checks that the modern `docker compose` command is available.

**What it does not do:** install anything or start Moodle.

If it is missing:

```bash
sudo apt-get update
sudo apt-get install -y docker-compose-v2
```

**What it does:** installs the Compose V2 package.

**What it does not do:** create Moodle containers or touch existing sites.

---

## 3. REMOTE — get the project

Fresh remote server only:

```bash
sudo mkdir -p /var/www
sudo git clone https://github.com/onoyima/ildm-moodle.git /var/www/ildm-moodle
sudo chown -R "$USER:$USER" /var/www/ildm-moodle
cd /var/www/ildm-moodle
```

**What each command does:**

- `mkdir -p /var/www` — ensures the parent directory exists.
- `git clone ...` — downloads the project to the remote server.
- `chown -R "$USER:$USER"` — lets your remote account edit files without `sudo`.
- `cd ...` — enters the project directory.

**What it does not do:** install Moodle, create the database, or modify existing sites.

If the project already exists on the remote server:

```bash
cd /var/www/ildm-moodle
```

---

## 4. REMOTE — create the configuration file

For a fresh install:

```bash
[ -f .env ] && cp .env .env.backup

cat > .env <<'EOF'
COMPOSE_PROJECT_NAME=ildm_test
MOODLE_WWWROOT=http://SERVER_IP:8081
MOODLE_DOMAIN=SERVER_IP
MOODLE_ADMIN=admin
MOODLE_TIMEZONE=UTC
MOODLE_SSL_PROXY=0
HTTP_PORT=8081
DB_NAME=ildm
DB_USER=ildm
DB_PASS=DB_PASSWORD
DB_PREFIX=ildm_
DB_ROOT_PASSWORD=ROOT_DB_PASSWORD
SMTP_HOSTS=
SMTP_USER=
SMTP_PASS=
SMTP_SECURE=
NO_REPLY_ADDRESS=noreply@example.edu
FACE_TOLERANCE=0.6
EOF
```

**What it does:** writes the exact settings Docker Compose and Moodle will use.

**What it does not do:** download images, create containers or install Moodle.

Critical explanations:

- `MOODLE_WWWROOT=http://SERVER_IP:8081` is what remote users will type in their browser. Do **not** leave `localhost` here for a remote setup.
- `MOODLE_DOMAIN=SERVER_IP` is used later if HTTPS is enabled.
- `COMPOSE_PROJECT_NAME=ildm_test` isolates containers, networks and volumes.
- `HTTP_PORT=8081` avoids common ports `80` and `8080`.
- `MOODLE_SSL_PROXY=0` means plain HTTP for this test setup.
- `DB_PASS` and `DB_ROOT_PASSWORD` must be strong unique values.
- If `.env` already existed, the first line backs it up to `.env.backup`.

---

## 5. REMOTE — open port 8081

If the remote Ubuntu server uses UFW:

```bash
sudo ufw status
sudo ufw allow 8081/tcp comment 'ILDM Moodle test'
```

**What each command does:**

- `ufw status` — shows whether the Ubuntu firewall is active.
- `ufw allow 8081/tcp` — allows remote access to Moodle on port `8081`.

**What it does not do:**

- open port `80`, `8080` or `3306`,
- change Apache or MySQL,
- create a cloud-provider firewall rule.

If the server is a cloud VM, also open **TCP 8081** in the provider's firewall/security group. UFW alone is not enough there.

---

## 6. REMOTE — confirm port 8081 is free

```bash
sudo ss -ltnp | grep -E ':8081|:80|:8080|:3306'
```

**What it does:** lists services already listening on those ports.

**What it does not do:** stop or change any service.

Expected result:

- `80`, `8080`, `3306` may already be in use. That is fine.
- `8081` should not appear. If it does, choose another free port and update both `MOODLE_WWWROOT` and `HTTP_PORT` in `.env`.

---

## 7. REMOTE — build and start the stack

```bash
sudo docker compose up -d --build
```

**What it does:**

- builds the Moodle web image with PHP 8.3,
- builds the Python face service,
- pulls MariaDB 11.4,
- creates an isolated network,
- creates database and Moodle-data volumes,
- starts `db`, `face`, `web` and `cron`.

**What it does not do:**

- install the Moodle database yet,
- touch `/var/www/html/moodle`,
- touch `/var/moodledata`,
- touch host Apache or host MySQL,
- start HTTPS. The Caddy proxy is off.

The first build can take several minutes because `dlib` is compiled for the face service.

Check status:

```bash
sudo docker compose ps
```

**What it does:** shows container names and health.

**What it does not do:** fix a failed service. It only reports state.

---

## 8. REMOTE — install the Moodle database

```bash
sudo docker compose exec -T web php admin/cli/install_database.php \
  --adminuser=admin \
  --adminpass='ADMIN_PASSWORD' \
  --adminemail='ADMIN_EMAIL' \
  --fullname="ILDM" \
  --shortname="ILDM" \
  --agree-license
```

**What it does:**

- creates all Moodle tables in the dedicated MariaDB container,
- creates the `admin` account,
- writes the site full name, short name and admin email,
- accepts the Moodle license.

**What it does not do:**

- download Moodle files — they are already in the image,
- create demo courses or users,
- enable HTTPS,
- alter any external Moodle or CBT installation.

---

## 9. REMOTE — apply plugin upgrades and demo data

```bash
sudo docker compose exec -T web php admin/cli/upgrade.php --non-interactive
sudo docker compose exec -T web php public/local/ildm/cli/seed_demo.php --force
sudo docker compose exec -T web php admin/cli/purge_caches.php
```

**What each command does:**

- `upgrade.php --non-interactive` — records plugin/theme versions and runs upgrade steps.
- `seed_demo.php --force` — creates ILDM demo users, course, venues, sessions and settings.
- `purge_caches.php` — clears Moodle language, theme and UI caches.

**What they do not do:**

- upgrade Moodle core,
- recreate the database,
- delete existing users on a real production site.

Do **not** run `seed_demo.php --force` on a real production site.

---

## 10. Verify from both sides

REMOTE:

```bash
curl -I http://127.0.0.1:8081/
```

**What it does:** confirms Moodle answers from inside the server.

LOCAL, on your current computer:

```bash
curl -I http://SERVER_IP:8081/
```

**What it does:** confirms Moodle is reachable from your computer over the network.

**What it does not do:** log in or test the browser UI.

A `200 OK` or redirect to `/login/index.php` means Moodle is reachable.

Then open this in your local browser:

```text
http://SERVER_IP:8081
```

Log in with:

```text
admin / ADMIN_PASSWORD
```

If `http://localhost:8081` is used from your own computer, it points to **your computer**, not the remote server. Always use `SERVER_IP:8081`.

---

## 11. REMOTE — daily commands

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

## 12. REMOTE — backup

Dump the database:

```bash
sudo docker compose exec -T db mysqldump -uildm -p'DB_PASSWORD' ildm > /tmp/opencode/ildm-db.sql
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

**What it does not do:** back up the remote host's Apache, MySQL, `/var/www/html/moodle` or `/var/moodledata`.

The project source is in Git. Commit and push code changes separately.

---

## 13. HTTPS later

Browser geolocation and camera access from remote machines are reliable only with HTTPS.

To enable HTTPS later:

1. point a real DNS name at the server,
2. set `MOODLE_DOMAIN=your.real.domain`,
3. set `MOODLE_WWWROOT=https://your.real.domain`,
4. open TCP `443` in UFW and the cloud security group,
5. start the proxy:

```bash
sudo docker compose --profile proxy up -d
```

**What it does:** starts the Caddy HTTPS proxy container.

**What it does not do:** create DNS records, open cloud firewall rules, or automatically convert an existing HTTP install. Set `MOODLE_WWWROOT` correctly before the first Moodle install when possible.

---

## What this guide deliberately does not do

- It does not install Moodle directly under host Apache.
- It does not use host MySQL on port `3306`.
- It does not modify `/var/www/html/moodle`.
- It does not modify `/var/moodledata`.
- It does not stop existing CBT/exam portals on the remote server.
- It does not enable HTTPS by default.
- It does not upgrade Ubuntu.
- It does not install Claude Desktop.
- It does not use `localhost` as the remote browser URL.

For daily usage after setup, read `USER-GUIDE.md`.
