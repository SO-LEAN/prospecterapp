# 0244. Reporting derives an organization's region from the INSEE tables in the shared kernel

- Date: 2026-11-30
- Type: architecture
- Status: Accepted
- Implemented by: `packages/core/src/SharedKernel/Domain/Location/InseeGeography.php`, `FrenchMunicipality.php`, `FrenchRegion.php`, `Campaigns/Domain/Rule/GeographicTags.php`, `Reporting/Domain/Model/OrganizationFact.php`, `FiguresChange.php`, `Reporting/Application/ConsultFigures/FiguresResponse.php`, `RegionFigure.php`, `apps/api/src/Reporting/Persistence/DynamoFactRepository.php`, `DynamoFiguresRetriever.php`, `apps/api/src/Reporting/AntiCorruption/ProspectingFactsFromProspecting.php`, `GET /api/dashboard`

## Context

The dashboard's « Terrain » showed the located organizations by region. The screen counted them itself: it sorted the map's markers by the department of their postal code. Those markers are Prospecting's 1,000 latest located organizations, so beyond that the regions no longer added up to the located organizations that Reporting counts. The maintainer decided that the regions are a Reporting figure, like the others on the dashboard.

Prospecting already publishes each organization's municipality, its INSEE code and its address's country (`OrganizationFactsChanged` v3 and its fact service, ADR 0142). Campaigns derives the region from them for its geographic tags, through the INSEE tables in `packages/core/data/insee-geography.php`. Only Campaigns read those tables.

## Decision

- The shared kernel now reads the INSEE tables: `InseeGeography` gives a municipality's department, region (`FrenchRegion`, its INSEE code and name) and attraction area, and the areas' and regions' names. Campaigns' `GeographicTags` builds its tags from it, and Reporting derives its regions from it.
- Reporting's `OrganizationFact` keeps the INSEE code of its region. `OrganizationFact::locatedIn()` derives it from the published municipality and country, for a recorded fact and for a rebuild alike. A located organization with a region counts in it (`FiguresChange::$locatedByRegion`).
- `FiguresResponse` gives the three regions holding the most located organizations, the most first and then by name, and the other located organizations together: other regions, abroad, or no known municipality. So the regions add up to the located organizations.
- The Reporting table keeps the region on the organization's fact, and each region's figure under `FIGURES#<version>#<account>` / `REGION#<code>`. The retriever reads an account's figures in one query of that partition.
- `GET /api/dashboard` gives these figures, with each region's code and name. The front displays them. It only reads a marker's region from its postal code to tone the sketch's dots.

## Consequences

- The regions are right however many organizations an account locates, and they follow a move or a stop.
- A fact keeps the region derived when it was recorded. Each instance runs `app:reporting:rebuild` once after the deployment; until then, the regions only count the facts recorded since. New INSEE tables (ADR 0142 regenerates them) also need a rebuild for a municipality that changes region.
- The shared kernel holds a data table that two contexts read.
- Each overseas region now counts on its own. The screen grouped them as « Outre-mer ».
- The « autres régions » line now also counts the located organizations abroad.

## Alternatives considered

The ticket named two options, weighed while planning the change.

- Prospecting publishes the region in its facts (`OrganizationFactsChanged` v4 and its fact service). It lost: Prospecting would read the INSEE tables for a figure it does not use, the event would need a new version, and Campaigns would still derive its tags from the municipality.

## Revisit when

Another context needs more of the INSEE geography, or a region's figure needs a geography that the published municipality cannot give.
