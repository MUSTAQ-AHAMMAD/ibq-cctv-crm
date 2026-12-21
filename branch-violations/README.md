# Branch Violations

Violation tracking for Ibraq, Match, Salfa and Feelin: observation → review → branch response → management approval → closed.

- `app/` – Laravel 12 application (PHP 8.2+, SQLite for local dev/tests, MySQL-compatible migrations)
- `mockups/` – clickable design mockups of all 16 target screens (`mockups/index.html`)
- `docs/ARCHITECTURE.md` – target architecture and roadmap

## Run locally

```powershell
cd app
composer install
copy .env.example .env      # if .env is missing
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
php artisan test
```

Seeded demo users (local only, password from `SEED_PASSWORD`, default `password`):
`admin@`, `monitor@`, `reviewer@` (Ibraq), `supervisor@` (branch 1), `supervisor2@` (branch 2), `manager@` (Ibraq) — all `@example.test`.

## Built (Phase 1 MVP)
Login, dashboard, violation list with filters/queues, submit observation (multi-item, evidence upload),
violation detail, review (issue/reject), branch response (+proof), approval (approve/send back),
Arabic/English with RTL, org-scoped access, append-only status log, private evidence storage.

## SLA & escalation (Phase 2)
- Deadlines per violation type and stage (review / response / approval) in **business days**, counted in the branch's time zone, skipping the branch weekend (UAE Sat-Sun, others Fri-Sat) and public holidays.
- Every status change restarts the clock for the new stage (`app/Support/Sla/SlaService.php`).
- `php artisan sla:tick` (scheduled every 15 min; run `php artisan schedule:work` locally, or a cron/Task Scheduler entry for `schedule:run` in production) fires ladder steps at configured % of the stage time, once per stage run, and notifies the stage owner / manager / general management (in-app + mail; mail goes to the log by default).
- Admin screen `/admin/sla` edits deadlines, the ladder and holidays; `/notifications` lists alerts.

## Penalties & points (Phase 3)
- Points belong to the **branch** and live in an append-only ledger (`point_entries`; corrections are new negative rows). Each entry expires after the violation type's validity (default 90 days).
- Points are awarded when a violation is **issued** (type points + matching rules) and when an SLA ladder step flagged "counts as SLA breach" fires (150% by default). Awards are idempotent (`dedupe_key`).
- Custom rules (admin): event, optional type/severity, optional "N repeats within D days", points, notify manager.
- Sanction ladder: when a branch's active points reach a level's minimum, a sanction event is recorded and managers/admin are notified; levels flagged HR are shown as "refer to HR". Levels drop silently as points expire (`php artisan penalties:sync`, scheduled daily 02:00), so climbing again re-triggers.
- Screens: `/penalties` standings, `/penalties/branches/{id}` ledger, `/admin/penalties` configuration and manual adjustments.

## Workflow designer & organisation (Phase 4)
- The workflow now lives in the database (`workflow_statuses`, `workflow_transitions`; defaults are inserted by the migration). `/admin/workflow` edits statuses (label, colour, open/final, which SLA clock runs, progress-bar membership, initial status) and actions (from → to, roles, requires note, effect `issue`/`close`). Edits apply immediately to violations in flight; every save stores a full snapshot in `workflow_revisions`. The page warns about dead ends and unreachable statuses.
- `/admin/org` manages companies, regions and branches (timezone, weekend days); `/admin/users` manages users (role, scope, active, password reset, ≥10 chars). Admins cannot demote or deactivate themselves; supervisors must have a branch; a branch with violations or points cannot move company/region.

## CCTV triage (Phase 5)
- Detection systems post to `POST /api/intake/detections` with a bearer key created at `/admin/intake` (shown once; only its hash is stored; a key can be limited to one company and revoked). Multipart or JSON fields: `external_id`, `branch_code`, `type` (id or English/Arabic name), `title`, `camera`, `detected_at`, `files[]` (jpg/png/webp/mp4) and optional `cameras[]` (one angle name per file, same order; falls back to `camera`). Re-sending an `external_id` is idempotent.
- `/triage` groups waiting detections by type or branch (oldest first, 7/30/90 days, search, sort). A group opens a kanban: Triage, Dismissed, then one column per workflow status of the violations escalated from it. A detection page is a viewer: video/image stage, camera-angle buttons and labelled thumbnails (click to switch), and Previous/Next (also the arrow keys), plus **Escalate** (creates a violation in the initial status with the evidence attached and its SLA clock started) and **Dismiss** (reason required). Both lock the row, so a detection is handled once. Roles: monitor, reviewer, manager, admin, within their org scope.

