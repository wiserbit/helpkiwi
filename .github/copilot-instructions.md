# HelpKiwi — Project Engineering & Delivery Instructions

## Project Identity

- **Brand & Domain:** HelpKiwi (`https://helpkiwi.com`) — *"Smarter support. Happier customers."*
- **Target repository:** `/Users/wiserbit/Code/HelpKiwi`
- **GitHub repository:** `https://github.com/wiserbit/helpkiwi.git` (Public, default branch `main`)
- **Product plan:** `PLAN.md`
- **Main roadmap:** `.github/copilot-agent-main-todo-list.md`
- **Local dev URL:** `http://localhost:8098/` (part of the `809x` local project port series)
- **Stack:** Laravel 12 + Inertia.js (`@inertiajs/vue3`) + Vue 3 + Tailwind CSS 3 + Vite 7 + Breeze + Sanctum + Ziggy + Heroicons + `flag-icons` + standalone vanilla JS Shadow DOM `public/widget.js` (`< 15 KB` gzipped)

## HelpKiwi Domain & UI Invariants

- **Site split:** Public marketing, SEO landing pages, docs, help, and legal pages (`/`, `/chat-widget`, `/wordpress`, `/shopify`, `/html`, `/pricing`, `/docs`, `/help`, `/terms`, `/privacy`, `/contact`) are server-rendered Blade views; Owner Dashboard (`/author/*`) and Admin (`/admin/*`) are Inertia Vue 3 (`noindex, nofollow`).
- **Full-Circle Help Workflow (Core Product Loop):** Every conversation follows a complete end-to-end support lifecycle: **Instant AI Answer** (grounded + clickable citations + 👍/👎 ratings) → **Email Handoff & Intent Tracking** (`handoff_clicks_count` logs `"Email the team"` opens even if unsubmitted; submitted leads email the owner a 3-bullet AI summary via `LeadHandoffMail`) → **Owner Follow-Up & Self-Improvement** (tabbed `ConversationDetailModal` with **Transcript**, **Details & Visitor**, and private timestamped **Notes**, plus **1-Click Teach Widget** and **Mark Resolved**).
- **House UI Kit:**
  - Signature luminous **HelpKiwi Green** + obsidian/slate contrast (`theme-success`), synced `System` (default) / `Light` / `Dark` mode via `localStorage` (`theme`) between `/` and `/author/settings`.
  - Use `HelpPopover.vue` (`[?]`) on dashboard/modal/admin inputs, `ComboSelect.vue` instead of native `<select>`, and polished `<dialog>` `Modal.vue`.
  - Full `dark:` coverage on every dashboard, preview, modal, and admin view.
- **Security & Public-Repo Safety:**
  - NEVER commit `.env`, `database/database.sqlite`, API keys (`LLM_API_KEY`), credentials, or local passwords (`wiserbit/helpkiwi` is a **Public** repository).
  - Preserve strict SSRF validation (`SsrfUrlValidator`), `Origin`/`Referer` whitelist (`OriginWhitelistService`), per-IP rate limits, monthly plan quotas, XSS-safe DOM rendering in `widget.js` (zero `innerHTML`), and `rel="nofollow noopener noreferrer"` on the Free-plan badge link.
  - Always ask explicit user confirmation before Cloud Build / GCP deployments.

## Google Cloud Hosting Strategy (Beta -> Full High Scale)

- **GCP Project:** `gitserver-1146` (`us-central1`)
- **Cloud DNS Zone:** `helpkiwi-com` (`helpkiwi.com`, delegated to `ns-cloud-b1..b4.googledomains.com`)
- **Email (Google Workspace SMTP Relay):**
  - `MAIL_HOST=smtp-relay.gmail.com`, `MAIL_PORT=587`, `MAIL_SCHEME=smtp`, `MAIL_USERNAME=admin@helpkiwi.com`, `MAIL_FROM_ADDRESS=notifications@helpkiwi.com`, `SUPPORT_EMAIL=support@helpkiwi.com`
  - Secret Manager: `helpkiwi-prod-mail-password` (in `gitserver-1146`)
