import { useQuery } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import type { Link } from '@/shared/api/commands'
import {
  useTagContact,
  useTagOrganization,
  useTakeOffContactTag,
  useTakeOffOrganizationTag,
} from '../mutations'
import { contactTagsQuery, organizationTagsQuery, type Tags } from '../queries'
import { type TagOnTheLine, TagsLine, TagsLineSkeleton } from './tags-line'

const onTheLine = (tags: Tags, takeOff: (link: Link) => void): TagOnTheLine[] =>
  tags.tags.map(({ name, _links }) => ({ name, takeOff: _links.takeOff && (() => takeOff(_links.takeOff)) }))

export function OrganizationTags({ organizationId }: { organizationId: string }) {
  const { t } = useTranslation()
  const { data } = useQuery(organizationTagsQuery(organizationId))
  const tag = useTagOrganization(organizationId)
  const takeOff = useTakeOffOrganizationTag(organizationId)

  if (!data) return <TagsLineSkeleton />
  return (
    <TagsLine
      tags={onTheLine(data, (link) => takeOff.mutate({ link }))}
      automatic={data.automatic}
      automaticFrom={t('tags.fromTheAddress')}
      onTag={data._links.tag && ((typed) => tag.mutate({ link: data._links.tag, body: { tags: [typed] } }))}
    />
  )
}

export function ContactTags({
  contactId,
  organizations,
}: {
  contactId: string
  organizations: { id: string; name: string }[]
}) {
  const { data } = useQuery(contactTagsQuery(contactId))
  const tag = useTagContact(contactId)
  const takeOff = useTakeOffContactTag(contactId)
  const organizationNamed = (organizationId: string) =>
    organizations.find((organization) => organization.id === organizationId)?.name

  return (
    data && (
      <TagsLine
        tags={onTheLine(data, (link) => takeOff.mutate({ link }))}
        inherited={data.inherited.map(({ name, from }) => ({
          name,
          from: from.map(organizationNamed).filter((organization) => organization !== undefined),
        }))}
        automatic={data.automatic}
        onTag={data._links.tag && ((typed) => tag.mutate({ link: data._links.tag, body: { tags: [typed] } }))}
      />
    )
  )
}
