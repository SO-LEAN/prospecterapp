import { Link } from '@tanstack/react-router'
import { Building2 } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { searchOfTags } from '@/shared/api/tagged-contacts'
import { Badge } from '@/shared/ui/badge'
import type { TagsOfContact } from '../queries'

type Props = { name: string; tags: TagsOfContact; organizations: { id: string; name: string }[] }

/** The count of the folded tags is a dashed chip, as the tags it folds: its edge lines up with the column's chips. */
const FOLDED_COUNT =
  'cursor-pointer border-dashed text-muted-foreground hover:bg-accent hover:text-accent-foreground'

/**
 * A contact's tags in the list: their own tags, then the inherited ones, then the automatic ones. Each one opens the
 * contacts that carry it. An inherited tag shows a building and names, on hover, the contact's organizations it comes
 * from. The automatic tags, and after them the tags for where those organizations are, are folded behind their count,
 * and dimmed once unfolded.
 */
export function ContactTags({ name, tags, organizations }: Props) {
  const { t } = useTranslation()
  const [unfolded, setUnfolded] = useState(false)
  const inherited = tags.inherited.filter((tag) => !tag.geographic)
  const folded = [...tags.automatic, ...tags.inherited.filter((tag) => tag.geographic).map((tag) => tag.name)]
  const origin = (from: string[]) => {
    const named = organizations.filter((organization) => from.includes(organization.id))
    return named.length > 0
      ? t('tags.inheritedFrom', { organizations: named.map((organization) => organization.name).join(', ') })
      : t('tags.inheritedFromAnOrganization')
  }

  return (
    <ul className="flex flex-wrap items-center gap-1" aria-label={t('contacts.tagsOf', { name })}>
      {tags.own.map((tag) => (
        <li key={tag}>
          <TagChip tag={tag} />
        </li>
      ))}
      {inherited.map((tag) => (
        <li key={tag.name}>
          <TagChip tag={tag.name} inheritedFrom={origin(tag.from)} />
        </li>
      ))}
      {unfolded &&
        folded.map((tag) => (
          <li key={tag}>
            <TagChip tag={tag} automatic />
          </li>
        ))}
      {!unfolded && folded.length > 0 && (
        <li>
          <Badge variant="outline" className={FOLDED_COUNT} asChild>
            <button
              type="button"
              aria-label={t('contacts.automaticTags.unfold', { count: folded.length })}
              onClick={() => setUnfolded(true)}
            >
              +{folded.length}
            </button>
          </Badge>
        </li>
      )}
    </ul>
  )
}

type TagChipProps = { tag: string; automatic?: boolean; inheritedFrom?: string }

function TagChip({ tag, automatic = false, inheritedFrom }: TagChipProps) {
  return (
    <Badge
      variant={automatic ? 'outline' : 'secondary'}
      className={automatic ? 'border-dashed text-muted-foreground' : undefined}
      asChild
    >
      <Link to="/contacts" search={{ tags: searchOfTags([tag]) }} title={inheritedFrom}>
        {inheritedFrom && <Building2 aria-hidden />}
        {tag}
      </Link>
    </Badge>
  )
}
