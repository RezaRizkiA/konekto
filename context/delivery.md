# Delivery Context

Status: DRAFT

## Git Workflow

- No project-specific branch or commit convention was discovered.
- Preserve user changes and avoid rewriting unrelated files.
- For PR readiness, include changed files, verification commands, risks, and rollback notes for risky work.

## CI

- No `.github/workflows` files were discovered.
- Candidate checks for future CI: `composer test`, `npm run build`, optional Pint formatting, dependency install cache, and artifact/log upload on failure.

## Environments

- Local requirements from README: PHP 8.2+, Composer 2, Node.js 18+, MySQL.
- Runtime services used by scripts: Laravel server, queue worker, scheduler, Reverb, Vite, Meilisearch.
- `.env.example` should be the public environment template; real `.env` is secret.

## Deployment

- No deployment target was discovered.
- Production planning must include web server/PHP runtime, database, queue worker, scheduler, Reverb/broadcasting, Meilisearch, storage, SSL/domain, and Midtrans webhook endpoint.
- Production deployment topology requires operational review before shipping.
- Migrations should be planned with rollback/forward-fix notes before production deploys.

## Rollback

- No formal rollback process was discovered.
- Production rollback strategy requires operational review.
- For production changes, define app rollback, database rollback/forward-fix, worker restart, cache/config clear, and smoke checks.
- Payment/refund migrations need extra caution and human approval.
