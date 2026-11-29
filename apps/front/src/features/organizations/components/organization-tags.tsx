import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Badge } from '@/shared/ui/badge'
import { Button } from '@/shared/ui/button'
import type { TagsOfOrganization } from '../queries'

type Props = { name: string; tags: TagsOfOrganization }

/**
 * An organization's tags in the list: the tags put by hand, as chips, then the automatic ones for where it is. These
 * are folded behind their count, and dimmed once unfolded, as in the contacts' list.
 */
export function OrganizationTags({ name, tags }: Props) {
  const { t } = useTranslation()
  const [unfolded, setUnfolded] = useState(false)

  return (
    <ul className="flex flex-wrap items-center gap-1" aria-label={t('organizations.tagsOf', { name })}>
      {tags.own.map((tag) => (
        <li key={tag}>
          <Badge variant="secondary">{tag}</Badge>
        </li>
      ))}
      {unfolded &&
        tags.automatic.map((tag) => (
          <li key={tag}>
            <Badge variant="outline" className="border-dashed text-muted-foreground">
              {tag}
            </Badge>
          </li>
        ))}
      {!unfolded && tags.automatic.length > 0 && (
        <li>
          <Button
            type="button"
            variant="ghost"
            size="xs"
            className="relative"
            aria-label={t('organizations.automaticTags.unfold', { count: tags.automatic.length })}
            onClick={() => setUnfolded(true)}
          >
            +{tags.automatic.length}
          </Button>
        </li>
      )}
    </ul>
  )
}
