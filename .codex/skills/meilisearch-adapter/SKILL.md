---
name: meilisearch-adapter
description: Scout and Meilisearch lens for Konekto expert search, filtering, indexing, local search service, and search availability.
---

# meilisearch-adapter

Status: DRAFT

## When to Use

- Work on expert discovery, search, filters, Scout indexing, Meilisearch configuration, search tests, or local search service startup.

## Required Context

- `context/architecture.md`
- `context/testing.md`
- `context/observability.md`
- Add `context/product.md` when search behavior affects product discovery or ranking.

## Rules

- Preserve the B2C discovery goal: help users find suitable experts by category, skill, availability, and relevant profile information.
- Use Laravel Scout/Meilisearch patterns already present in models/actions/tests.
- Keep database fallback behavior in mind if search is unavailable, or document lack of fallback; the current search action explicitly requires `SCOUT_DRIVER=meilisearch`, so fallback is not guaranteed.
- Avoid leaking private/unapproved expert data into search indexes.
- Consider reindexing and local service requirements when changing searchable fields.

## Verification

- Run expert search/filter tests such as `tests/Feature/ExpertSearchIndexTest.php` and `tests/Feature/ExpertIndexFilterTest.php` when relevant.
- If search service availability is needed, ensure Meilisearch is running before relying on integration behavior.

## Review Checklist

- Indexed fields match public expert discovery requirements.
- Filters and ranking do not expose hidden/suspended/unapproved experts.
- Tests cover no-result, filter combination, and relevant indexed field changes.
- Operational notes mention reindexing when required.
