# Customization guide

ILDM customization is managed in Moodle, not by editing SCSS or plugin files. The control centre is at **Site administration > ILDM** and also at `/local/ildm/index.php`.

## Branding

Open **Site administration > ILDM > Branding** to change:

| Field | Effect |
| --- | --- |
| Site name | Updates `$CFG->sitename` via `set_config('sitename', ...)`. |
| Tagline | Displayed in the control centre and injected as a meta description. |
| Primary colour | Sets `$primary` in Boost SCSS and button/navbar colours. |
| Secondary colour | Sets `$secondary` in Boost SCSS and footer text colour. |
| Accent colour | Sets card borders and the ILDM accent bar. |
| Logo | Saves to `core_admin/logo`; used by Moodle renderers across themes. |
| Compact logo | Saves to `core_admin/logocompact`; used in the navbar. |
| Favicon | Saves to `core_admin/favicon`; the renderer requests it at `64x64`. |
| Footer text | Appended to the footer when **Show footer text** is enabled. |

Saving calls `theme_reset_all_caches()` so colour and logo changes apply immediately.

## Feature toggles

Open **Site administration > ILDM > Features and plugins** to turn features on or off:

- Training nominations and approvals
- Budget and cost tracking
- Geospatial and facial check-in
- Reporting dashboard
- Certificates
- Oracle HCM integration
- External facial recognition API

Disabled features are removed from the control centre and their pages throw a Moodle exception if opened directly.

## Theme

`theme_ildm` is a child theme of Boost. It does not duplicate Boost layouts. It delegates SCSS to Boost and injects ILDM variables through:

- `theme_ildm_get_pre_scss()` → `\local_ildm\branding::pre_scss()`
- `theme_ildm_get_extra_scss()` → `\local_ildm\branding::extra_css()`

Select **Appearance > Themes > Theme selector > ILDM** after installing.

## Venues and attendance

Open **ILDM > Attendance venues** to add named venues with:

- Latitude and longitude
- Radius in metres
- Enabled flag

The check-in page uses browser geolocation and camera capture. It stores a selfie in the user's private file area `local_ildm/selfie` and calculates distance with the Haversine formula. If the external face API is enabled, the image is POSTed as JSON and a `verified`, `failed` or `pending` result is stored.

## Dynamic admin workspace

Administrators configure the remaining deliverables from the control centre:

| Page | What it controls |
| --- | --- |
| Training sessions | Session name, course, venue, trainer, date, capacity, status and Moodle calendar event. |
| Saved reports | Report name, approved data source, filter, selected fields and CSV export. |
| Data migration | CSV upload, column-to-field mapping, import execution and error log. |
| External integrations | HCM, PMS, content and other HTTP endpoints with headers, templates, paths, token, interval and run-now action. |
| Content repository | Title, course, category, type, URL and tags. |
| Training and support | User/admin training items and the support register with owner and status. |
| Plugin catalogue | Add, edit, delete and reset the plugin checklist used on the plugin page. |

The scheduled task `local_ildm\task\sync_integrations` checks enabled integrations every minute and runs each one when its `nextrun` time is due.

## Reports

The dashboard reads live counts and totals from the ILDM tables. Saved reports are defined in **ILDM > Saved reports** using the whitelisted fields in `local_ildm\dynamic::FIELDS`. `block_configurable_reports` can still be added for custom ad-hoc reports.

## Troubleshooting

- **Colours did not change** — purge caches and confirm theme ILDM is selected.
- **Logo did not change** — use PNG/JPG, then purge caches.
- **Check-in says outside radius** — confirm browser location permission and venue coordinates.
- **Feature page disabled** — enable it in **Features and plugins**.
- **Plugin not detected** — install it into the matching directory under `public/` and purge caches.