- **Current Stage — Beta Mode (Option 2, ~$0–$2/mo extra):**
  - **Compute:** Google **Cloud Run** (`helpkiwi-web`, `min-instances=0`, scales to zero when idle, managed HTTPS SSL on `helpkiwi.com`).
  - **Database:** Isolated `helpkiwi` database & dedicated user on our existing shared `gitserver-1146` VM's MariaDB, reached privately from Cloud Run via **Direct VPC Egress** (`--network=default --subnet=default --vpc-egress=private-ranges-only`, port `3306` restricted strictly to internal VPC traffic — never public).
  - **Deploy Script:** `deploy/deploy-cloudrun.sh` (**DRY-RUN by default**; requires explicit user confirmation + `APPLY=1`).
- **Release / Full High-Scale Upgrade Path (Zero Code Rewrite):**
  1. **Edge Caching (Stage 2):** Put Cloud CDN / Cloudflare in front of `/widget.js` (`max-age=3600`) and `GET /api/widget/{siteKey}/config` (`s-maxage=60, Vary: Origin`) so 95%+ of widget loads never hit Laravel/DB.
  2. **Managed DB & Redis (Stage 3A):** Switch `DB_HOST`/`DB_SOCKET` to Cloud SQL MySQL and `CACHE_STORE`/`QUEUE_CONNECTION` to Memorystore Redis.
  3. **Multi-Mode & ClickHouse Analytics (Stage 3B):** Split the single repo into `APP_MODE=web|api|worker` Cloud Run services and bind `App\Services\Analytics\AnalyticsEventRecorder` to **Pub/Sub -> ClickHouse** for batched high-volume telemetry.

---

# Delivery Instructions

## Scope

- Name the target repository before implementation begins. Work only in that repository unless the task explicitly requires a cross-repository change.
- Read `PLAN.md`, `.github/copilot-agent-main-todo-list.md`, and the active package in `.github/agents/` before changing product code.
- Do not use templates as active task records.

## Workflow Selection

Support exactly two modes: **Stage Packages** (default) and **Shared Mission Package** (explicit user selection). Record `Workflow mode: <selected mode>` in the roadmap and active package's instructions before implementation. Also record the progression policy: user approval between units (default) or automatic progression after independent acceptance when explicitly authorized. Do not silently change modes or progression policy.

## Worker Selection

Worker backend is independent of workflow mode: **Neo32 CLI** (default) or **Copilot Chat Subagents** (explicit user selection). Both backends support both package modes. Record `Worker backend`, `Planning model`, `Implementation model`, `Review model`, and `Repair model` in the roadmap and active instructions. Planning/implementation use the selected backend's configured default unless an exact model is requested; repairs inherit the recorded implementation model unless explicitly changed. Review defaults to coordinator-only; an explicit review model requires a separate fresh read-only review worker.

Do not silently switch backend, models, workflow, or progression. Explicit model names must be passed to the supported invocation mechanism, not merely mentioned in a prompt. If a requested model cannot be selected, is unavailable, or its selection cannot be enforced, record BLOCKED and ask the user; never substitute another model or backend. Distinguish requested from independently confirmed model identity; record `unavailable` when runtime metadata cannot confirm it, never infer identity from the worker's prose. Unspecified defaults must be recorded as defaults, not guessed exact model names.

## Package Records

Before non-documentation product changes, activate exactly four records:

- `.github/agents/<project>-<task>.instructions.md`
- `.github/agents/<project>-<task>.stages.md`
- `.github/agents/<project>-<task>.notes.md`
- `.github/agents/<project>-<task>.prompt.md`

In Stage Packages mode, create one package per Stage and include the Stage number in `<task>` where appropriate. In Shared Mission Package mode, use the user's existing named mission package for every step; do not create per-step Markdown files or invoke a planning worker. Do not use version suffixes by default.

The instructions define scope, worker selection, and invariants. Stages is the live checklist. Notes records facts, commands, results, review findings, and residual risks. Prompt is the complete standalone handoff for the selected backend. Update notes and stages in the same change set as any product code. Shared records must preserve prior step history and identify evidence by stable step ID. Templates are document copy sources, not executable Copilot agent definitions; no `.agent.md` files are required for this workflow.

## Coordinator And Workers

The coordinator owns target selection, roadmap discussion, package approval, integration, diagnosis, validation, repair, and roadmap status. Workers implement or review one bounded unit, never accept it or orchestrate future units. Invoke only the recorded backend and wait for its terminal return. A fresh worker means a new invocation with standalone context, not continuation of an earlier worker conversation. Do not allow nested delegation or concurrent implementation/review of the same shared worktree.

