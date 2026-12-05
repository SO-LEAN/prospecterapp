# 0251. My account is the entry point that links every section I may reach

- Date: 2026-12-05
- Type: architecture
- Status: Accepted
- Supersedes: for the read and navigation links, the rule of [0250](0250-my-account-offers-the-creations-my-roles-allow.md) that my account carries none for now; for the paths, the consequence of [0240](0240-a-link-whose-path-the-client-fills-is-a-hal-templated-link.md) that the SPA still calls the endpoint through its typed client
- Implemented by: `App\Me\MySections`, `MySectionLinksResource` and the `dashboard`, `organizations`, `contacts`, `calendar`, `campaigns` and `toDos` links of `AccountLinksResource`; `Shared\Links::templated()` with a query; in the SPA, the sidebar's entries (`app/layout/navigation.tsx`), the palette's pages and a phone's tabs (`app/layout/tab-bar.tsx`)

## Context

Since ADR 0250, my account, `GET /api/me`, offers the creations my roles allow. No link offers the reads. The SPA writes its own paths (`/api/organizations` appears in more than 300 places of `apps/front/src`), and its sidebar shows every section whatever my roles, the campaigns aside. An AI through the MCP has to know the paths too. A browsable API, like GitHub's API root, Spring Data REST or HAL, gives links and URI templates (RFC 6570) from one entry point.

ADR 0240 made a link whose path the client fills a HAL templated link. It covered a value in the path only, and named a query part as the signal to reopen it. The calendar reads a period that the client brings in its query (`from`, `to`, `timeZone`).

## Decision

The maintainer set the direction on #523:

- My account is the API's only entry point. It links each section I may reach: `dashboard`, `organizations`, `contacts`, `calendar`, `campaigns` and `toDos`. Each link shows only while I hold every role its controller requires (ADR 0081). This extends ADR 0224's rule, a resource links what it offers, to the reads.
- A link whose path or query holds values the client brings is a HAL templated link (ADR 0240), and its template may hold a form-style query expansion of RFC 6570: `/api/me/calendar{?from,to,timeZone}`. A link whose values the API knows stays a plain link.
- A template is given once, never repeated on each item. The templates of the items' reads, such as `/api/organizations/{id}`, are on my account. A section's search and filter templates, such as `{?q,after}`, are on the section's answer.
- Each item of a result, a list or a search, carries `self`, and it is its only read link. The SPA follows it to open an item from a list. My account's templates serve when no result gives the address: an item opened from a bookmark or a reload, or a search. The commands that depend on my rights or on the item's state stay on the item (ADR 0224).
- The SPA knows only `/api/me`. It expands the templates the API gives with an RFC 6570 library and named values (`id`, `q`, `after`…), without knowing the paths' shape. The generated types stay the reference for the shapes: only the paths come from links. The MCP's tools start from my account (`get-my-account`) as well.

## Consequences

- The work comes in four steps on #523: the sections and the sidebar that follows them (this change), the items' templates, the search and filter templates, then the SPA builds no path and a test refuses any `/api/…` string in `apps/front/src` but `/api/me`.
- The sidebar, the palette and a phone's tab bar show a section only while my account links it. A member who does not prospect sees none of the prospecting sections.
- `campaigns` now also needs the prospector role, as its controller does. A member who holds only the right to manage personal data no longer gets a link that the API refuses.
- Until the last step, the SPA still writes its paths: only the links' presence decides what it shows.

## Alternatives considered

- Read links on each item, beside its commands. The maintainer refused them on #523: a link that only fills an id in is given once, as a template.
- For the calendar, a plain link to `/api/me/calendar` to which the client adds its query, as the search adds `q` today. The developer weighed it: the link alone leads to a refusal (422), and nothing in the contract says which values the read takes.

## Revisit when

A client needs a template that RFC 6570's level 3 does not cover, or a section whose access does not depend on the roles alone.
