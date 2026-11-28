# ILDM local test deployment

This is a **test-only** configuration. It does not touch your existing Moodle,
CBT/exam portals, Apache, MySQL, or port 80/443/8080.

For day-to-day usage, see [USER-GUIDE.md](USER-GUIDE.md).

## What was configured

- URL: `http://localhost:8081`
- Host port: **8081** (verified free; 80, 8080, 3306 remain with existing apps)
- Caddy HTTPS proxy: **not started** (its `proxy` profile is off by default)
- Compose project name: taken from the folder name (`ildm-moodle`), so containers/networks/volumes
  stay separate from other apps. `docker-compose.yml` does not set a `name:`.
- Dockerfile fixed: added missing `libxml2-dev` required by the `soap` PHP extension
- Dedicated MariaDB container + dedicated Moodle data volume
- Admin password for install: choose your own and keep it out of this repo
- DB passwords are in `.env` (git-ignored)

## Install Docker Compose first

Your Docker has no `compose` plugin, so install the V2 CLI package:

```bash
sudo apt-get update
sudo apt-get install -y docker-compose-v2
docker compose version
```

## Run these commands

```bash
cd /var/www/ildm-moodle
sudo docker compose up -d --build
```

The first build may take several minutes because the face service compiles
`dlib`.

Then install the Moodle database:

```bash
sudo docker compose exec -T web php admin/cli/install_database.php \
  --adminuser=admin \
  --adminpass='REPLACE_WITH_ADMIN_PASSWORD' \
  --adminemail=admin@your-domain \
  --fullname="ILDM" \
  --shortname="ILDM" \
  --agree-license
```

Open **http://localhost:8081** in a browser on this machine.

## Demo data and modern UI

The custom plugin and theme are now live-mounted from this repo into the
containers, so UI changes do not need a full image rebuild. Recreate the
containers once, then seed the demo data:

```bash
cd /var/www/ildm-moodle
sudo docker compose up -d
sudo docker compose exec -T web php admin/cli/upgrade.php --non-interactive
sudo docker compose exec -T web php public/local/ildm/cli/seed_demo.php --force
```

The seeder is idempotent. To refresh it later:

```bash
sudo docker compose exec -T web php public/local/ildm/cli/seed_demo.php --force
```

It creates a demo course, four users, venues, sessions, nominations, budget
lines, check-ins, content, reports, a CSV mapping, clearly-disabled HCM/PMS
configs, training items and support tickets. It also enables the ILDM features
and switches the site theme to `ildm`.

Log in as `admin` with the password you chose at install, then open **ILDM → Control centre**. The
new layout has one sidebar only: Moodle's native drawers and their toggle buttons
are hidden on ILDM pages. The ILDM sidebar is fixed to the extreme left from top to
bottom and is open by default; click the `☰` button to collapse it to an icon rail.
On smaller screens it becomes a horizontal bar. The dashboard is the quickest
place to see the numbered results.

The responsive pass covers every implemented UI page: Dashboard,
Control centre, Nominations (list/view/edit), Sessions, Venues, Check-in, Face
enrolment, Branding, Features, Plugins, Costs, Reports, Content repository,
Migration, External integrations and Rollout. All use the same fixed rail, wide
content area, wrapped tables and stacked form fields. Test at 1920px, 1366px,
1024px, 768px and 390px widths; below 992px the rail becomes a horizontal
navigation bar.

After changing this layout, purge the theme CSS and hard-refresh the browser:

```bash
sudo docker compose exec -T web php admin/cli/purge_caches.php
```

If the seeder stops with `Error writing to database`, rerun it — the reserved
`interval` column is now written safely:

```bash
sudo docker compose exec -T web php public/local/ildm/cli/seed_demo.php --force
```

For image uploads (face enrolment or check-in selfie), use a real **JPG/PNG at
least 96x96 px**. The validator accepts raw file-picker bytes as well as camera
base64, so a normal JPG/PNG upload is no longer mistaken for invalid data.
Rejected uploads show the exact reason. This skeleton
validates the image file; it does not perform local face detection, and there is
no live HCM/PMS connector.

## Important test notes

- Browsers allow geolocation on `http://localhost`, so you can test geofenced
  check-in here. From another machine over plain HTTP, geolocation will be
  blocked — that needs HTTPS.
- The face service is internal at `http://face:8000/verify`; it is called by
  Moodle server-side, so no browser mixed-content issue.
- To test from another computer, tell me the LAN IP/URL you will use. Moodle's
  wwwroot must match it exactly, so it should be set before installation.
- Useful checks:
  - `sudo docker compose ps`
  - `sudo docker compose logs -f web`
  - `sudo docker compose logs -f face`
  - `sudo docker compose logs -f cron`
- To stop: `sudo docker compose down`
- To wipe the test DB/data completely: `sudo docker compose down -v`

## If the build hangs or you force-restart

I reduced compile parallelism to `-j2` in `Dockerfile` and `MAKEFLAGS=-j2` in
`docker/face-service/Dockerfile`. Rebuild one service at a time:

```bash
cd /var/www/ildm-moodle
sudo docker compose down
COMPOSE_PARALLEL_LIMIT=1 sudo docker compose up -d --build
```

Do not force-restart while the face service compiles `dlib`; it can take
10+ minutes on this machine.

## Why I did not start it myself

This session's `sudo` requires your password, so the `docker compose` commands
must be run by you. After you run them, I can verify via HTTP and logs.
