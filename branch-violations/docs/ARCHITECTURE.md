# Branch Violations Platform — Architecture

Status: proposal v1 · Scope: 4 brands (Ibraq, Match, Salfa, Feelin) · KSA, UAE, Oman, Kuwait, Bahrain
UI reference: `mockups/index.html` (16 screens, Arabic/English, RTL/LTR)

> Every number in section 9 is an **assumption** to be replaced with real volumes. Nothing here has been load-tested.

---

## 1. Goals and non-goals

**Goals**
1. One system of record for a violation from observation to approved closure, with who/when for every step.
2. Multi-brand, multi-country from day one: org hierarchy, scoped access, per-branch time zone and weekend.
3. Rules live in data (workflows, SLAs, penalties), so a new brand or flow needs no deploy.
4. Tamper-evident audit trail and evidence retention that can stand up to HR/legal review.
5. Grow from manual entry to automated intake (CCTV events) without redesign.

**Non-goals (for now)**: replacing HR/payroll, running the CCTV analytics itself, public-facing features.

## 2. Context

```mermaid
flowchart LR
  M[Monitoring team] --> W
  R[Reviewers / Managers] --> W
  S[Branch supervisors - mobile] --> W
  W[Web app + PWA] --> API
  CCTV[CCTV / analytics system] -->|events, clips| API
  API --> HR[HR / payroll]
  API --> MSG[Email / WhatsApp / SMS]
  API --> IDP[SSO - Azure AD / Google]
  API --> BI[BI / warehouse]
```

## 3. Architecture style

**Modular monolith** (Laravel 11, PHP 8.3), one deployable, strict module boundaries, talking through domain events. Microservices are rejected: the team is small, the domain is one bounded context, and the first real scaling pain will be media and reporting, which are solved with queues, object storage and a read model, not service splits.

| Module | Owns | Publishes events |
|---|---|---|
| Org | companies, countries, regions, branches, time zones, calendars | `BranchChanged` |
| Identity | users, roles, scopes, SSO, 2FA | `UserInvited`, `LoginFailed` |
| Violations | violation, violation items, status | `ViolationObserved`, `Issued`, `Closed` |
| Workflow | state definitions, transitions, versions, SLA timers | `Transitioned`, `SlaBreached` |
| Evidence | files, scan, transcode, retention | `EvidenceStored` |
| Rules | SLA rules, penalty/points rules | `PointsAwarded`, `SanctionTriggered` |
| Notifications | templates, channels, preferences | — |
| Intake | CCTV event inbox, bulk import | `ObservationDrafted` |
| Reporting | read models, exports, scheduled reports | — |
| Audit | append-only log, hash chain | — |

Rule: a module reads another module's data only through its public service or an event, never its tables.

## 4. Runtime topology

```
Browser/PWA ─► CDN ─► Load balancer ─► Web/API (stateless, N instances)
                                          │
        ┌─────────────┬───────────────────┼───────────────┬────────────────┐
     MySQL primary   Redis            Object storage   Queue workers    Scheduler
     + read replica  cache/queue/     (S3-compatible)  media, notify,   SLA ticks,
                     locks                              exports, ingest  retention
                                          │
                              Reporting store (replica / ClickHouse later)
```

- API instances are stateless; sessions and cache in Redis, so horizontal scaling is trivial.
- Queue workers are separate processes per queue (`media`, `notify`, `sla`, `export`, `ingest`) so a video backlog never delays notifications.
- Evidence is uploaded **directly to object storage** with signed URLs; the app never proxies large files.

## 5. Data model (core)

```mermaid
erDiagram
  COMPANY ||--o{ COUNTRY_UNIT : has
  COUNTRY_UNIT ||--o{ REGION : has
  REGION ||--o{ BRANCH : has
  BRANCH ||--o{ VIOLATION : receives
  VIOLATION_TYPE ||--o{ VIOLATION_ITEM : classifies
  VIOLATION ||--|{ VIOLATION_ITEM : contains
  VIOLATION ||--o{ EVIDENCE : has
  VIOLATION ||--o{ RESPONSE : answered_by
  VIOLATION ||--o{ STATUS_LOG : records
  WORKFLOW_VERSION ||--o{ VIOLATION : governs
  USER ||--o{ ROLE_ASSIGNMENT : holds
  ROLE_ASSIGNMENT }o--|| ORG_NODE : scoped_to
  VIOLATION ||--o{ POINT_LEDGER : yields
```