### Stage Packages

Use separate fresh planning and implementation workers per Stage in this mode:

1. After discussing the next Stage with the user, invoke a documentation-only planning worker through the selected backend and planning model. It creates or revises exactly the four-file Stage package and may update only that Stage's roadmap status; it does not edit product code.
2. Review all four files, confirm the target and allowlist, and approve or repair the package.
3. Invoke a separate fresh implementation worker through the selected backend and implementation model, using the approved `.prompt.md`. It changes only the approved package scope and records its evidence.
4. When an explicit review model is selected, invoke a separate fresh read-only review worker after implementation returns. Give it the actual changed files/diff, acceptance criteria, tests and implementation evidence; its findings are not acceptance. Independently inspect behavior, run focused then broader checks, repair the same Stage when needed, and record coordinator acceptance. Re-review repairs when needed to close concrete findings.
5. Only after acceptance, discuss and begin the next main Stage.

### Shared Mission Package

1. Review the four user-supplied mission files, the roadmap, and `PLAN.md`. Resolve missing or contradictory scope, dependencies, or acceptance checks with the user before product edits. Do not generate replacement packages or a planning-worker run.
2. Select exactly one ready step from the shared stages file, respecting dependencies and the progression policy. Record `Active step: <step ID>` in both that file and the shared prompt. The existing prompt's active-step section must name the exact target, allowed paths, exclusions, invariants, local anchor/hypothesis, focused/broader commands, and stop conditions for that step. It may reference shared rules, but must be self-contained enough to prevent work on other steps.
3. Invoke one fresh implementation worker through the selected backend/model with the shared prompt's current active-step section. The shared mission is context, not permission to execute later steps. No planning worker, even in Copilot mode.
4. If an explicit review model is selected, use a separate fresh read-only review worker for that step after implementation returns. Independently inspect and validate the result. Repair the same step directly or with a fresh bounded repair worker using the recorded repair model, then rerun focused validation. Update only the existing shared notes/stages with step-labeled evidence and findings; do not overwrite earlier results.
5. Only the coordinator may mark the step `COMPLETE` and advance the roadmap after acceptance. A worker records evidence and reports `READY FOR REVIEW`, `BLOCKED`, or `FAILED`, never final acceptance. Advance according to the recorded progression policy; create no per-step Markdown artifacts.

### Neo32 CLI Invocation

Use this section only when `Worker backend: Neo32 CLI`. Invoke direct synchronous `neo32 run` one-shots, not chat subagents. Every invocation must set the exact target with `--cwd`, grant only required `--tools` and `--file-access`, set finite time/idle/turn limits, use `--save-run`, and wait until the process exits. Pass each role's exact provider/model via `--provider <provider-name> --model <model-name>`; omit those flags only when that role explicitly records configured defaults. The compact display is activity, not completion; partial output, tool timeout or worker claims are not acceptance. If Neo32 targets the wrong directory, stop, leave unrelated work untouched, and resubmit a fresh run with the exact target.

Typical implementation invocation:

```sh
neo32 run \
	--prompt-file .github/agents/<project>-<task>.prompt.md \
	--cwd /absolute/path/to/target \
	--provider <provider-name> --model <implementation-model-name> \
	--tools files,shell \
	--file-access write \
	--timeout 300 --idle-timeout 120 --max-turns 12 \
	--save-run
```

Adjust capabilities to the approved package. A planning worker normally receives files-only write authority; omit shell unless its planning package explicitly requires an offline check.

Planning uses a coordinator-supplied bounded prompt, not a Stage prompt file that does not exist yet. Include exact target, Stage ID/goal, the four exact package paths, only this Stage's roadmap activation, workflow/backend/role models/progression, template structure, product exclusions, local anchor/hypothesis, documentation checks, stop conditions and final report. It creates the four records and no product code. For example:

```sh
neo32 run --prompt "<complete bounded documentation-only planning handoff>" \
	--cwd /absolute/path/to/target \
	--provider <provider-name> --model <planning-model-name> \
	--tools files --file-access write \
	--timeout 300 --idle-timeout 120 --max-turns 12 --save-run
```

Review uses a separately supplied read-only prompt after implementation, not a new per-step Markdown package:

