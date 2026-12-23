import { useQueries, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'
import { orNull } from '@/shared/forms/text'
import { useDebouncedValue } from '@/shared/hooks/use-debounced-value'

export type OrganizationClues = components['schemas']['OrganizationCluesInput']

/** `known` (one candidate), `new` (none) or `toConfirm` (several). */
export type Identification = components['schemas']['IdentificationResource']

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

type TypedOrganization = {
  name: string
  siret: string
  email: string
  links: string[]
  website: string
  city: string
}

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

type TypedPerson = {
  firstName: string
  lastName: string
  email: string
  phoneNumber: string
  links: string[]
}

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

/** The clues travel in the body of a `POST`, so that no e-mail address reaches a logged URL. */
function useIdentifications(input: IdentificationInput) {
  const typed = useInputAfterAPause(input)

  return useQuery({
    ...api.queryOptions('post', '/api/identifications', { body: typed }),
    enabled: [...typed.persons, ...typed.organizations].some(holdsAClue),
  })
}

/** Each render builds a new input, so its text waits for the pause: it changes only when a clue does. */
function useInputAfterAPause(input: IdentificationInput): IdentificationInput {
  const typed: IdentificationInput = JSON.parse(useDebouncedValue(JSON.stringify(input)))

  return typed
}

/** Blank text does not count as a clue, nor does a person's organization: it is only a position in the input. */
const holdsAClue = (clues: OrganizationClues | PersonClues) =>
  Object.values(clues).some((clue) =>
    Array.isArray(clue) ? clue.length > 0 : typeof clue === 'string' && clue.trim() !== '',
  )

export function useOrganizationIdentification(clues: OrganizationClues): Identification | undefined {
  return useIdentifications({ persons: [], organizations: [clues] }).data?.organizations[0]
}

/** The API's `IdentificationInput::AT_MOST`. */
const IDENTIFIED_AT_ONCE = 100

/** In the list's order. An organization's entry stays undefined until the API answers. */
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

/** An earlier answer for the same clues is never reused: an organization created since then would be missed. */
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

export function usePersonIdentification(clues: PersonClues): Identification | undefined {
  return useIdentifications({ persons: [clues], organizations: [] }).data?.persons[0]
}
