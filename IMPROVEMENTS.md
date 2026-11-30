# What I would build next — preliminary outline

This is a draft for the applicant to evaluate, prioritize, and rewrite in their own words as the final one-page proposal. None of these features is implemented, and no Instawebs business metrics are assumed.

## 1. Find gaps in the help catalogue

Record anonymized searches with no results and API requests for screens without an eligible tutorial. Give administrators a small ranked list of unanswered topics, grouped by screen, platform, and language. This turns missing content into an actionable recording backlog.

Start with aggregate counts and avoid saving customer-entered personal data. Evaluate whether the most common gaps become covered and whether repeat unsuccessful searches decline.

## 2. Connect tutorial maintenance to product releases

Associate tutorials with a product area and a “review after release” marker. When a screen changes, prompt the owner to review its guide and publish a replacement through the existing stable-link mechanism. Video availability alone cannot detect an outdated interface.

Start with a manual release checklist rather than integrating every engineering tool. Evaluate review completion and the time between a screen change and an updated guide.

## 3. Feed a WhatsApp support bot with trusted tutorials

Map a customer's question to a screen key, platform, and preferred language, then fetch the published tutorial from the existing API. The bot should send the stable application URL so future replacements keep working. If no confident match exists, offer human support rather than inventing an answer.

Begin with a small set of high-confidence intents and explicit language selection. Consider consent, messaging-provider costs, rate limits, and human handoff. Evaluate helpfulness through voluntary feedback and unresolved handoffs.

## 4. Search multilingual transcripts

Add reviewed captions or transcripts to find answers within videos and link to relevant timestamps. Provide language fallback explicitly instead of silently returning a language the user may not understand.

First assess transcript rights, availability, and translation quality. Evaluate search success with representative customer questions before adding a semantic-search service.

## 5. Make onboarding relevant to customer progress

Suggest the next tutorial based on a customer's completed setup steps, while retaining a browse-all option. Use a minimal progress model and let customers dismiss suggestions.

Start with a few deterministic steps instead of a recommendation engine. Evaluate whether users finish the relevant task, not simply whether they watch a video.

**Proposed order:** first discover content gaps, then keep guides aligned with releases, then reuse the trusted catalogue in WhatsApp. Validate these priorities with the support team before committing to integrations or new infrastructure.
