# ILDM + Moodle user guide

This guide covers the isolated ILDM test deployment at `http://localhost:8081`.
It explains Moodle basics, the ILDM admin workspace, profile-image enrolment,
login face checks, per-quiz proctoring, geospatial check-in, the passport photo
sample and upload preview, and the external HCM/PMS connector.

ILDM changes are confined to this Docker project. Existing Moodle on port `80`,
CBT/`exam.local` on port `8080`, MySQL on `3306`, `/var/moodledata`, Apache and
other Docker projects are not touched.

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
| Face service | Docker service `face:8000`, internal only |
| Theme | `ildm` |
| Existing Moodle/CBT | Untouched on ports `80` and `8080` |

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

## 2. First-run setup and upgrades

Demo data is idempotent. After pulling new code, rebuild the custom images,
apply the database upgrade, refresh the seed data and purge caches:

```bash
cd /var/www/ildm-moodle
sudo docker compose up -d --build face web cron
sudo docker compose exec -T web php admin/cli/upgrade.php --non-interactive
sudo docker compose exec -T web php public/local/ildm/cli/seed_demo.php --force
sudo docker compose exec -T web php admin/cli/purge_caches.php
```

Four contributed plugins are installed at `public/mod/customcert`,
`public/mod/attendance`, `public/mod/checkin` and
`public/blocks/configurable_reports`. Their original archives are kept in
`plugins/`. The web and cron containers mount all four read-only, so they do not
need a separate host install. The `mod_checkin` archive extracted to a
GitHub-style folder and was renamed to `public/mod/checkin`.

Then hard-refresh the browser with `Ctrl+F5`.

The seeder creates users, a course, venues, sessions, nominations, budgets,
check-ins, content items, reports, a CSV mapping, disabled HCM/PMS integration
configs, training items and support tickets. It does **not** create Moodle quiz
activities; create one in the demo course before configuring quiz proctoring.

Sample profile images can be regenerated locally with:

```bash
php public/local/ildm/cli/generate_samples.php
```

## 3. Moodle basics

1. Open `http://localhost:8081`.
2. Log in as `admin` / `AdminTest2026!`.
3. The ILDM theme is active. On ILDM pages, the left rail is the only sidebar;
   Moodle Boost drawers are hidden there.
4. The demo course `ILDMDEMO` is in **Dashboard → My courses**.
5. Demo users are under **Site administration → Users → Accounts → Browse
   users**. Search for `ildm`.
6. ILDM capabilities are under **Site administration → Users → Define roles**.
   The admin has all of them; demo users rely on the standard authenticated user
   role.

The ILDM workspace is reached from **ILDM → Control centre** or the ILDM left
rail. The rail is 280px wide, fixed to the extreme left and open by default.
Click `☰` to collapse it to a 76px icon rail. Below 992px it becomes a
horizontal navigation bar.

## 4. Start here: Dashboard

Open **ILDM → Reporting dashboard**. It shows live counts for nominations,
venues, check-ins and verified attendance (managers also see budget figures).
Start a test pass there, then use the page-by-page guide below.

## 5. Page-by-page guide