```sh
neo32 run --prompt "<complete read-only review handoff with actual diff/file evidence and criteria>" \
	--cwd /absolute/path/to/target \
	--provider <provider-name> --model <review-model-name> \
	--tools files --file-access read \
	--timeout 300 --idle-timeout 120 --max-turns 12 --save-run
```

Repair refreshes the existing handoff's active-unit scope with the observed failure and cheapest check, sets role/model to repair, and reuses the implementation command with `--model <repair-model-name>` and only that unit's approved permissions. It does not create another package or repeat accepted units. All examples require replacement of placeholders; inherited/default models follow the recorded selection, never an invented flag or guessed name.

### Copilot Chat Subagent Invocation

Use this section only when `Worker backend: Copilot Chat Subagents`. Do not run Neo32, preflight its credentials/providers, or introduce an external CLI dependency. Invoke the available Copilot subagent tool with the requested exact model using its model-selection parameter or supported explicit custom-agent model configuration. Keep planning, implementation, review and repair as separate fresh calls. If the environment does not support the requested model selection, stop rather than silently inheriting another model.

Pass the complete bounded handoff content; a file path alone is not enough. Include the exact absolute target, role, workflow/backend/models, Stage/step ID, allowed paths and task-record paths, exclusions, invariants, nearest local anchor, falsifiable hypothesis, focused/broader commands, stop conditions, and final-report schema. Supply only relevant context; avoid dumping the whole mission or repeated broad repo reads. A review worker receives a read-only contract and reports severity, file/line evidence, missing tests and unresolved risks; it never edits source, records, or roadmap. These scope instructions are not an OS sandbox; use available tool restrictions deliberately and never claim enforcement that the host does not provide.

Wait for the subagent to return, then inspect actual workspace changes and run independent checks. Workers share the workspace; context isolation does not isolate the filesystem. If a call fails or is interrupted, inspect its partial changes and record evidence before retrying the same unit with a fresh worker; do not automatically launch a duplicate. Record the invocation/reference if exposed, requested and confirmed model (or `unavailable`), role, terminal report, changed paths and checks. No Neo32 run ID is required in this backend.

### Validation And Resume

After a substantive edit, run the cheapest focused check immediately. Then run the active Stage's or step's broader acceptance checks. Independently inspect behavior, not merely test counts. A failed check blocks advancement until the same unit is repaired; classifying it as blocked does not authorize advancement.

For long missions, maintain a compact resume checkpoint in the existing notes and matching status in stages/roadmap after each worker return, validation, repair, acceptance, blocker or interruption. Record target, package, workflow/backend/models, active unit/status, last accepted unit, outstanding review findings, latest exact checks, partial/unrelated changes, and next bounded action. Update it before context handoff; preserve older evidence. On resume, reread these records and verify the current worktree before invoking anything. Do not repeat accepted work, trust chat memory alone, switch models/backends silently, or advance a READY FOR REVIEW/BLOCKED/FAILED unit. Automatic progression applies only when explicitly recorded and never bypasses acceptance or external-action approvals.

## Tools And Failures

Install missing ordinary build, test, lint, or formatting tools automatically through the package manager already declared by the target project. Prefer `uv`, `npm`, `pnpm`, `bun`, `composer`, or the project's documented toolchain. Record what was installed and rerun the check.

Do not install a model provider, create credentials, expose secrets, or spend money without explicit user approval. Choosing a worker backend/model authorizes only that bounded workflow's worker calls under the user's plan/limits, not unrelated paid services or live tests. Copilot calls use the user's Copilot entitlement and may consume quota; they are not guaranteed free or cheaper. Keep ordinary tests independent of workers/models and offline. Any networked or live-model verification must be separately opt-in, bounded, and retain durable evidence.

When something is genuinely wrong, form one falsifiable local hypothesis from the nearest controlling code and a cheap discriminating check. Repair the root cause in the active Stage or step, add a focused regression test when code behavior changes, and validate again. Do not skip the repair merely because a worker reported success.

## Completion

Only mark a Stage or mission step complete after the coordinator independently verifies the declared acceptance criteria and records exact commands/results in the active notes and stages files. Workers must report ready for review rather than claim coordinator acceptance. Do not advance the roadmap after a blocked or failed unit. In shared mode, mark the whole mission complete only after every required step and mission-wide acceptance check is accepted.