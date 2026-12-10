# Risk Management Module

Built from scratch per the FPPI006 handover brief, then corrected twice against FCU's actual
documents once those were supplied: their ISO 31000-aligned SOP (`SD-BPL-01 Risk Management
Guidelines`) and their real Excel risk register (`F-BPL-004`). The brief's assumptions (a continuous
1-5 severity scale, four rating bands including "Extreme", six generic categories, a Strategic/
Operational category field, a "Key Source" tag) didn't hold up against the real documents — see
"Scoring model" and "What got corrected" below. A prior audit of this repo (all branches, full git
history, live schema) found no trace of a Risk or SOAR module at all, so this is a new
implementation, not a continuation.

## What got corrected, and why

1. **Consequence scoring** — the brief assumed a single 1-5 severity value. SD-BPL-01 actually rates
   consequence across seven fixed impact categories independently (see below), each NE/1/3/5, taking
   the highest as the Consequence Rating.
2. **Rating bands** — the brief assumed four bands (Low/Medium/High/Extreme). SD-BPL-01's own Risk
   Rating Matrix has only three: Low 1-3, Medium 4-10, High >10.
3. **Categories and "Key Source"** — SD-BPL-01's guideline document has a "RISK CATEGORIES" section
   naming Strategic and Operational, which was initially built as a per-risk dropdown field (with a
   dependent Key Source tag). Checking the actual register form (F-BPL-004) showed neither field
   exists there at all — Strategic vs. Operational describes *which identification process* was used
   (SOAR Analysis for Strategic, a department-level register exercise for Operational), not a value
   stored per risk. Both fields were removed; `risk_categories` and its admin UI don't exist in this
   module.
4. **Register fields** — once category/key source were dropped, the rest of `risks` was re-audited
   against F-BPL-004's actual columns and trimmed/renamed to match (see Schema overview): `iso_clause`,
   `source` (the internal/external/SOAR/audit enum), free-text `consequence`, and `existing_controls`
   were removed as non-existent in the real form; `context` and `remarks` were added because they are.
5. **No separate risk owner** — `risks.owner_id` was removed entirely. A risk's owner is whoever
   process-owns the section it's raised against (`Section::process_owner_id`); there's no independent
   assignment. `RiskPolicy` and every view/export resolve ownership via `$risk->section->processOwner`
   instead. `process` (free text) had already been replaced by the `section_id` dropdown for the same
   reason — process is a real, governed thing, not a value the risk carries a copy of.

## Scoring model (per SD-BPL-01)

- **Probability** is a true 1–5 scale (Very Unlikely → Very Likely).
- **Consequence is not a 1-5 scale.** It's rated independently across **seven fixed impact
  categories** — People, Process, Profitability, Customer, External Provider, Regulators, Other
  Stakeholders — each scored **NE** (no effect), **1** (Low), **3** (Moderate), or **5** (High). The
  Consequence Rating used in the formula is the **highest** of whichever categories apply. Leaving
  most categories on NE is the normal case, not an edge case — that's how the real register itself is
  filled in.
- **Rating = Probability × Consequence Rating.** Reachable values are the 15 cells of a 5×3 grid, not
  a full 25-cell 5×5 grid.
- **There are only three bands: Low (1–3), Medium (4–10), High (>10).** No "Extreme" tier.
- **Target Rating** is a stated goal (target probability × target consequence, scored the same way)
  the owner sets once planned controls are in place — not a computed assessment, just a goalpost
  stored on `risks.target_*`.

All of this lives in `App\Services\RiskScoringService` — `CONSEQUENCE_CATEGORIES` is the SOP-derived
constant everything else reads from.

## Schema overview

F-BPL-004's own columns map onto `risks` as: **Effect** → `description`, **Causal Factor** → `cause`,
**Context** → `context`, **Remarks** → `remarks`, **Operational Control 1/2** → `risk_treatments`
rows (kept as an open-ended list rather than two fixed columns), **Target Risk Rating** →
`target_likelihood`/`target_consequence_rating`/`target_rating`/`target_level`. Area/Process, the
register's grouping header, maps to `section_id` — a dropdown of the company's existing Sections
(the same ones used for document control's process_owner/reviewer/approver), not free text, so a
risk's process always lines up with a real, governed process area rather than a typo-prone string.

| Table | Purpose |
|---|---|
| `risks` | The register: one row per risk/opportunity. `company_id`-scoped, soft-deletes. |
| `risk_assessments` | Insert-only history, tagged `stage` (`inherent`/`residual`). Stores `likelihood` plus one nullable column per consequence category (`people`, `process`, `profitability`, `customer`, `external_provider`, `regulators`, `other_stakeholders` — NULL = NE), plus the derived `consequence_rating`/`rating`/`level`. Re-assessing never overwrites a prior row. |
| `risk_treatments` | Action plan entries per risk: option, responsible party, target date, status, and the effectiveness verification fields — covers F-BPL-004's "Operational Control 1/2" columns without capping the count at two. |
| `risk_matrix_settings` | One row per company: `likelihood_labels` (1-5) and `severity_labels` (keyed 1/3/5 — column name kept from the original design, values corrected) plus `band_thresholds` (3-band). |
| `soar_entries` / `risk_soar` | SOAR board entries and their many-to-many link to risks. Deleting a SOAR entry detaches the pivot only — linked risks are never cascade-deleted. |

There is deliberately no `risk_categories` table.

All tables follow the existing `CompanyScope` + `CompanyContext::id()` convention (see
`app/Models/Risk.php` `booted()`), except `risk_assessments`/`risk_treatments`, which have no
`company_id` of their own and are reached only through their parent `risk_id` — consistent with how
`ProcedureSteps`/`StepDocuments` relate to `Document`.

## Workflow

Risks don't go through the System Procedure-style Draft → Review → Approval chain — the brief's
acceptance criteria only calls for create → assess → treat → verify → close. Status values:

```
Open → Under Assessment → Under Treatment → For Verification → Closed
```

Treatment-level status (independent, per treatment row): `Open → In Progress → For Verification →
Closed`. Gating (`app/Policies/RiskPolicy.php`) mirrors `DocumentPolicy`'s shape — one boolean method
per action — but ties `verify`/`close` to the risk's **Section** `reviewer_id`/`approver_id` (ISO
separation-of-duty), and `update`/`treat` to the risk's section's `process_owner_id` (there is no
`owner_id` on `risks` itself) or the `Document Controller` role.