| Page | What to do |
| --- | --- |
| Dashboard | Confirm live counts. Approve a nomination or add a check-in, then reload. |
| Control centre | Jump to major ILDM areas. This is the ILDM home page. |
| Nominations | Approve or reject a pending demo nomination; the badge changes. |
| Sessions | Edit a session and confirm the Moodle calendar event is created/updated. |
| Venues | Edit venue latitude, longitude and radius. These drive check-in and quiz venue gates. |
| Check-in | Pick an open session you are enrolled in, stand inside its venue, complete the live face check, then record attendance. |
| Learning library | Any staff member can search and open training materials, linked courses and attached files. |
| Face enrolment | Compare with the passport-style sample, preview your JPG/PNG, then save and see the first-upload lock. |
| Quiz proctoring | Select quizzes, require face/venue checks, set token lifetime, and unlock profile images. |
| Branding | Change tagline/colours, save, reload, then restore demo colours. |
| Features | Toggle features, set currency, default venue, accuracy, face tolerance, and watch sidebar links change. |
| Plugins | Review the readiness catalogue. |
| Costs | Edit a budget line and verify totals. |
| Reports | Run a demo report, then export CSV. |
| Content repository | Managers add/edit library items: title, category, type, course, link and uploaded files. |
| Migration | Upload a CSV, map its columns, then import into Moodle users, courses, enrolments, appraisals, library items or ILDM tables. |
| External integrations | Configure REST/OAuth2 connectors. HCM creates/updates users, PMS stores appraisals. Demo rows are disabled. |
| Training and performance | Managers compare each person's latest appraisal with their verified attendance, approved nominations, completions and certificates. |
| Rollout | Add training items and support tickets. |

The installed contributed plugins now show **Installed** on **ILDM → Plugins**:

- enable **Certificates** on the Features page, then add a **Custom
  certificate** activity in a course;
- add an **Attendance** activity for Moodle-native session attendance;
- add a **Checkin** activity for the plugin's own geolocation flow;
- add the **Configurable reports** block to a course or dashboard for custom
  SQL-based reports.

ILDM does not auto-issue certificates from nominations or course completion.
`mod_attendance` and `mod_checkin` are alternatives to the bundled ILDM check-in,
not part of the ILDM proctoring gate.

## 6. First login for a learner: required profile image + face check

The profile-image rule is controlled by **Features → Require profile image and
login face check** (`feature_faceprofile`, on by default). Users who hold
`local/ildm:manage`, including the admin, bypass this flow for testing and
administration.

1. Log in as `ildmlearner1` / `DemoPass2026!`.
2. On the dashboard, course page or quiz page, ILDM redirects to **Facial
   recognition enrolment**.
3. View the single **Passport-style photo sample** shown above the form.
4. Choose a clear JPG or PNG front-facing photo. It must be at least `96x96` px.
5. Check **Your photo preview** to confirm the selected image before saving.
6. Click **Save reference image**.
7. The image is stored in Moodle file storage as `face_<userid>.jpg` and is
   immediately locked. The page shows the locked notice.
8. ILDM then redirects to **Confirm your identity**.
9. Move to a bright, evenly lit place and keep your face clear and uncovered.
10. Click **Start camera and capture poses**. The live video preview appears.
11. Follow each instruction and click **Capture** for: face forward, turn left,
    turn right, look up, look down, and blink. Thumbnails confirm each saved
    pose; use **Start again** if you need to retake them.
12. Click **Confirm your identity**. All six poses are compared server-side with
    the saved reference image by the built-in face service, and the blink
    capture is checked for closed eyes. Only a verified set continues to the
    original page.

The capture screen is a dedicated responsive workspace, not a standard Moodle
form: the pose checklist sits beside the live preview on desktop, then stacks
into one column on tablets and phones. The current pose is highlighted, captured
poses get a green tick, and all buttons remain full-width on small screens.

On subsequent logins the user is not asked to upload again. They are asked for
the same six-pose webcam check before continuing. The verification is stored in
the current Moodle session; logging out and back in requires a new face check.

If a user has no reference image, ILDM keeps sending them back to face
enrolment. If the face service is unavailable or returns an error, the check
fails closed and the user cannot continue.

## 7. Profile image lock and admin unlock

After the first successful upload, `ildm_face_lock` records the user as locked.
The learner cannot replace the image through the normal form. An administrator
opens **ILDM → Quiz proctoring** and chooses one of:

- **Allow all users to replace their profile image** — a global override. When
  ticked, every user can replace their image, regardless of the per-user rows.
- The **Unlocked** checkbox for one user — allows only that user to replace the
  image.

Save the form. The user can then revisit **Face enrolment** and upload again.
The next successful upload re-locks that user's image.

