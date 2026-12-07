# 0258. A write from the directory takes the chosen values through the existing intentions

- Date: 2026-12-07
- Type: architecture
- Status: Accepted
- Implemented by: `LegalForms`, `DirectoryExcerpt`, `Organization::reviseFromDirectory()`, `ReviseFromDirectoryHandler`, `CompareWithDirectoryHandler`, `mettre-a-jour-depuis-l-annuaire.feature`

## Context

A member updates an organization that is already recorded with what the company directory knows of it: its corporate name, legal form, SIRET and address. The member chooses each field, so that an entry made with care is never lost. Two questions had no answer in the documents in force.

- The directory gives a legal category as an INSEE code (`nature_juridique`, such as 5599), and Prospecter records a short legal form (« SA »). The ticket placed this translation in the API's adapter. Its scenarios, however, give the directory's code and expect the short form.
- The screen shows a comparison and then sends the fields the member checked. The write could read the directory again, or take the values the screen showed.

## Decision

- The directory's port gives the raw legal category, as it gives the NAF code. The core translates it into a short legal form, with the rule `LegalForms`. The scenarios therefore test the translation.
- The write takes the values that the client chose, and it does not read the directory again. A field left out is kept.
- The intention `Organization::reviseFromDirectory()` has its own `OrganizationIntent`, and it goes through the existing intentions: `reviseLegalIdentity()` when an identity field is chosen, and `relocateTo()` when the address is. It records `LegalIdentityRevised` and `Relocated`, and no event of its own. The reactions to these events (geographic tags, figures, duplicates) apply unchanged.
- When nothing is chosen, nothing is saved.

## Consequences

- The write is one command on one revision of the organization. It does not depend on the directory being reachable, and the client cannot apply values the member did not see change.
- An AI sends the values that `get-directory-comparison` gave. Nothing stops a client from sending other values. Those values are checked like any identity or address: valid SIRET, unique in the account.
- The table of legal forms covers the common categories only. Any other category gives no legal form, and the field is left out of the comparison.
- The facts do not say that the change came from the directory.

## Alternatives considered

- Translating the legal category in the API's adapter, as the ticket suggested. The scenarios that state the rule would then have no step to prove it.
- Reading the directory again in the write, and taking only the names of the chosen fields. The maintainer chose to take the values: the member applies what they saw, even if the directory changed in between.

## Revisit when

Another context needs to know that a change came from the directory, or the directory's values have to be trusted over the client's.
