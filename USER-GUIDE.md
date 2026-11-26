# ILDM + Moodle user guide

This guide covers the isolated ILDM test deployment running at
`http://localhost:8081`. It explains how to use Moodle, the ILDM admin workspace,
geospatial check-in, image enrolment and external integrations.

## 1. What is running

| Item | Value |
| --- | --- |
| ILDM URL | `http://localhost:8081` |
| Moodle admin | `admin` / `AdminTest2026!` |
| Demo users | `ildmtrainer`, `ildmlearner1`, `ildmlearner2`, `ildmlearner3` |
| Demo password | `DemoPass2026!` |
| Demo course | `ILDMDEMO` — ILDM Demo - Leadership Development Programme |
| Docker project | `ildm_test` |
| Host port | `8081` |
| Theme | `ildm` |
| Existing Moodle/CBT | Untouched on port `80` |

Use `sudo docker compose` from `/var/www/ildm-moodle`. `docker-compose` v1 does
not work on this server.

```bash
cd /var/www/ildm-moodle
sudo docker compose ps
sudo docker compose logs -f web
sudo docker compose logs -f face
sudo docker compose logs -f cron
sudo docker compose down
```

## 2. First-run setup

The demo data is idempotent. Refresh it whenever you want a clean test set:

```bash
cd /var/www/ildm-moodle
sudo docker compose exec -T web php admin/cli/upgrade.php --non-interactive
sudo docker compose exec -T web php public/local/ildm/cli/seed_demo.php --force
sudo docker compose exec -T web php admin/cli/purge_caches.php
```

Then hard-refresh the browser with `Ctrl+F5`.

The seeder creates users, a course, venues, sessions, nominations, budgets,
check-ins, content items, reports, a CSV mapping, disabled HCM/PMS integration
configs, training items and support tickets.

## 3. Moodle basics

1. Open `http://localhost:8081`.
2. Log in as `admin` / `AdminTest2026!`.
3. The ILDM theme is active. On ILDM pages, the left rail is the only sidebar;
   Moodle's Boost drawers are hidden there.
4. The demo course `ILDMDEMO` is available in **Dashboard → My courses**.
   It exists so nominations and sessions have a real course to reference.
5. The demo users can be found in **Site administration → Users → Accounts →
   Browse users**. Search for `ildm`.
6. ILDM capabilities are under **Site administration → Users → Define roles**.
   The admin has all of them; demos use the same login for simplicity.

The ILDM workspace is reached from **ILDM → Control centre** or the ILDM left
rail. The rail is 280px wide and open by default. Click `☰` to collapse it to a
76px icon rail. Below 992px it becomes a horizontal navigation bar.

## 4. Start here: Scope test map

Open **ILDM → Scope test map**. It is the fastest way to test the whole system.
It shows:

- what is implemented, partial or not implemented;
- how many demo records exist;
- exactly what to click on each page.

Always start a test pass there.

## 5. Page-by-page guide

| Page | What to do |
| --- | --- |
| Dashboard | Confirm live counts for nominations, venues, sessions and check-ins. Approve a nomination or add a check-in, then reload to see the numbers change. |
| Control centre | Use the cards to jump to major areas. This is the ILDM home page. |
| Nominations | Open a pending demo nomination, click **Approve** or **Reject**, and confirm the badge changes. |
| Sessions | Edit a demo session, save it, and confirm a Moodle calendar event is created/updated. |
| Venues | Edit the Abuja venue latitude/longitude/radius. These values drive geofenced check-in. |
| Check-in | Choose a venue, click **Capture**, allow location and camera, then submit. |
| Face enrolment | Upload a JPG/PNG of at least 96x96 px. This saves a reference image for your account. |
| Branding | Change tagline/colours, save, reload. Restore the demo colours when finished. |
| Features | Enable/disable features and watch the ILDM sidebar links change. Also sets currency and the default venue/accuracy values. |
| Plugins | Review the required/recommended plugin catalogue. This is a readiness register. |
| Costs | Edit a budget line and verify budget/spent/remaining totals. |
| Reports | Click **Run** on a demo report, then **CSV** to download it. |
| Content repository | Add/edit an item. This is a link-based inventory, not a real content library. |
| Migration | Open the demo CSV mapping to see how CSV columns map to ILDM fields, then upload a CSV to import. |
| External integrations | Create/edit an HCM or PMS connector, configure REST + OAuth2, and run it. Demo rows are disabled. |
| Rollout | Add/edit training items and support tickets. This is an admin register, not a full rollout workflow. |
| Scope test map | Return here after each change to verify the whole surface. |

## 6. Geospatial check-in — how it works

Browser geolocation works on `http://localhost` or over HTTPS. From another
computer over plain HTTP it will be blocked; use HTTPS or keep testing on this
machine.

1. Open **ILDM → Check-in**.
2. Select a venue, for example **Demo - Abuja Conference Centre**.
3. Select the demo course and enter a session name.
4. Click **Capture**.
5. Allow **location** and **camera** when the browser asks.
6. The page reads GPS coordinates, checks the reported accuracy against
   `maxlocationaccuracy` (default 100 m), captures a square camera frame, and
   stores it in the hidden form fields.
7. Click **Record attendance**.
8. Moodle calculates the distance from the selected venue using the Haversine
   formula. If the distance is inside the venue radius, status is **verified**;
   otherwise it is **failed**.
9. The result appears in the check-in table with distance in km.

Notes:

- If accuracy is too high, capture stops with an exact message. Try near a
  window or outdoors.
