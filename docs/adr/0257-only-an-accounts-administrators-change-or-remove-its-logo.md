# 0257. Only an account's administrators change or remove its logo

- Date: 2026-12-07
- Type: domain
- Status: Accepted
- Supersedes: for who changes the account's logo, [0088](0088-a-query-reads-its-read-model-through-a-port-a-policy-says-what-is-possible.md)
- Implemented by: `Account`, `AccountPossibilities`, `Member::administers()`, `changer-le-logo-de-mon-organisation.feature`, `retirer-le-logo-de-mon-organisation.feature`

## Context

Any member of an account could change its organization's logo: `AccountPossibilities` offered every intent to a member (ADR 0088). The logo shows on each member's public booking page. Removing it became possible too. The ticket that brought the removal asked that a prospector be refused it. That contradicted the rule in force for changing the logo, and the maintainer settled it.

## Decision

Only an administrator of the account changes or removes its organization's logo. The account refuses any other member with `AdministratorsOnly`. My account offers the logo's links only to an administrator. A member still revises the organization's identity and relocates it.

## Consequences

- `AccountPossibilities` takes whether the member administers the account. The read model of my account reads the member's roles to offer the links.
- A prospector no longer sees « Changer le logo » in « Réglages › Société ».
- The refusal `administratorsOnly` now has a general French wording, since it no longer only refuses registering a member.

## Alternatives considered

The maintainer weighed one other option: removing the logo under the same right as changing it, so that any member could do both. He chose administrators only, for both gestures.

## Revisit when

An account wants members other than its administrators to manage its brand.
