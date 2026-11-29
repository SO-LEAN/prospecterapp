import { useQuery } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import {
  useTagContact,
  useTagOrganization,
  useTakeOffContactTag,
  useTakeOffOrganizationTag,
} from '../mutations'
import { contactTagsQuery, organizationTagsQuery, type Tags } from '../queries'
import { type TagOnTheLine, TagsLine, TagsLineSkeleton } from './tags-line'

const MARK = '#'

/** A tag is taken off by its name without its `#`, as its route names it. */
const nameOf = (tag: string) => (tag.startsWith(MARK) ? tag.slice(MARK.length) : tag)

/** Each tag on the line, taken off by `takeOff` when the API offers it. */
const onTheLine = (tags: Tags, takeOff: (tag: string) => void): TagOnTheLine[] =>
  tags.tags.map(({ name, _links }) => ({ name, takeOff: _links.takeOff && (() => takeOff(nameOf(name))) }))

/**
 * An organization's tags, on its card: the tags put by hand, then the tags for where it is, deduced from its
 * address. Until they are read, a skeleton holds the line's place.
 */
export function OrganizationTags({ organizationId }: { organizationId: string }) {
  const { t } = useTranslation()
  const { data } = useQuery(organizationTagsQuery(organizationId))
  const tag = useTagOrganization()
  const takeOff = useTakeOffOrganizationTag()

  if (!data) return <TagsLineSkeleton />
  return (
    <TagsLine
      tags={onTheLine(data, (name) =>
        takeOff.mutate({ params: { path: { id: organizationId, tag: name } } }),
      )}
      automatic={data.automatic}
      automaticFrom={t('tags.fromTheAddress')}
      onTag={
        data._links.tag &&
        ((typed) => tag.mutate({ params: { path: { id: organizationId } }, body: { tags: [typed] } }))
      }
    />
  )
}

/**
 * A contact's tags, on their card: their own tags, then the tags they inherit, and the automatic tags. Each
 * inherited tag names the organizations the contact works for, which the route gives.
 */
export function ContactTags({
  contactId,
  organizations,
}: {
  contactId: string
  organizations: { id: string; name: string }[]
}) {
  const { data } = useQuery(contactTagsQuery(contactId))
  const tag = useTagContact()
  const takeOff = useTakeOffContactTag()
  const organizationNamed = (organizationId: string) =>
    organizations.find((organization) => organization.id === organizationId)?.name

  return (
    data && (
      <TagsLine
        tags={onTheLine(data, (name) => takeOff.mutate({ params: { path: { id: contactId, tag: name } } }))}
        inherited={data.inherited.map(({ name, from }) => ({
          name,
          from: from.map(organizationNamed).filter((organization) => organization !== undefined),
        }))}
        automatic={data.automatic}
        onTag={
          data._links.tag &&
          ((typed) => tag.mutate({ params: { path: { id: contactId } }, body: { tags: [typed] } }))
        }
      />
    )
  )
}