- If face API is enabled, the selfie is sent server-side to the internal face
  service. Otherwise `facestatus` stays `pending`.
- The capture rejects missing venue, insecure origin, denied permissions,
  location timeout, and poor accuracy before the form can be submitted.
- Server-side validation is authoritative; hidden fields are never trusted.

## 7. Face enrolment and image upload

1. Open **ILDM → Face enrolment**.
2. Choose a real JPG or PNG, at least `96x96` px.
3. Click **Save reference image**.
4. The file is saved in Moodle file storage as `face_<userid>.jpg`.
5. The page states whether a reference image exists.

If an image is rejected, the red alert now gives the exact reason, for example
`detected type is text/plain; use JPG or PNG` or
`image is 64x64 px (minimum 96x96 px)`. The validator accepts raw file-picker
bytes and base64 camera captures.

## 8. Oracle HCM and PMS integrations

There are official Oracle Fusion HCM REST APIs for workforce data such as
workers and assignments, and performance data such as goals and review
documents. Exact resource names, query parameters and required privileges vary
by Oracle release and by what your subscription has enabled. Check your tenant's
**APIs & Schema / REST API** catalogue.

This build ships a generic, configurable REST connector with:

- Bearer token authentication;
- **OAuth 2.0 client credentials**, which is the usual Oracle Fusion server-to-server flow;
- JSON request templates;
- configurable additional headers;
- JSON response paths for records, external IDs and success checks;
- field mapping into `ildm_integration_record`;
- scheduled sync through the Moodle cron task.

### Configure an Oracle HCM connector

1. Open **ILDM → External integrations**.
2. Set **Name**, for example `Oracle HCM Workers`.
3. Set **Type** to `Human Capital Management`.
4. Set **Endpoint URL** to your tenant resource, for example
   `https://<your-tenant>/hcmRestApi/resources/latest/workers`.
5. Set **Authentication method** to `OAuth 2.0 client credentials`.
6. Enter the tenant **OAuth token URL**, **client ID** and **client secret**.
   Leave scope blank unless your tenant requires one.
7. Set **HTTP method** to `GET`.
8. Set **Additional headers JSON** to `[]`, `["Accept: application/json"]`, or an
   object such as `{"Accept":"application/json"}`. Both formats are accepted.
9. Set **Records path** to the path in the JSON response that contains the
   array of records, for example `items`.
10. Set **External ID path** to the field that uniquely identifies each record,
    for example `workerId`.
11. Set **Field map JSON** to map source fields into the stored record, for
    example `{"username":"personNumber","email":"workEmail"}`.
12. Tick **Enabled**, then save.
13. Click **Run** to test immediately, or wait for cron.
14. Check the table for `lastsync` and any `lasterror`.

### Configure a PMS connector

Use the same steps with a PMS performance resource URL and Type
`Performance Management System`. The endpoint, records path and field map must
match your tenant's actual payload.

Important: the demo HCM/PMS rows are deliberately disabled and use
`.invalid` example URLs. They contain no credentials and are safe to inspect.
They cannot perform a live sync until you replace them with your tenant details.

## 9. Data and reports

- **Reports** run against ILDM tables using saved JSON filters.
- **CSV export** downloads the current report result.
- **Migration** imports a CSV using a saved mapping. The demo mapping targets
  `ildm_nomination`.
- The dashboard recalculates live from the database; there is no stale cache.

## 10. Responsive design checks

Test the following widths: `1920px`, `1366px`, `1024px`, `768px`, `390px`.

Expected behaviour:

- one ILDM sidebar only;
- the rail is fixed at the far left on large screens, open by default;
- below 992px it becomes a horizontal navigation bar;
- labels sit above inputs, and textareas/file pickers/buttons use full width;
- cards and tiles reflow into a single column on phones;
- tables scroll horizontally only when they cannot fit;
- no content is pushed to the far right and nothing is squeezed into a narrow
  centre column.

After any CSS or theme change:

```bash
sudo docker compose exec -T web php admin/cli/purge_caches.php
```

Then press `Ctrl+F5`.

## 11. Troubleshooting

| Symptom | Fix |
| --- | --- |
| Old layout after a change | Purge caches and hard-refresh. |
| `docker-compose: command not found` | Use `sudo docker compose`. |
| Geolocation blocked | Use `http://localhost` or HTTPS. |
| Camera blocked | Allow camera permission for `localhost:8081`. |
| `not valid image data` | Use a real JPG/PNG at least 96x96 px. |
| Integration OAuth fails | Check token URL, client ID/secret, tenant role grants and the endpoint URL. |
| Seeder stops | Rerun with `--force`; the full error is printed. |
| Existing Moodle/CBT unavailable | You changed something outside this Docker project; ILDM publishes only port `8081`. |

## 12. Scope reality

Implemented and testable in this build:

- ILDM theme, branding and features;
- nominations and approvals;
- sessions and Moodle calendar events;
- venues, geofenced check-in and distance calculation;
- face reference image upload;
- budget/cost tracking;
- dashboard and saved reports with CSV;
- content inventory and CSV migration;
- configurable REST integrations with Bearer/OAuth2;
- training and support registers;
- scope test map.

Partial:

- face matching depends on the internal skeleton face service;
- Oracle HCM/PMS sync needs your tenant URL, credentials and field map;
- content is a link inventory, not a full learning content library;
- rollout is an admin register, not a full workflow engine.

Not implemented:

- certificate issuance (`mod_customcert` is not installed);
- local on-device face detection;
- a certified, pre-mapped Oracle HCM/PMS data warehouse integration.