Key decisions:
- `violation` stores `branch_id`, denormalised `company_id/country_id/region_id` (indexed) so scope filters and reports never join up the tree.
- `violation_item` lets one visit log several violations for the same branch (as the original form does).
- `workflow_version_id` is pinned on each violation: editing a workflow never changes in-flight items.
- All timestamps are UTC; `branch.timezone` and `branch.weekend` are used for display and SLA maths.
- `status_log` and `audit_event` are append-only; `audit_event.hash = H(prev_hash + payload)` gives tamper evidence.
- `point_ledger` is a ledger (credits, expiries), never a mutable counter, so penalties are explainable.
- Soft delete only; hard delete happens through retention jobs.

## 6. Access control

Two questions on every request: **what** may the user do (role permissions) and **where** (scope).

- Roles: Monitor, Reviewer, Branch Supervisor, Manager, Admin (extensible).
- Scope = an org node (group, company, country, region, branch). A user can hold several `role_assignment`s, e.g. *Reviewer @ Ibraq* and *Reviewer @ Match-Western*.
- Scope is enforced in the **query layer** (a global scope on `Violation`, `Evidence`, `Response`), not only in controllers or the UI, so an API or export cannot leak other branches.
- Supervisors see only their branch; monitors see only what they logged plus their region's queue; reviewers see pending items in scope.
- Admin-only actions (workflow publish, role changes) require 2FA re-confirmation.

## 7. Workflow, SLA and penalties

**Workflow engine** — states and transitions stored in tables, versioned.

```
Observed → Under review → Issued → Awaiting response → Response submitted → Closed
              │ reject                    ▲ send back ───────────┘ (Approval)
              ▼
           Rejected
```

A transition row defines: allowed roles, required fields (e.g. reason), side effects (notify, start timer, award points). The transition service is the only code path that changes status; it writes `status_log` and emits an event in one DB transaction (transactional outbox).

**SLA** — per violation type and stage, in business days, computed in the branch's time zone and weekend. The scheduler enqueues `SlaTick` jobs; escalation ladder (T+0 notify, 50% reminder, 100% escalate + mark overdue, 150% escalate to GM + penalty points) is configuration.

**Penalties** — `Rules` module consumes `Issued` / `Closed` / `SlaBreached` events and writes to `point_ledger`; sanction thresholds trigger `SanctionTriggered` which the HR integration handles. Rule definitions are data (condition + action), evaluated by a small rules evaluator; no free-form code.

## 8. Evidence pipeline

1. Client asks API for a signed upload URL, uploads straight to storage (chunked for video).
2. `EvidenceStored` → worker: virus scan → hash (SHA-256) → thumbnail / poster frame → video transcode (H.264, 720p proxy) → mark `ready`.
3. Original is kept immutable; viewers use the proxy via short-lived signed URLs.
4. Retention class per file (e.g. closed + N years), legal-hold flag blocks deletion.
5. Allowed types/size are validated at URL-issue time **and** re-checked by content sniffing after upload.

Video is the dominant storage and cost driver; lifecycle rules move closed-case originals to cold storage.

## 9. Capacity assumptions (replace with real numbers)

| Item | Assumption | Consequence |
|---|---|---|
| Branches | ~400 | Small; org tree fits in cache |
| New violations / day | 50–300 (peaks after CCTV intake) | Single MySQL primary is ample |
| Evidence per violation | 3 files, ~60 MB avg | ~1–5 TB/year → object storage + lifecycle |
| Concurrent users | < 300 | 2–3 app instances + 1 worker host |
| Audit events / day | ~20k | Partition `audit_event` by month |
| CCTV events / day | 1–5k (before filtering) | Dedicated `ingest` queue, confidence threshold |

Scale levers, in order: cache org tree → read replica for reports → partition `status_log`/`audit_event` → move reporting to a columnar store → split Evidence/Intake workers to their own hosts.

## 10. Integrations

