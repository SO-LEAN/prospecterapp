# 0240. A link whose path the client fills is a HAL templated link

- Date: 2026-11-30
- Type: architecture
- Status: Accepted
- Implemented by: `apps/api/src/Shared/Resource/TemplatedLinkResource.php`, `apps/api/src/Shared/Links.php` (`templated`), `apps/api/src/Contacts/Resource/ContactListLinksResource.php` (`recognizeCaller`), `apps/front/src/app/layout/command-palette.tsx`, `docs/architecture/api.md`, `docs/architecture/front.md`

## Context

The command palette recognizes a caller by their number through `GET /api/phone-numbers/{phoneNumber}`. Only a member with the right to manage personal data may do it. No link named that right, so the palette asked only when the contacts list carried `collect`, which the core offers to the same members. If the two rights diverged, the palette would offer a refused gesture or hide an allowed one.

The contacts list can offer the recognition, but it does not know the number: the client types it. Every link of the API so far named a known path. A link to a search names its path and lets the client add a query parameter (`search` with `q`). Here the value goes in the path itself, and nothing in the API said how a link writes such a path.

## Decision

The maintainer chose HAL's own form, on the ticket:

- A link whose path holds a value the client fills is a templated link: its `href` is the route's path as a URI template (RFC 6570), `/api/phone-numbers/{phoneNumber}`, and it carries `"templated": true`. It still carries its `method`, like every other link of the API.
- `Shared\Links::templated()` builds it from the route, and `Shared\Resource\TemplatedLinkResource` is its type in the contract. The other links keep `LinkResource`, without the field.
- The contacts list links `recognizeCaller` while PersonalData offers the intent `RecognizeCaller` (`Reader::contactsIntents()`), and the recognition refuses a member from the same intents. The palette asks only when that link is there.

## Consequences

- The client puts its values in place of the template's variables. The SPA still calls the endpoint through its typed client, and reads the link to know whether to offer the gesture.
- A link whose values the API knows stays a plain link: the template is only for a value the client brings.

## Alternatives considered

The developer of the ticket weighed three forms and the maintainer chose this one:

- The route's template in a plain `LinkResource`, the description saying to put the number in place of `{phoneNumber}`. Lost: nothing in the contract tells a client that the `href` is a template.
- A link to the route without the number, where only the link's presence counts. Lost: its `href` would lead nowhere.

## Revisit when

A client needs a template with more than one variable, or a query part, that RFC 6570's simple expansion does not cover.
