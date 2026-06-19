---

name: context-review
description: Review generated project context and adapter drafts before they are approved as source of truth. Use after project-discovery, context-generator, and adapter-generator on existing projects.
---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------

# Context Review Skill

## Purpose

Review generated context and adapter files before they are approved as source of truth for future agent work.

This skill does not create new product scope, architecture, or implementation plans. Its job is to audit whether the generated context is accurate, precise, consistent, and safe for future agents to rely on.

Use this skill after:

1. `project-discovery`
2. `context-generator`
3. `adapter-generator`

Use it before:

1. `spec`
2. `plan`
3. `implement`
4. any status change from `Status: DRAFT` to `Status: APPROVED`

## Core Principle

A generated context file is not automatically true just because it was produced from repository discovery.

Repository evidence can confirm what exists in code, but it cannot always confirm product intent, roadmap status, deprecated features, operating policy, or production decisions.

Review must distinguish:

* What is confirmed by repository evidence.
* What is confirmed by explicit human/project notes.
* What is present in code but has unclear product status.
* What is unsupported or misleading.
* What is operationally undefined and must remain TBD.
* What contradicts another context or adapter file.

## Default Mode

Default mode is review-only.

Do not edit files unless the user explicitly asks to apply changes.

Do not change any file status from `DRAFT` to `APPROVED` unless the user explicitly asks and all approval rules are satisfied.

Default output should be a review report with findings and suggested edits.

## Optional Apply Mode

Only enter apply mode if the user explicitly says something like:

* “apply the fixes”
* “update the context files”
* “mark approved where safe”
* “change status to approved”

In apply mode:

* Apply only the reviewed and justified changes.
* Do not rewrite the whole file unnecessarily.
* Do not introduce new architecture, scope, or product assumptions.
* Do not change `Status: DRAFT` to `Status: APPROVED` if unresolved critical or medium findings remain.
* Do not approve files with unresolved human decisions unless those unresolved items are explicitly marked as `TBD`, `Requires Human Decision`, or `Requires Operational Review`.

## Files to Review

Review context files such as:

* `context/README.md`
* `context/product.md`
* `context/architecture.md`
* `context/backend-rules.md`
* `context/frontend-rules.md`
* `context/domain-rules.md`
* `context/testing.md`
* `context/workflow.md`
* `context/security.md`
* `context/delivery.md`
* `context/observability.md`
* `context/operations.md`
* `context/ui-visual-rules.md`

Review adapter files such as:

* `context/adapter-routing.md`
* adapter files under `context/`
* adapter files under `.agent/`
* adapter files under `.codex/`
* any generated file whose purpose is to map the workflow to this repository

If both context and adapter files exist, review them as one package:

1. Validate context against repository evidence and human-known product intent.
2. Validate adapter against the approved or draft context.
3. Detect contradictions between context and adapter.

## What to Verify

### 1. Product Context

Check whether product claims match the actual project and known human intent.

Review for:

* primary product direction
* target users and roles
* active scope
* legacy or adjacent scope
* MVP scope
* out-of-scope items
* success criteria
* human decisions still needed

Important rule:

Code can show that a feature exists, but code alone cannot prove whether it is active, deprecated, hidden, experimental, or future scope.

If code contains company/team/employee models but the current product direction is B2C, do not automatically approve them as active product scope. Mark them for human review.

Use wording such as:

* `appears to be`
* `currently treated as`
* `exists in code but requires product review`
* `not approved as active scope yet`

Avoid wording that makes uncertain product direction sound final.

### 2. Architecture Context

Check whether stack, architecture pattern, folder map, execution model, and data model are accurate.

Verify stack claims using relevant files such as:

* `composer.json`
* `package.json`
* `vite.config.*`
* `tailwind.config.*`
* `bootstrap/app.php`
* `config/*.php`
* `.env.example`
* `routes/*.php`
* `resources/js/app.*`
* `resources/js/ssr.*`
* `resources/js/realtime.*`
* `app/Providers`
* `app/Events`
* `routes/channels.php`

Review wording precision.

Examples:

Use:

* `Breeze-scaffolded Laravel session authentication`

Instead of:

* `Laravel Breeze auth`

Reason: Breeze is usually a starter/scaffold. The runtime architecture is Laravel session authentication using scaffolded controllers, routes, and views/pages.

Use:

* `feature tests exist around booking, payments, search, and realtime`

Instead of:

* `main regression coverage`

unless test coverage quality has actually been assessed.

Separate local execution from production topology.

Use:

* `Local development scripts start queue, scheduler, Reverb, or Meilisearch where configured.`

