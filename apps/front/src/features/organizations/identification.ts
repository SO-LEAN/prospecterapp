import { useQueries, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'
import { orNull } from '@/shared/forms/text'
import { useDebouncedValue } from '@/shared/hooks/use-debounced-value'

/** An organization as the member types it in a creation form. Each clue may be missing. */
export type OrganizationClues = components['schemas']['OrganizationCluesInput']

/** What the account knows of the clues: `known` (one candidate), `new` (none) or `toConfirm` (several). */
export type Identification = components['schemas']['IdentificationResource']

/** A person as the member types them in a creation form. Each clue may be missing. */
export type PersonClues = components['schemas']['PersonCluesInput']

type IdentificationInput = components['schemas']['IdentificationInput']

export const noOrganizationClues = (): OrganizationClues => ({
  name: null,
  siret: null,
  links: [],
  website: null,
  emails: [],
  city: null,
})

export const noPersonClues = (): PersonClues => ({
  firstName: null,
  lastName: null,
  links: [],
  emails: [],
  phoneNumbers: [],
  organization: null,
})

/** What an organization's creation form holds, as typed. */
type TypedOrganization = {
  name: string
  siret: string
  email: string
  links: string[]
  website: string
  city: string
}

/** The clues that the organization's fields give, blank ones left out. */
export const organizationCluesOf = ({
  name,
  siret,
  email,
  links,
  website,
  city,
}: TypedOrganization): OrganizationClues => ({
  ...noOrganizationClues(),
  name: clueOf(name),
  siret: clueOf(siret),
  links,
  website: clueOf(website),
  emails: cluesOf(email),
  city: clueOf(city),
})

/** What a contact's creation form holds, as typed. */
type TypedPerson = {
  firstName: string
  lastName: string
  email: string
  phoneNumber: string
  links: string[]
}

/** The clues that the person's fields give, blank ones left out. */
export const personCluesOf = ({
  firstName,
  lastName,
  email,
  phoneNumber,
  links,
}: TypedPerson): PersonClues => ({
  ...noPersonClues(),
  firstName: clueOf(firstName),
  lastName: clueOf(lastName),
  links,
  emails: cluesOf(email),
  phoneNumbers: cluesOf(phoneNumber),
})

const clueOf = (typed: string) => orNull(typed.trim())

const cluesOf = (typed: string) => (typed.trim() === '' ? [] : [typed.trim()])

/**
 * Which persons and organizations the account already knows, asked once the member has paused typing. The clues
 * travel in the body of a `POST`, so that no e-mail address reaches a logged URL. Nothing is written.
 */
function useIdentifications(input: IdentificationInput) {
  const typed = useInputAfterAPause(input)

  return useQuery({
    ...api.queryOptions('post', '/api/identifications', { body: typed }),
    enabled: [...typed.persons, ...typed.organizations].some(holdsAClue),
  })
}

/**
 * The input once the member has paused typing. Each render builds a new input, so its text is what waits for the
 * pause: it changes only when a clue does.
 */
function useInputAfterAPause(input: IdentificationInput): IdentificationInput {
  const typed: IdentificationInput = JSON.parse(useDebouncedValue(JSON.stringify(input)))

  return typed
}

/** Whether the clues hold one typed clue. Blank text does not count, nor does a person's organization, a position. */
const holdsAClue = (clues: OrganizationClues | PersonClues) =>
  Object.values(clues).some((clue) =>
    Array.isArray(clue) ? clue.length > 0 : typeof clue === 'string' && clue.trim() !== '',
  )

/** What the account knows of the organization being typed. */
export function useOrganizationIdentification(clues: OrganizationClues): Identification | undefined {
  return useIdentifications({ persons: [], organizations: [clues] }).data?.organizations[0]
}

/** The most organizations that one call identifies (the API's `IdentificationInput::AT_MOST`). */
const IDENTIFIED_AT_ONCE = 100

/**
 * What the account knows about each organization in a list, in the list's order. An organization's entry stays
 * undefined until the API answers. The list goes to the API in batches of a hundred, all sent at once.
 */
export function useOrganizationsIdentification(
  organizations: OrganizationClues[],
): (Identification | undefined)[] {
  const batches = batchesOf(organizations)

  return useQueries({
    queries: batches.map((batch) =>
      api.queryOptions('post', '/api/identifications', { body: { persons: [], organizations: batch } }),
    ),
    combine: (reads) =>
      reads.flatMap(({ data }, index) => (batches[index] ?? []).map((_, at) => data?.organizations[at])),
  })
}

const batchesOf = (organizations: OrganizationClues[]) =>
  Array.from({ length: Math.ceil(organizations.length / IDENTIFIED_AT_ONCE) }, (_, index) =>
    organizations.slice(index * IDENTIFIED_AT_ONCE, (index + 1) * IDENTIFIED_AT_ONCE),
  )

/**
 * Asks what the account knows of an organization now. An earlier answer for the same clues is never reused: an
 * organization created since then would be missed.
 */
export function useIdentifyNow() {
  const queryClient = useQueryClient()

  return async (clues: OrganizationClues): Promise<Identification | undefined> => {
    const { organizations } = await queryClient.fetchQuery({
      ...api.queryOptions('post', '/api/identifications', { body: { persons: [], organizations: [clues] } }),
      staleTime: 0,
    })

    return organizations[0]
  }
}

/** What the account knows of the person being typed. */
export function usePersonIdentification(clues: PersonClues): Identification | undefined {
  return useIdentifications({ persons: [clues], organizations: [] }).data?.persons[0]
}
