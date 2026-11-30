# 0241. The organizations to locate are listed by their own links

- Date: 2026-11-30
- Type: architecture
- Status: Accepted
- Implemented by: `packages/core/src/Prospecting/Application/Organization/ListOrganizationsToLocate`, `Prospecting/Application/Port/OrganizationsToLocateRetriever.php`, `Reporting/Application/ConsultFigures/FiguresResponse.php`, `apps/api/src/Prospecting/Persistence/DynamoOrganizationRepository.php`, `DynamoFoundOrganizationRetriever.php`, `apps/api/src/Organizations/OrganizationsToLocateComposition.php`, `GET /api/organizations-to-locate`, `packages/core/features/lister-les-organisations-a-placer-sur-la-carte.feature`

## Context

The map's panel listed the unlocated organizations among the first slice of the list it had loaded, 20 organizations. It announced 15 where the dashboard's « Terrain » announced 17, Reporting's figure, and it hid the older organizations whose address needs work. The maintainer decided that the figure comes from Reporting, and that the panel reaches every organization to locate.

An organization to locate is one the account prospects that has no geo point: the set that Prospecting publishes as `located: false`, and that Reporting subtracts from the active organizations. Prospecting's table lists an account's organizations in `GSI1`, and the holding's subsidiaries in `GSI2`. No index lists them by their geo point.

## Decision

- Prospecting answers the organizations to locate, newest first and by slices (`ListOrganizationsToLocate`, through its own port `OrganizationsToLocateRetriever`).
- `DynamoOrganizationRepository` keeps a link `TO_LOCATE#<account>` / `ORGANIZATION#<id>` while the organization has no geo point, as it keeps `RESEMBLANCE#` and `EMAIL_DOMAIN#`. It writes the link when the organization loses its geo point or is saved without one, deletes it when the organization gets one, and deletes it in `remove()`. `app:keys:rebuild` writes it for every organization without a geo point.
- The retriever queries the account's links after the cursor, then reads the organizations' items by key.
- Reporting works out the unlocated figure, the active organizations minus the located ones (`FiguresResponse::$unlocatedOrganizations`). `GET /api/organizations-to-locate` composes it with Prospecting's slice (ADR 0217).

## Consequences

- The panel announces the dashboard's figure and reaches every organization to locate, by slices.
- Each instance runs `app:keys:rebuild` once after the deployment. Until then, the list misses the organizations stored before the link, while the figure counts them.
- Right after an address changes, the figure (kept by the worker) can differ briefly from the list (written with the organization).
- A save writes one more item only when the organization gains or loses its geo point.

## Alternatives considered

Both were weighed while planning the change.

- A `Query` of the account's organizations in `GSI1`, filtered on the geo point in the function: no write and no rebuild, but it reads the whole account to fill one slice when few organizations are unlocated.
- The resource gives the active and the located organizations, and the front subtracts them, as « Terrain » does. It lost because the figure is a business rule: the core works it out once, so that no adapter or screen subtracts on its own.

## Revisit when

Prospecting needs other lists by the state of an organization's address, or an index frees up for organizations.
