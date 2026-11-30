# Implementation decisions

- **Blade and Bootstrap:** one server-rendered application is enough for this catalogue. It keeps forms, validation, and authentication easy to inspect without an npm build or a second frontend.
- **Sessions:** administrators use Laravel's session guard, hashed passwords, CSRF protection, regenerated sessions, and basic login rate limiting. All provisioned users are administrators. Public content needs no tokens.
- **Simple MVC:** controllers coordinate requests, Eloquent owns records/relationships, and Blade renders pages. YouTubeService handles URL parsing and external API calls because both metadata lookup and health checks need it. No repositories, DTOs, or unnecessary interfaces.
- **Video IDs and stored metadata:** normalized IDs support safe URL reconstruction. Stored titles and thumbnails make browsing independent of YouTube API latency and quota. Browser-supplied metadata is ignored on save; new or changed IDs are verified server-side.
- **Feature versus screen:** feature is a human-facing category; screen_key is a stable application integration key. Languages are normalized to lowercase codes.
- **Publication versus health:** publication expresses an administrator's intent; health expresses the last successful external check. A request failure proves nothing about a video's availability, so it never changes health or last_checked_at.
- **Replacements and history:** the existing unique nullable self-reference permits one direct successor. Model methods centralize listing eligibility, published-chain traversal, and validation. Links require the same feature, screen, platform, and language. Admin writes lock this small catalogue in a transaction before validating to avoid concurrent cycles. This broad lock favors clarity over throughput at this scale.
- **Draft boundaries and failures:** traversal follows consecutive published successors and stops before a draft; unpublishing an intermediate record can reactivate the earlier guide. A later published successor may appear independently. Draft direct URLs return 404. An unavailable published destination stays authoritative but displays an unavailable state. Visited IDs prevent infinite loops in corrupt historical data.
- **HTTP 302:** redirects remain reversible when publication or relationships change. Permanent browser caching of an older destination would undermine the admin workflow. Historical records remain because their application URLs may already be distributed; there is no delete route.
- **Initial migration of links:** Laravel cannot redirect youtube.com URLs. Existing emails/buttons must first use /tutorials/{id}. This is an adoption requirement, not a technical redirect we can implement.
- **Health checking:** a daily Artisan command checks every record in batches of up to 50, including drafts/history, with bounded HTTP timeouts. A failed batch preserves old results and does not prevent later batches. Embedding/privacy flags cannot guarantee playback across all regions, accounts, or devices.
- **Setup and tests:** composer setup preserves .env and existing keys/passwords. No sample administrator password is committed. PHPUnit forces SQLite in-memory and blocks stray HTTP calls; the optional MySQL verifier uses its own disposable database for real constraints and repeatable setup checks.

## Deliberate exclusions and next steps

No registration, password reset, roles, hard deletion, SPA, JWT, external queue, analytics dashboard, or transcript pipeline. These do not help demonstrate the assignment's core workflow. No automatic metadata refresh for unchanged videos, no demo data in the development database, and no automatic publishing.

The prioritized extension outline in [IMPROVEMENTS.md](IMPROVEMENTS.md) starts with unanswered help requests, then release-linked maintenance and WhatsApp integration. Those ideas remain proposals for the applicant to evaluate and refine.

## AI assistance disclosure

- **Codex** generated and implemented the application, tests, and initial documentation, and assisted with execution and verification.
- **ChatGPT** assisted with requirements analysis, architectural planning, learning, and mentoring.
- **GitHub Copilot** assisted with code inspection and debugging.

The applicant should study, explain, and modify the implementation independently before submission. This work is not presented as entirely handwritten by the applicant.