If an admin unlocks a user but the user still sees the locked notice, purge
caches and reload; the lock is read directly from the database, so this is
usually a stale browser page.

## 8. Passport photo sample and upload preview

One fictional passport-style example is included:

| File | Where it appears |
| --- | --- |
| `public/local/ildm/samples/sample-passport.jpg` | Displayed directly on **Face enrolment** |

Use it to check the expected framing: one clear front-facing head-and-shoulders
photo on a plain background, with no hat or sunglasses. There are no download
buttons now; the sample is shown inline on the page.

After you choose a JPG or PNG in the upload form, **Your photo preview** shows
that file immediately, before you click **Save reference image**. If the page
reloads because validation failed, the selected file is previewed from Moodle's
draft file area.

Important: this is a locally generated illustration, not a photograph of a real
person. It is suitable for testing the sample display, upload, preview, storage,
locking and capture UI. The dlib face service may not detect it as a face, so use
a real front-facing photograph when you want a successful face match.

## 9. Per-quiz face and venue proctoring

Only quizzes selected by an administrator in this ILDM project are gated.
Nothing is implemented in or sent to `exam.local` or any external CBT portal.

### 9.1 Set the checks on the quiz itself

1. Open the course, turn editing on and add or edit a **Quiz**.
2. In the quiz settings, open **ILDM identity checks**.
3. Tick **Require face verification** and/or **Require venue verification**.
   When the venue check is on, choose the **Allowed venue** (Moodle will not
   save the quiz without one).
4. Save. Leave both unticked for a normal quiz.

**ILDM → Quiz proctoring** lists every quiz with its checks and an **Edit in
quiz settings** link, and is where you manage profile photo locks.

### 9.2 Timing

A learner passes the checks when they start an attempt. They are not checked
again during that attempt. **Verification lifetime in seconds** (default 900)
only limits how long after passing they can start the attempt.

### 9.3 What a learner sees

1. The learner opens a quiz through the course or pastes the direct quiz URL.
2. ILDM checks the profile image and login face verification first.
3. If the quiz is gated and there is no current verification token, ILDM
   redirects to **Verify before quiz**.
4. The learner clicks **Start camera and capture poses**:
   - browser geolocation is read;
   - reported GPS accuracy must be at or below **Maximum GPS accuracy** from
     **Features** (default 100 m);
   - a live video preview appears;
   - the learner captures face forward, left, right, up, down and blink;
   - thumbnails confirm each pose and all values are written to hidden fields.
5. The learner clicks **Verify and start quiz**.
6. The server independently recalculates the Haversine distance from the venue
   coordinates and checks it against the venue radius in metres. Hidden
   coordinates are never trusted.
7. The server sends all six captures and the stored reference image to the
   internal face service when face verification is required. The blink capture
   must show closed eyes.
8. On success, a check-in row records user, course module, coordinates,
   distance, face result and face distance; a verification token is issued and
   the learner lands on the Moodle quiz page.
9. On failure, the exact reason is shown and no token is issued.

Admins can bypass the gates. This is deliberate so you can configure quizzes
without being locked out.

## 10. How geospatial capture works

Browser geolocation works on `http://localhost` and over HTTPS. From another
machine over plain HTTP it is blocked by the browser; the Caddy HTTPS profile is
not enabled in this test stack, so test from this machine or enable HTTPS first.

The flow is:

1. **Venue setup** — an admin creates a named venue with latitude, longitude
   and radius in **Venues**. The same venue can be used by check-ins and quizzes.
2. **Accuracy gate** — the browser reports coordinates plus an accuracy radius
   in metres. Values above the configured maximum are rejected before submit.
3. **Capture** — the camera frame and location are placed in hidden fields.
4. **Server validation** — Moodle recalculates distance with the Haversine
   formula and decides `verified` or `failed`.
5. **Audit** — `ildm_checkin` stores the result, including `cmid` for quiz
   gate events, so reports and the dashboard can show what happened.