Do not imply:

* production worker topology is finalized

unless production queue driver, worker manager, queue names, retry/backoff, failed-job handling, scheduler host, and search indexing behavior are documented.

### 3. Backend Rules

Check whether backend rules reflect actual project patterns.

Verify:

* controller structure
* action/service usage
* request validation
* resource shaping
* model relationships
* enum contracts
* policy and permission usage
* payment callback handling
* notification/event usage
* queue usage
* testing conventions

Do not approve rules that force a pattern not actually used in the repository.

Examples of risky unsupported rules:

* “All business logic must use repositories.”
* “All controllers must only call services.”
* “All APIs must be stateless.”
* “Use CQRS for all writes.”

Only approve such rules if the repository actually follows them and the human wants them enforced.

### 4. Frontend Rules

Check whether frontend rules reflect the actual frontend stack and folder conventions.

Verify:

* Vue version
* Inertia usage
* TypeScript usage
* page folder structure
* component folder structure
* layout pattern
* form handling pattern
* schema/validation approach
* design system conventions
* SSR assumptions
* realtime client setup

Do not approve a rule that introduces a new library or design system not already used, unless explicitly marked as future/TBD.

### 5. Domain Rules

This is high risk. Review carefully.

Check:

* booking lifecycle
* payment lifecycle
* expert approval lifecycle
* refund/reschedule rules
* support case ownership
* role responsibilities
* status enum names
* allowed transitions
* side effects of transitions
* manual vs automated decisions
* gateway-owned vs admin-owned state changes

Domain rules must match actual enum names, database fields, and product decisions.

If status names differ between code and context, mark as critical.

If payment gateway states are mixed with booking states without clear mapping, mark as critical or medium depending on impact.

### 6. Testing Context

Check whether testing claims are factual.

Verify:

* test framework
* existing feature/unit/browser tests
* test database assumptions
* factories and seeders
* payment/realtime/search testing strategy
* commands used for tests
* gaps or untested critical flows

Do not approve statements implying strong coverage unless coverage was actually reviewed.

Prefer:

* `tests exist for`
* `currently covered areas include`
* `coverage gaps include`

Avoid:

* `fully covered`
* `comprehensive`
* `production-ready coverage`

unless proven.

### 7. Security Context

Check whether security claims are safe.

Review:

* authentication
* email verification
* authorization
* role/permission model
* policies
* payment webhook validation
* file upload validation
* sensitive config handling
* rate limiting
* CSRF/session behavior
* admin access boundaries
* user/expert data isolation

Security files should not claim production readiness unless security controls are implemented and reviewed.

Use `Requires Security Review` for payment, auth, role, refund, payout, webhook, and deployment-sensitive changes when needed.

### 8. Operations, Delivery, Observability

Check whether operational claims are defined or just assumed.

Review:

* queue driver
* worker topology
* scheduler topology
* failed-job handling
* logs
* monitoring
* alerting
* deployment target
* build commands
* environment variables
* SSR deployment
* Reverb deployment
* Meilisearch deployment
* backup/restore
* rollback
* production payment configuration

If the repository only shows local scripts, mark production behavior as `TBD` or `Requires Operational Review`.

Do not block approval of development context just because production operations are incomplete, as long as the file clearly marks production items as unresolved.

### 9. Adapter Review

Adapter files must not invent project structure.

Check whether adapter files correctly map the workflow to the repository.

Verify:

* route locations
* controller locations
* model locations
* migration locations
* frontend page locations
* component locations
* test locations
* command usage
* branch workflow
* context usage
* review gates
* implementation constraints

Adapter must follow context. If adapter contradicts context, mark at least medium severity.

Example:

Context says:

* `resources/js/Pages`

Adapter says:

* `src/pages`

Decision:

* adapter is wrong

## Evidence Rules

For technical claims, prefer repository evidence.

Good evidence examples:

* dependency in `composer.json`
* dependency in `package.json`
* route in `routes/*.php`
* model in `app/Models`
* enum in `app/Enums`
* controller in `app/Http/Controllers`
* action in `app/Actions`
* service in `app/Services`
* event implementing broadcast contract
* frontend setup file
* test file
* config file
* `.env.example`
* migration
* factory or seeder

For product claims, repository evidence is not always enough. Use human/project notes when available.

If human has already confirmed a fact in the conversation or review notes, treat it as human-confirmed and do not keep asking for repository verification.

## Evidence Labels

Use these labels in review findings:

### VERIFIED

The claim is supported by repository evidence or explicit human confirmation.