## Config points

- **Matrix settings** (`/risk-management-matrix-settings`, Admin-only): likelihood/consequence labels
  and band thresholds (`[{level, min}]` pairs) per company. Defaults come from
  `App\Services\RiskDefaultsProvisioner` via `RiskDefaultsSeeder` (FCU only), or created the first
  time the module is opened in a company's space.

## Access (until release to clients)

- The module is for FCU's own use. The `risk-module` gate (routes and sidebar link) requires the
  user's home company to be FCU (`company_id === 1`) and the current space to be FCU's own
  (`CompanyContext::id() === 1`). A consultant who has entered a client's space doesn't see it there.
- The `risk-access` gate only asks whether a person is FCU staff. It decides who may be emailed
  about risks, including from the scheduled `risk:notify-due-dates` command, which has no session.
- New clients get no risk data: `ClientController::store()` doesn't provision any.

## Known limitations

- **Filtering is classic query-string + `paginate()`**, not the Yajra server-side DataTables used
  elsewhere in the app — simpler for this data shape (rich per-row filters: level/status/process/date
  range, plus the process tabs above the table) and avoids wiring a second ajax endpoint. Level filtering happens in PHP after the page loads
  (level lives on the *latest assessment*, not the `risks` row), so it filters within the current page
  rather than the full result set — acceptable at expected register sizes, but would need to move
  server-side if a tenant's register grows very large.
- **No file-attachment upload exists on a risk** in this implementation — the brief's mandays log
  references a "413 Client Error" fix, but nothing in the functional scope calls for evidence uploads
  on a risk record, so there's no upload path in this module to apply a size-limit fix to.
- **Due-date/escalation emails are synchronous** (`Mail::to()->send()`), matching every other
  Mailable in this codebase (queue infrastructure exists but nothing uses `ShouldQueue` yet).
- **"Open risks over time" trend** is reconstructed from `raised_at` plus the risk's most recent
  `closed` `ActivityLog` entry — there's no dedicated status-history table, so this is an
  approximation, not an exact point-in-time reconstruction of every status change.
- **Corrective Action / Internal Audit integration was dropped along with `source`.** The brief
  wanted `risks.source` to accept `audit_finding` for future integration; since `source` itself
  wasn't part of the real register and was removed, that hook no longer exists. If Internal
  Audit/Corrective Action integration is built later (per the brief, scheduled separately), it'll need
  its own linkage column added at that time.

## Performance

The register index and dashboard were built with eager loading from the start
(`Risk::with(['section.processOwner','assessments'])` + `withCount('treatments')`), since there was no
pre-existing implementation to retrofit. `tests/Feature/Risk/IndexPerformanceTest.php` asserts this
stays true: **15 risks (each with an assessment) load the register index in 7 SQL queries**, and the
test fails if that ever regresses to scaling per-row. Indexes from the brief (`(company_id, status)`,
`(risk_id, stage)`, `(responsible_id, target_date)`, unique `(company_id, reference_no)`) are all
present in the initial migrations rather than added later.

One incidental fix: the app-wide `NoCache` middleware called `$response->header(...)`, a method
`Illuminate\Http\Response`-only, not present on `Symfony\Component\HttpFoundation\BinaryFileResponse`
— which is exactly what `Maatwebsite\Excel`'s CSV download returns. Switched to
`$response->headers->set(...)` (works for every response type); confirmed via
`tests/Feature/Risk/ViewsRenderTest.php` hitting the CSV export route.

## Tests

`tests/Feature/Risk/*` — tenant isolation, scoring at band boundaries, reference-number uniqueness,
treatment status transitions + role gating, assessment history (insert-only, never overwritten),
SOAR linkage (generate + detach-on-delete), risk creation with an initial assessment + target rating,
full-page render smoke test, and the query-count regression guard above. Run with
`php artisan test tests/Feature/Risk` or `composer test` for the full suite.