## Branch map (Phase 5, step 3)
- `/map` plots every in-scope branch that has coordinates (set `lat`/`lng` on `/admin/org`) with a circle sized/coloured by violations in the last 7/30/90 days; a table below lists all branches (open violations, awaiting triage). `/branches/{id}` is the branch timeline: violations, CCTV detections (not for supervisors) and sanctions (not for monitors) in one feed, newest first.

## Analytics, search, release notes (Phase 5, step 4)
- `/analytics`: date range (max one year), KPIs compared with the equal-length period just before (arrows coloured good/bad; CCTV and points figures hidden from roles that can't see them), violations-per-day chart, by type, top branches, and **Export CSV** of the range's violations (scope-respecting; formula-looking cells are prefixed with `'`).
- **Ctrl+K** opens a palette: sidebar pages (instant) plus violations, branches and CCTV detections from `/search` (org-scoped, min 2 chars). `/releases` is a hand-written changelog in `resources/views/releases.blade.php`.
- Shortcuts: analytics days are UTC, not branch-local; the previous-period delta is a raw percentage with no significance test; the release notes are edited by hand; search is `LIKE`, not full-text.

## Dark mode and camera access (Phase 5, step 5)
- A moon button in the top bar toggles dark mode (saved per browser in `localStorage`; first visit follows the OS setting).
- `/admin/users` has an **Allowed cameras** column: comma-separated camera names; empty = all cameras. A restricted user only sees CCTV detections from those cameras (triage, boards, map counts, timelines, analytics, search, evidence files); others return 404. Violations already escalated stay visible per normal org scope.
- Shortcuts: dark mode overrides the main surfaces only, so a few rarely used widgets may keep light colours; camera names must match exactly (case-insensitive per the database collation) and a restricted user never sees detections that have no camera name.

## Live feed
- `/live` is a camera wall (1/4/9/16 per page, branch filter, click a tile for full screen; the layout is remembered per browser). Admins register cameras at `/admin/cameras` (branch, name, type, stream URL). Types: **HLS** (`.m3u8`, played with hls.js, native on Safari), **MP4/WebM**, and **snapshot/MJPEG** (re-fetched every 5 s). Roles: monitor, reviewer, manager, admin; org scope and each user's *Allowed cameras* list apply.
- Browsers cannot play RTSP: put a converter in front of the cameras (for example MediaMTX or go2rtc) and paste its HLS URL. The demo seed points two cameras at a public HLS test stream; the others show *Offline*.
- Shortcuts: the stream URL is sent to every user allowed to see that camera, so never put credentials in it (use a gateway with its own auth/token); no recording, PTZ, audio, saved named walls or health checks; an `http://` stream is blocked by browsers on an `https://` site; hls.js loads from jsDelivr.

## Not built yet (see docs/ARCHITECTURE.md §14)
Workflow designer, org/user admin screens, audit explorer with hash chain,
CCTV inbox, notifications, reports/exports, SSO/2FA.

## Known shortcuts
- Map: Leaflet + OpenStreetMap tiles load from unpkg/openstreetmap.org (needs internet; the table works without it); circles are per-branch counts, not a density heat layer; coordinates are typed by hand (no geocoding); timeline shows the newest 60 violations/detections and 30 sanctions.
- Triage: escalated violations reuse the detection's stored files (no copy); kanban columns show the newest 30 cards each; no server-made thumbnails/transcoding (thumbnails are the full images scaled by CSS; videos show an icon); the viewer is a page, not a modal over the board; angles are labels only, not time-synchronised playback; no ticket owner/priority at escalation (the existing review stage assigns work).
- Workflow: one workflow, no draft/publish (edits are live; revisions are a log, not a restore button). Side effects are tied to the `issue`/`close` effects and to the `respond` action key (branch-response form + proof upload); the three work-queue links in the sidebar follow the statuses that run the review/response/approval SLA stage, and their role visibility is fixed in the layout.
- Org/users: no delete (deactivate users instead); branch `weekend` is edited as raw ISO day numbers.
- HR hand-off is not integrated: a sanction only records `refer_hr`, shows it in the UI and notifies managers/admin.
- Points are per branch; there is no employee entity, so "same employee" rules and per-person sanctions are not possible yet.
- There is no appeal/reversal flow; admins correct with a negative manual adjustment. (marked `shortcut:` in code or noted here)
- Workflow transitions are code-defined (`app/Support/Workflow.php`).
- SLA % elapsed uses wall-clock time between start and due, so a stage spanning a weekend looks further along than its business-day share. A ticker that starts late fires every missed ladder step at once.
- A user has a single scope (company, region or branch) rather than multiple role assignments.
- PHP's default `upload_max_filesize` (40 MB in XAMPP) caps evidence size; raise it in `php.ini` for video.
- Evidence is stored on local disk; no virus scan or video transcoding yet.
