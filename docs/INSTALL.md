# ILDM installation

## Docker quick start (Ubuntu)

Requirements: Docker Engine and the Compose plugin. Moodle 5.3 needs PHP 8.3 and MariaDB 11.4; both are provided by the supplied Docker files.

```bash
git clone https://github.com/onoyima/ildm-moodle.git
cd ildm-moodle
docker compose up -d --build
docker compose exec -T web php admin/cli/install_database.php --adminuser=admin --adminpass=Admin123! --adminemail=admin@example.com --fullname="ILDM" --shortname="ILDM" --agree-license
```

Open `http://localhost:8080` and sign in with `admin` / `Admin123!`.

Useful commands:

```bash
docker compose logs -f web
docker compose exec web php admin/cli/upgrade.php --non-interactive
docker compose exec web php admin/cli/purge_caches.php
docker compose down
docker compose down -v
```

The `web` image clones Moodle `v5.3.0`, installs Composer dependencies, copies the `local/ildm` and `theme/ildm` customizations into it, copies `docker/config.php` to `config.php`, and serves `public/` as the document root. The `db` service runs `mariadb:11.4` and persists data in the `dbdata` volume. `docker compose down -v` deletes the database and Moodle data.

## Native install

The web root is `ildm-moodle/public`, not the repository root. Copy `config-dist.php` to `config.php` in the repository root and set:

- `$CFG->wwwroot`
- `$CFG->dataroot`
- `$CFG->dbtype`, `$CFG->dbhost`, `$CFG->dbname`, `$CFG->dbuser`, `$CFG->dbpass`
- `$CFG->admin` if the default admin username must change

Create the data directory and make it writable by the web server user, then browse to the site root or run:

```bash
php admin/cli/install_database.php --adminuser=admin --adminpass=CHANGE_ME --adminemail=admin@example.com --fullname="ILDM" --shortname="ILDM" --agree-license
```

Run upgrades whenever plugin versions change:

```bash
php admin/cli/upgrade.php --non-interactive
```

## Verify ILDM installation

After installation:

1. Go to **Site administration > ILDM > Control centre**.
2. Open **Features and plugins** and enable the required features.
3. Open **Branding** and save the site name, colours, logo, compact logo and favicon.
4. Go to **Appearance > Themes > Theme selector** and choose **ILDM**.
5. Purge all caches from **Site administration > Development > Purge all caches**.

## Capabilities

Assign roles at **Site administration > Users > Define roles**:

- `local/ildm:view` — view the control centre and reports.
- `local/ildm:submit` — submit training nominations.
- `local/ildm:approve` — approve or reject nominations.
- `local/ildm:manage` — change branding, features, venues, budgets and plugins.

## Checklist

- `local_ildm` appears under **Site administration > ILDM**.
- Theme **ILDM** is selected.
- Four tables exist: `ildm_nomination`, `ildm_budget`, `ildm_venue`, `ildm_checkin`.
- The ILDM link appears in the primary navigation for users with `local/ildm:view`.
- Branding changes apply after cache purge.
