# E-commerce transformation — documentation index

This folder is the permanent memory of the project. A new developer or a Claude
session on any account must be able to continue the work using only these files
and the source code.

## Reading order for a new session

1. [NEXT_STEPS.md](NEXT_STEPS.md) — the exact next task.
2. [IMPLEMENTATION_STATUS.md](IMPLEMENTATION_STATUS.md) — phase checklist, done and pending.
3. [DECISIONS.md](DECISIONS.md) — approved and pending decisions.
4. [KNOWN_ISSUES.md](KNOWN_ISSUES.md) — bugs, limitations and environment traps.
5. Topic references as needed:
   - [PROJECT_OVERVIEW.md](PROJECT_OVERVIEW.md) — goals, interfaces, technology stack.
   - [ARCHITECTURE.md](ARCHITECTURE.md) — current and target architecture, conventions.
   - [DATABASE_SCHEMA.md](DATABASE_SCHEMA.md) — existing tables (including the catalog) and the proposed schema.
   - [API_DOCUMENTATION.md](API_DOCUMENTATION.md) — existing and planned `/api/v1` endpoints.
6. [CHANGELOG.md](CHANGELOG.md) — development history by session.

Project-wide rules and the session start and end checklists are in
[`/CLAUDE.md`](../../CLAUDE.md).

## Keeping documentation honest

- The source code is the truth. If a document disagrees with the code, fix the document
  in the same commit as you notice it.
- Mark planned work as **Planned**, never as done.
- Every development session ends by updating `IMPLEMENTATION_STATUS.md`,
  `NEXT_STEPS.md` and `CHANGELOG.md`, and committing them with the code.

## Status at a glance

| Phase | Name | Status |
| --- | --- | --- |
| 0 | Housekeeping and continuity system | Done (2026-12-07), decisions D1–D6 approved |
| 1 | Foundation | Done and merged to `master` (2026-12-07, PR #1) |
| 2 | Catalog | Done on `feature/ecommerce-phase-2` (2026-12-07), awaiting review and merge |
| 3 | Inventory | Done on `feature/ecommerce-phase-3` (2026-12-07), built on the Phase 2 branch; awaiting review and merge after Phase 2 |
| 4–8 | Commerce engine through production readiness | Not started |
