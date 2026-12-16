import { type QueryKey, useMutation, useQueryClient } from '@tanstack/react-query'
import { type Link, perform, useCommand } from '@/shared/api/commands'
import { queryKeys } from '@/shared/api/keys'
import type { components } from '@/shared/api/schema'
import { type ContactTags, contactTagsQuery, organizationTagsQuery, type Tags, tagKeys } from './queries'

/**
 * Putting or taking off a tag changes the tags proposed to the account. A new account tag appears, or a tag
 * that nothing carries any more leaves them. It also changes the tags the contacts show in their list. The
 * returned tags go straight into the holder's cache. An organization's tags change at once the tags its
 * contacts inherit (ADR 0141).
 */
function useReadTheTagsAgain() {
  const queryClient = useQueryClient()

  return (...others: readonly QueryKey[]) =>
    Promise.all(
      [tagKeys.suggested, queryKeys.contactList, ...others].map((queryKey) =>
        queryClient.invalidateQueries({ queryKey }),
      ),
    )
}

/** The organization's tags, as the API answers them, go straight into its cache. */
function useStoreTheOrganizationTags() {
  const queryClient = useQueryClient()
  const readTheTagsAgain = useReadTheTagsAgain()

  return (organizationId: string, tags: Tags) => {
    queryClient.setQueryData(organizationTagsQuery(organizationId).queryKey, tags)
    return readTheTagsAgain(queryKeys.contactTags)
  }
}

export function useTagOrganization(organizationId: string) {
  const store = useStoreTheOrganizationTags()

  return useCommand('tagOrganization', { onSuccess: (tags) => store(organizationId, tags) })
}

export function useTakeOffOrganizationTag(organizationId: string) {
  const store = useStoreTheOrganizationTags()

  return useCommand('takeOffOrganizationTag', { onSuccess: (tags) => store(organizationId, tags) })
}

function useStoreTheContactTags(contactId: string) {
  const queryClient = useQueryClient()
  const readTheTagsAgain = useReadTheTagsAgain()

  return (tags: ContactTags) => {
    queryClient.setQueryData(contactTagsQuery(contactId).queryKey, tags)
    return readTheTagsAgain()
  }
}

export function useTagContact(contactId: string) {
  return useCommand('tagContact', { onSuccess: useStoreTheContactTags(contactId) })
}

export function useTakeOffContactTag(contactId: string) {
  return useCommand('takeOffContactTag', { onSuccess: useStoreTheContactTags(contactId) })
}

type NewOrganization = Pick<components['schemas']['OrganizationResource'], 'id' | '_links'>

/**
 * The tags chosen in a form before the organization existed. They are put once it is created, through the link that
 * the created organization carries. None is put without it. The route that creates the organization says why they
 * were not put.
 */
export function useTagTheNewOrganization() {
  const store = useStoreTheOrganizationTags()
  const tag = useMutation({
    mutationFn: ({ link, tags }: { organization: NewOrganization; link: Link; tags: string[] }) =>
      perform('tagOrganization', { link, body: { tags } }),
    onSuccess: (answer, { organization }) => store(organization.id, answer),
    meta: { silentErrors: true },
  })

  return (organization: NewOrganization, tags: string[]) =>
    tags.length === 0 || !organization._links.tag
      ? Promise.resolve()
      : tag.mutateAsync({ organization, link: organization._links.tag, tags })
}
