import { Link } from '@tanstack/react-router'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { searchOfTags } from '@/shared/api/tagged-contacts'
import { Badge } from '@/shared/ui/badge'
import { Button } from '@/shared/ui/button'

type Props = { name: string; tags: string[]; automatic: string[] }

/**
 * A contact's tags in the list. Each one opens the contacts that carry it. The automatic tags are folded behind their
 * count, and dimmed once unfolded.
 */
export function ContactTags({ name, tags, automatic }: Props) {
  const { t } = useTranslation()
  const [unfolded, setUnfolded] = useState(false)
  const isAutomatic = (tag: string) => automatic.includes(tag)
  const folded = tags.filter(isAutomatic)
  const shown = unfolded ? tags : tags.filter((tag) => !isAutomatic(tag))

  return (
    <ul className="flex flex-wrap items-center gap-1" aria-label={t('contacts.tagsOf', { name })}>
      {shown.map((tag) => (
        <li key={tag}>
          <TagChip tag={tag} automatic={isAutomatic(tag)} />
        </li>
      ))}
      {!unfolded && folded.length > 0 && (
        <li>
          <Button
            type="button"
            variant="ghost"
            size="xs"
            aria-label={t('contacts.automaticTags.unfold', { count: folded.length })}
            onClick={() => setUnfolded(true)}
          >
            +{folded.length}
          </Button>
        </li>
      )}
    </ul>
  )
}

function TagChip({ tag, automatic }: { tag: string; automatic: boolean }) {
  return (
    <Badge
      variant={automatic ? 'outline' : 'secondary'}
      className={automatic ? 'border-dashed text-muted-foreground' : undefined}
      asChild
    >
      <Link to="/contacts" search={{ tags: searchOfTags([tag]) }} data-automatic={automatic || undefined}>
        {tag}
      </Link>
    </Badge>
  )
}