| System | Direction | Mechanism |
|---|---|---|
| CCTV / analytics | in | Webhook or queue → `Intake` creates a *draft* observation with clip + confidence; a human converts or dismisses (never auto-issue) |
| HR / payroll | out | Event `SanctionTriggered` → outbound webhook/API with retry + dead-letter; reconciliation report |
| SSO | in | OIDC (Azure AD / Google) with just-in-time user provisioning to a default scope |
| Email / WhatsApp / SMS | out | Notification module, provider adapters, per-user channel preferences, template per language |
| BI | out | Nightly export or CDC to reporting store |

Public API: versioned REST (`/api/v1`), token auth (Sanctum), idempotency keys on write endpoints used by integrations, rate limits per token.

## 11. Security and compliance

- SSO + optional password with 2FA; session timeout; login throttling.
- All traffic TLS; secrets in a vault, never in the repo; encrypted DB backups.
- Signed, expiring evidence URLs; no public buckets.
- Field-level encryption for sensitive free-text (employee names in notes) — decision pending legal review.
- **Data protection**: violations may name employees (personal data). Confirm Saudi PDPL / UAE PDPL obligations, in-country hosting requirements, retention periods and data-subject access procedure **before** go-live. This document does not assume the answer.
- Audit export for regulators; admin actions always logged with IP and before/after values.

## 12. Localisation

Arabic (RTL) and English (LTR) throughout; all strings from translation files; Hijri date display option; numerals configurable (Arabic-Indic / Western); PDF reports need an embedded Arabic font. Violation types, regions and statuses carry `name_ar` and `name_en`.

## 13. Technology

| Layer | Choice | Why |
|---|---|---|
| Backend | Laravel 11 / PHP 8.3 | Matches the existing XAMPP/PHP environment; auth, queues, policies, i18n built in |
| Frontend | Inertia + Vue 3, Tailwind (RTL), PWA | App-like tables and offline capture without a separate API-only SPA |
| DB | MySQL 8 | Familiar, adequate; partitioning for log tables |
| Cache / queue | Redis + Laravel Horizon | Queue monitoring, rate limits, locks |
| Files | S3-compatible storage + CDN | Direct upload, lifecycle, signed URLs |
| Search | MySQL FULLTEXT first; OpenSearch only if needed | Avoid early infra |
| Reports | Laravel Excel, DomPDF (Arabic font) | Exports |
| Quality | Pest/PHPUnit, Playwright for key flows, larastan | Workflow and scope rules need tests |
| Ops | Docker, CI/CD, Sentry, metrics, centralised logs | |

## 14. Delivery plan

| Phase | Scope | Exit criteria |
|---|---|---|
| 0 — Foundations | Repo, CI, Org + Identity + scopes, i18n/RTL shell | Scoped login works, test suite runs in CI |
| 1 — MVP | Submit, review, issue, branch response, approval, evidence, audit, basic dashboard | One brand end-to-end in staging; scope-leak tests pass |
| 2 — Operate | SLA timers + escalation, notifications, PWA capture, admin for types/SLAs/users | Overdue items escalate automatically |
| 3 — Scale | Configurable workflows, penalty rules, SSO, HR integration, reports | Second brand onboarded with no code change |
| 4 — Intelligence | CCTV intake, branch risk score, warehouse, appeals | Draft observations flowing with measured precision |

## 15. Key risks

| Risk | Mitigation |
|---|---|
| Scope leak (user sees another brand/branch) | Query-layer scopes + automated tests per role × endpoint |
| Workflow flexibility becomes a trap | Version and simulate before publish; limit to states/transitions/side-effect catalogue |
| Video cost and upload failures | Direct chunked upload, proxies, lifecycle to cold storage |
| CCTV false positives flood reviewers | Human-in-the-loop inbox, confidence threshold, precision dashboard |
| Legal exposure from employee data | Early legal review (section 11), retention and access rules |
| SLA wrong across countries | Per-branch time zone and weekend, tested with fixtures per country |

## 16. Open questions

1. Real branch count, daily volume and evidence size (replaces section 9).
2. Do monitors log in, or is any intake public?
3. Is a supervisor tied to one branch or several?
4. Do penalties feed payroll automatically or only notify HR?
5. Hosting location constraints per country.
6. Does the CCTV system expose events (webhook/queue/API), and who owns detection quality?
7. Build inside `ibq-cctv-crm` or as a separate deployable (current files live under `branch-violations/`).
