
# Dance Judging – v7 (Final)

Date: 2026-02-07

## New in v7
- **Skating Full (WDSF 2…11)**: full scrutineer module with progressive tie‑break; unit-like self-checks.
- **Progression Manager**: link categories (qualifiers → final), set quotas; one-click generation of next stage.
- **Export Music**: ZIP with renamed tracks `nrStart_Categorie_Nume.mp3`; ASCII sanitize; skip missing files.
- **Heats D&D API**: `add_member`, `remove_member`, `reorder_member` endpoints; UI hooks ready.
- **Head‑Judge Panel (X tie‑break)**: persistent banner page to resolve cut‑line ties; logs to audit & x_tiebreak tables.
- **Security/UX**: simple API rate‑limit, stricter server-side checks for group_size visibility (x/skating), clearer errors.
- **Start Numbers**: kept layouts 1x1/1x2/2x2 (from v6.1); A4 grids; robust page-break.

## Upgrade
1) Backup DB and files.
2) Copy files from this package into your webroot.
3) Run `sql/migration_v6_to_v7.sql` if you are on a version < v6 final; otherwise no schema changes.
4) In Admin, configure **Progression** and test **Skating** categories with test data.

## Acceptance checklist
- Export Results shows Skating results identical to manual reference on test sets.
- Progression copies Top N correctly (after resolving X ties by Head‑Judge if needed).
- Export Music creates a ZIP with proper filenames, playable offline.
- Heats member operations affect DB immediately, reflected on UI refresh.

