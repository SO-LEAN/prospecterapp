# 0254. The SPA reads by its typed paths, and the links say what I may reach and do

- Date: 2026-12-06
- Type: architecture
- Status: Accepted
- Supersedes: for the reads, the points of [0251](0251-my-account-is-the-entry-point-that-links-every-section-i-may-reach.md) that my account gives the records' templates, that a section gives its search templates, that the calendar's link is a template, that the SPA knows only `/api/me` and that it follows an item's `self` to open it
- Implemented by: `ContactInListLinksResource`, `OrganizationOfContactLinksResource` and `OrganizationContactLinksResource`'s `self`; the plain `calendar` link of `MySectionLinksResource`; `App\Me\MyRecords` and the SPA's `shared/api/records.ts` removed, with the `url-template` dependency; the SPA's commands, sent where their links point through `apps/front/src/shared/api/commands.ts` (`perform`, `useCommand`): the prospecting commands (#552), the campaigns' (#553), then the account's, the booking page's, the connectors', the platforms' and the settings'; `apps/front/src/test/no-command-to-a-written-path.test.ts`

## Context

ADR 0251 made my account the API's only entry point. Its first steps gave the sections' links and the records' templates, `/api/organizations/{id}` and others, which the SPA expanded to read a record. The next steps were to give each section's search templates, to have the SPA follow an item's `self` to open it from a list, and to leave the SPA no path but `/api/me`.

Applying it showed what full hypermedia costs the SPA:

- The SPA has one client, in the same repository and the same release as the API. It reads through the typed OpenAPI contract, which already names each path and its shape.
- The SPA's routes carry a record's id (`/organizations/<id>`). To read through a template or a `self`, a page has to carry an address beside that id: remembered in the query client, or carried in the router's state and lost on a reload.
- A path a template gives is none of the contract's literal paths. The typed client then reads it through a cast (`as never`), which loses the path's typing.

## Decision

The maintainer chose an HTTP API strongly inspired by REST, not REST in Fielding's sense: the SPA reads through the typed contract, and the links drive what I may reach and do.

- To read, the SPA builds its paths through the typed client (`fetchClient.GET('/api/contacts/{id}', …)`). It moves between its own routes by the ids the data give (`holding.id`, `item.id`). The API gives no template to read a record or a section: my account gives no record template, a section no search template, and the `calendar` link is a plain link. The contacts list's `recognizeCaller` stays a templated link, because it offers a gesture with the number the member types (ADR 0240).
- A section's link on my account (`dashboard`, `organizations`, `contacts`, `calendar`, `campaigns`, `toDos`) only says that I may reach it. The sidebar, the palette and a phone's tab bar show the section while the link is there. The SPA does not read its `href`. A record needs the same roles as its section, and its voter still decides: the page shows the refusal the API answers.
- To act, a command's link is there while my rights and the resource's state allow it (ADR 0224, 0250). The SPA shows the action only while the link is there, and sends the command by following the link's `href`.
- A list's `next` link gives the next slice, as before.
- Every resource and every item of a list carries `self`. A resource also links its relations, such as a campaign's `recipients` and `target`, an exchange's `campaign` and a recipient's `exchange`. They serve the MCP or an AI browsing the API. The SPA does not follow them.

## Consequences

- Step 3 of #523 gives a contact, a contact's organizations and an organization's contacts `self` in lists. It removes the records' templates on my account (`MyRecords`), the SPA's `readRecord` and the `url-template` dependency. The calendar's link becomes plain.
- Step 4 of #523 has every command follow its link's `href`, through one typed function that knows each command's body and answer from the contract, and a test refuses a command sent to a path the SPA writes.
- The typed client keeps checking every read path against the contract.
- An AI through the MCP still starts from my account. It finds the sections, the commands and the relations by their links, and names a record's id in the read tool's input.

## Alternatives considered

- Full hypermedia: the SPA knows only `/api/me`, reads a record through my account's template or an item's `self`, and fills each section's search template (ADR 0251, its first two steps implemented). The maintainer weighed it on #523 and refused it for the costs above.
- Links for permissions only: my account's sections and each command's link say what I may do, and the SPA sends a command to the path it writes. The maintainer kept the command's `href` instead: the API, which knows the state, gives the address of what it offers.

## Revisit when

A client other than the SPA, without the typed contract, needs to read Prospecter, or the SPA and the API are no longer released together.