For course pages, ILDM applies the identity gate: profile image plus login face
check. Venue geofencing is applied per selected quiz, not continuously while
browsing course content.

## 11. Face service and tolerance

The authoritative engine is the Docker `face` service. It is reachable from Moodle
as `http://face:8000/verify` and is not published to the host. It uses
`face_recognition`/dlib and requires exactly one detectable face in both the
reference and every posed capture. A live check sends six images: front, left,
right, up, down and blink. All must match the reference; turn poses get a small
extra tolerance because dlib is less accurate at an angle. The blink capture is
also checked with eye landmarks to confirm the eyes are closed.

On **Features → Geospatial-facial recognition**:

- **Facial recognition endpoint URL** should normally stay
  `http://face:8000/verify`;
- **API token** is optional and is sent as a Bearer token if filled;
- **Face match tolerance (0.2-1.0)** is sent with every request. Lower values
  are stricter; `0.6` is the normal dlib default.

After changing `docker/face-service/app.py`, rebuild the service:

```bash
sudo docker compose up -d --build face
sudo docker compose logs -f face
```

Do not change the service port mapping; only Moodle needs access to it.

## 12. Oracle HCM and PMS integrations

Official Oracle Fusion HCM REST APIs cover workers and assignments, and PMS
coverage varies by tenant. Check your tenant's **APIs & Schema / REST API**
catalogue for exact resource names and privileges.

This build ships a generic, configurable REST connector with Bearer token or
OAuth 2.0 client credentials, JSON templates, configurable headers, response
paths, field mapping and cron sync.

1. Open **ILDM → External integrations**.
2. Set a name and type, for example `Oracle HCM Workers` /
   `Human Capital Management`.
3. Set **Endpoint URL** to your tenant resource.
4. Set **Authentication method** to `OAuth 2.0 client credentials`.
5. Enter tenant **OAuth token URL**, **client ID** and **client secret**. Leave
   scope blank unless required.
6. Set **HTTP method**, usually `GET`.
7. Set **Additional headers JSON**, for example `["Accept: application/json"]`.
8. Set **Records path** (for example `items`), **External ID path** (for example
   `workerId`) and **Field map JSON**. Keys are ILDM/Moodle fields, values are
   paths in each external record, for example
   `{"username":"personNumber","idnumber":"personNumber","email":"workEmail","firstname":"names.firstName","lastname":"names.lastName","department":"assignment.departmentName"}`.
   - **HCM** records create or update Moodle users (matched by idnumber, then
     username, then email). New users must change their password at first login.
   - **PMS** records are stored as appraisals. Map `username`/`idnumber`/`email`
     plus `period`, `rating`, `score`, `objectives`, `reviewer`.
   - **Content** records become learning library items (`title`, `url`,
     `category`, `type`, `tags`, `course`).
   Each record's status shows **applied**, **stored** or **error** with a reason.
9. Tick **Enabled**, save, then click **Run** or wait for cron.
10. Check `lastsync` and `lasterror`.

Use the same steps for PMS. The seeded HCM/PMS rows are disabled and use
`.invalid` example URLs. They contain no credentials and are safe to inspect,
but **Run** will fail until you enter real tenant details.

## 13. Data and reports

- **Reports** run against ILDM tables using saved JSON filters.
- **CSV export** downloads the current report result.
- **Migration** imports a CSV using a saved column mapping. Targets:
  `moodle_user`, `moodle_course` (category by id, idnumber or name; created if
  missing), `moodle_enrolment` (user + course short name + role, default
  student), `appraisal`, `content`, and the ILDM tables. Imported historic
  check-ins are marked **imported**, never verified.
- **Training and performance** links training activity to appraisal scores.
- The dashboard recalculates live from the database.

## 14. Responsive design checks

Test at `1920px`, `1366px`, `1024px`, `768px` and `390px`.

Expected behaviour:

- one ILDM sidebar only, fixed at the far left on large screens;
- below 992px it becomes a horizontal navigation bar;
- labels sit above inputs; textareas, file pickers, selects and buttons use
  consistent full-width styling;
- cards, badges, tables and proctoring rows reflow or scroll without squeezing
  content into a narrow centre column;
- no horizontal page overflow on phones.

After any CSS, theme or plugin UI change:

```bash
sudo docker compose exec -T web php admin/cli/upgrade.php --non-interactive
sudo docker compose exec -T web php admin/cli/purge_caches.php
```

Then press `Ctrl+F5`.

## 15. Troubleshooting

| Symptom | Fix |
| --- | --- |
| Old layout after a change | Run the plugin upgrade, purge caches, then hard-refresh. |
| Raw `[[facecaptureguide]]` tokens on capture page | Run the upgrade and purge caches. Capture labels are now built into the plugin, so they render correctly even before the language cache refreshes. |
| `docker-compose: command not found` | Use `sudo docker compose`. |
| New proctoring page missing | Run the upgrade step, purge caches, and check the admin has `local/ildm:manage`. |
| No quizzes listed | Create a Moodle quiz in a course first; the seeder does not create one. |
| Learner stuck on face enrolment | Upload a real JPG/PNG at least 96x96 px. The image is required before continuing. |
| Learner cannot replace profile image | Expected after first upload. Unlock globally or for that user on **Quiz proctoring**. |
| Login face check always fails | Work in bright light, keep your face clear, complete all six poses, and use a real front-facing photo. Distinct captures are required; synthetic samples may not be detected. |
| Face check fails after code change | Rebuild with `sudo docker compose up -d --build face`; tolerance is now sent per request. |
| Quiz opens without gate | The quiz is not selected on **Quiz proctoring**, or the learner holds `local/ildm:manage`. |
| Verification expired | The token lifetime elapsed; complete the quiz gate again. |
| Geolocation blocked | Use `http://localhost` or HTTPS. Other machines need HTTPS for browser location. |
| Camera blocked | Allow camera permission for `localhost:8081`. |
| Poor accuracy message | Move near a window/outdoors or raise `maxlocationaccuracy` in **Features**. |
| Outside venue message | The learner's calculated distance exceeds the venue radius; edit the venue or move to the venue. |
| `not valid image data` | Use a real JPG/PNG at least 96x96 px. |
| Integration OAuth fails | Check token URL, client ID/secret, grants and endpoint URL. |
| Seeder stops | Rerun with `--force`; the full error is printed. |
| Existing Moodle/CBT unavailable | You changed something outside this Docker project. ILDM publishes only port `8081`. |

## 16. Scope reality

Against the 12 items in the ILDM scope document:

1. System selection/configuration: Moodle 5.3 + ILDM plugin, theme, branding, features.
2. Nomination and approval workflow: staff see their own; approvers cannot decide their own.
3. Scheduling and delivery tracking: sessions with calendar events; attendance tied to sessions.
4. Geospatial-facial recognition: session check-in and quiz gates need venue radius plus live multi-pose face match.
5. Content repository: managed library with uploaded files, searchable by all staff.
6. Budget and cost tracking: budgets, spend, nomination costs (managers only).
7. Reporting and analytics: dashboard, saved reports with CSV, configurable reports, training vs performance.
8. Data migration: CSV into Moodle users, courses, enrolments, appraisals, library and ILDM tables.
9. User training and rollout: rollout and training registers, this guide.
10. Post-implementation support: support ticket register.
11. Modifications for user departments: features toggles and branding.
12. Oracle HCM and PMS integration: REST/OAuth2 connector that creates users and stores appraisals.

Certificates come from `mod_customcert` (use its automatic issue settings).

Still depends on your environment: real Oracle tenant URLs, credentials and the
field map; a real front-facing reference photo for each person; HTTPS for
geolocation from other machines.