### NEEDS WORDING FIX

The claim is basically true but worded in a misleading or imprecise way.

Example:

* `Laravel Breeze auth`

Better:

* `Breeze-scaffolded Laravel session authentication`

### NEEDS HUMAN DECISION

The claim depends on product intent, roadmap, business policy, or operational ownership that code cannot decide.

Example:

* whether B2B company/team/employee features are active, deprecated, hidden, or future scope

### REQUIRES OPERATIONAL REVIEW

The claim depends on production deployment or runtime operations.

Example:

* queue worker topology
* scheduler host
* Reverb production process
* Meilisearch production setup
* Horizon/Supervisor/systemd/container worker decision

### UNSUPPORTED

The claim has no evidence and no human confirmation.

### CONTRADICTION

The claim conflicts with repository evidence or another context/adapter file.

## Severity Levels

### Critical

Use critical when a finding can cause future agents to damage core project behavior, implement against the wrong architecture, or misunderstand core domain rules.

Examples:

* wrong stack
* wrong framework
* wrong folder structure for implementation
* wrong booking/payment lifecycle
* wrong role ownership
* wrong auth/permission model
* contradiction between context and actual code
* adapter points to non-existent implementation locations
* context treats legacy/experimental domain as active scope without human approval

### Medium

Use medium when a finding can mislead future work but is not immediately destructive.

Examples:

* local development behavior described as production behavior
* dependency installed but active usage not verified
* broad test coverage claim without evidence
* unclear operational topology
* imprecise service/action pattern description
* missing important constraint around payment, auth, role, refund, payout, or deployment

### Low

Use low when the file is mostly correct but wording, clarity, or organization should improve.

Examples:

* starter kit wording should be more precise
* “coverage” should become “tests exist around”
* overly broad phrase should be narrowed
* missing “TBD” marker for a non-blocking unknown

## Review Decisions

Use these review decisions.

### APPROVED

The file is safe to become source of truth.

Allowed only when:

* no critical findings remain
* no medium findings remain
* low findings are either fixed or harmless
* unresolved items are explicitly marked as `TBD`, `Requires Human Decision`, `Requires Security Review`, or `Requires Operational Review`
* future agents can safely rely on the file

### APPROVED WITH CHANGES

The file is mostly correct but needs edits before the file status can become `APPROVED`.

Use when:

* findings are fixable without regenerating the file
* no fundamental misunderstanding exists
* suggested edits are clear
* human can apply changes manually or ask apply mode to apply them

### REJECTED

The file should not be approved.

Use when:

* core architecture is wrong
* product direction is wrong
* domain lifecycle is wrong
* adapter maps to wrong folders or nonexistent workflow
* file contains many unsupported claims
* contradictions are too large for simple edits
* regeneration from discovery is safer than patching

## File Status vs Review Decision

Do not confuse file status with review decision.

File status appears inside the context file:

* `Status: DRAFT`
* `Status: APPROVED`

Review decision appears in the review report:

* `Decision: APPROVED`
* `Decision: APPROVED WITH CHANGES`
* `Decision: REJECTED`

A file with:

* `Status: DRAFT`
* `Decision: APPROVED WITH CHANGES`

should remain `Status: DRAFT` until required edits are applied.

After required edits are applied and no blocking findings remain, the file may become:

* `Status: APPROVED`

Do not use `Status: APPROVED WITH CHANGES` inside context files.

## Review Process

### Step 1: Inventory

List the context and adapter files found.

Classify them as:

* context
* adapter
* workflow
* operations
* unknown

### Step 2: Read Context Index

Read `context/README.md` first if present.

Identify:

* expected files
* status policy
* approval rules
* known gaps
* project-specific instructions

### Step 3: Review Foundational Files First

Review in this order:

1. `product.md`
2. `architecture.md`
3. `domain-rules.md`
4. `backend-rules.md`
5. `frontend-rules.md`
6. adapter files

Then review secondary files:

1. `testing.md`
2. `workflow.md`
3. `security.md`
4. `delivery.md`
5. `operations.md`
6. `observability.md`
7. `ui-visual-rules.md`

### Step 4: Build Evidence Map

For each important claim, identify evidence.

Do not require evidence for every minor sentence, but require evidence or human confirmation for claims that can affect implementation.

Important claims include:

* stack
* auth
* authorization
* payment
* search
* realtime
* queue
* domain statuses
* route locations
* model names
* frontend locations
* production operations
* active vs deprecated scope

### Step 5: Review Each File

For each file, produce:

* decision
* critical findings
* medium findings
* low findings
* verified strengths
* suggested edits
* human decisions needed
* approval readiness

### Step 6: Cross-File Consistency Check

Check consistency across:

* product vs domain rules
* architecture vs backend rules
* architecture vs adapter
* frontend rules vs UI visual rules
* testing vs architecture
* operations vs delivery
* security vs payment/domain rules
* workflow vs adapter

Mark contradictions clearly.

### Step 7: Package Decision

At the end, give package-level status:

* `PACKAGE APPROVED`
* `PACKAGE APPROVED WITH CHANGES`
* `PACKAGE REJECTED`

Package can only be approved if all required files are approved or non-blocking draft files are explicitly excluded from source-of-truth usage.

## Output Format

Use this output format.

```text
# Context Review Report

Package Decision:
- APPROVED / APPROVED WITH CHANGES / REJECTED

Scope Reviewed:
- Files reviewed:
- Files not reviewed:
- Assumptions:

High-Level Summary:
- ...

## File Reviews

### 1. context/product.md

Decision:
- APPROVED / APPROVED WITH CHANGES / REJECTED

Critical Findings:
- None / ...

Medium Findings:
- ...

Low Findings:
- ...

Verified Strengths:
- ...

Suggested Edits:
- ...

Human Decisions Needed:
- ...

Approval Readiness:
- Can become APPROVED now / Can become APPROVED after listed edits / Must remain DRAFT

### 2. context/architecture.md

Decision:
- ...

## Cross-File Consistency

Contradictions:
- None / ...

Risky Assumptions:
- ...

Adapter Alignment:
- ...

## Approval Checklist

Ready to mark APPROVED:
- ...

Must remain DRAFT:
- ...

Needs human decision:
- ...

Needs operational/security review:
- ...

## Recommended Next Action

- Apply minor edits manually.
- Rerun context-review on changed files.
- Regenerate rejected files.
- Continue to spec only after foundational context is approved.
```

## Suggested Edit Format

When suggesting edits, prefer direct replacement blocks.

Use:

```text
Replace:
"..."

With:
"..."
```

For larger sections, provide a concise replacement section.

Do not rewrite entire files unless necessary.

## Approval Rules by File Type

### product.md

Can be approved when:

* primary product direction is clear
* roles are clear
* active scope vs unclear scope is separated
* legacy/future/B2B areas are not treated as active without human decision
* MVP scope is not over-expanded
* unresolved product decisions are listed

### architecture.md

Can be approved when:

* stack is accurate
* architecture pattern is accurate enough
* folder map matches repository
* execution model separates local and production behavior
* production unknowns are marked
* data model direction is accurate
* constraints are safe

### domain-rules.md

Can be approved when:

* statuses match actual code and product decisions
* lifecycle transitions are safe
* payment, booking, refund, reschedule, support ownership is clear
* user/expert/admin responsibilities are clear
* gateway-owned states and admin-owned decisions are separated
* unresolved policies are marked as human decisions

### backend-rules.md

Can be approved when:

* backend conventions match the repository
* route/controller/action/service/request/resource usage is accurate
* enum/model contracts are protected
* payment/auth/role/security-sensitive areas are guarded
* no unsupported architecture pattern is enforced

### frontend-rules.md

Can be approved when:

* frontend stack and folder structure are accurate
* component/page/layout conventions match repository
* form/data fetching/error handling patterns are accurate
* visual rules do not conflict with UI rules
* no unsupported frontend library is required

### adapter files

Can be approved when:

* adapter points to real project locations
* adapter follows approved or draft context
* adapter does not invent commands
* adapter does not bypass review gates
* adapter does not tell future agents to edit ignored/generated/dependency directories
* adapter gives safe workflow instructions for existing project work

## Non-Goals

Do not:

* implement features
* write new specs
* rewrite architecture without evidence
* create a new roadmap
* approve product decisions that require human ownership
* assume production topology from local scripts
* treat installed dependencies as active product behavior without usage evidence
* treat code existence as product approval
* change file status automatically in default mode

## Safe Language Guidelines

Prefer precise language.

Use:

* `appears to`
* `is configured for`
* `is used by`
* `exists in code`
* `requires product review`
* `requires operational review`
* `requires security review`
* `TBD`

Avoid:

* `fully`
* `always`
* `all`
* `production-ready`
* `complete`
* `comprehensive`
* `guaranteed`
* `must` unless it is a real rule

## Final Rule

The goal is not to make context perfect.

The goal is to make context safe enough that future agents will not misunderstand the project, invent architecture, damage core flows, or implement against the wrong product direction.
