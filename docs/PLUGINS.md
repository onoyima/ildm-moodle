# ILDM plugin catalogue

The **ILDM > Plugin checklist** page detects installed plugins and maps them to deliverables. Status is read from the active Moodle codebase; enabling or disabling a feature is separate from installation. Administrators can add, edit, delete or reset catalogue entries on the same page; the editable catalogue is stored in `local_ildm/plugincatalogue`.

## Bundled custom plugins

| Component | Path | Purpose |
| --- | --- | --- |
| `local_ildm` | `public/local/ildm` | Control centre, nomination workflow, budgets, venues, geofenced check-ins, dashboard, privacy API, hooks and events. |
| `theme_ildm` | `public/theme/ildm` | Boost child theme that injects ILDM colours and layout styling from the CMS branding page. |
| `face` | `docker/face-service` | Stateless Python service that validates real JPG/PNG images, detects faces and compares selfies with enrolled reference images. |

## Contributed plugins

| Component | Install path | Deliverable | Source |
| --- | --- | --- | --- |
| `mod_customcert` (installed, v5.3.5) | `public/mod/customcert` | Dynamic training certificates | https://marketplace.moodle.com/plugins/mod_customcert |
| `mod_attendance` | `public/mod/attendance` | Session attendance tracking | https://marketplace.moodle.com/plugins/mod_attendance |
| `mod_checkin` | `public/mod/checkin` | Geolocation-based check-in alternative | https://marketplace.moodle.com/plugins/4193 |
| `block_configurable_reports` | `public/blocks/configurable_reports` | Custom reports and analytics | https://marketplace.moodle.com/plugins/block_configurable_reports/versions |

`mod_customcert` supports Moodle 2.9 through 5.3. Version 5.3.5 is installed from `plugins/mod_customcert_2026100505.zip`; the original archive is kept for reference. `mod_attendance` and `mod_checkin` overlap with the bundled geofenced check-in. Install either only if the bundled implementation does not meet the deployment requirement.

## Core plugins used

| Component | Purpose |
| --- | --- |
| `enrol_lti` | LTI integration with external learning systems. |
| `auth_oauth2` | OAuth2 identity integration. |
| `core_admin` | Stores logo, compact logo and favicon for all themes. |
| `core_admin` settings | Theme reset callback used after branding changes. |

## Installation pattern

Download or clone a contributed plugin, extract it into the matching path under `public/`, then run:

```bash
php admin/cli/upgrade.php --non-interactive
php admin/cli/purge_caches.php
```

After upgrade, revisit **ILDM > Plugin checklist**. Installed components show **Installed**; missing components show **Not installed**.

## Integration notes

- Oracle HCM integration is a feature toggle in `local_ildm`; it does not install Oracle software. Configure the identity/HCM connection through the organisation's integration layer.
- Facial recognition uses the bundled `face` service by default at `http://face:8000/verify`. The endpoint accepts JSON with `userid`, `image` and `reference`, validates real images, detects one face per image, and returns `verified`, `distance` and `tolerance`. Users enrol their reference image from **ILDM > Facial recognition enrolment**.
- Certificates are enabled through the `certificates` toggle but require `mod_customcert` to issue them.
