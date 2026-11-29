import { useQuery } from '@tanstack/react-query'
import { Link } from '@tanstack/react-router'
import { Plus, X } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { searchOfTags } from '@/shared/api/tagged-contacts'
import { Badge } from '@/shared/ui/badge'
import { Button } from '@/shared/ui/button'
import { Popover, PopoverContent, PopoverTrigger } from '@/shared/ui/popover'
import { Skeleton } from '@/shared/ui/skeleton'
import { suggestedTagsQuery } from '../queries'
import { ExplainedTag } from './explained-tag'
import { TagPicker } from './tag-picker'

/** A tag put by hand. Without `takeOff`, its chip has no cross. */
export type TagOnTheLine = { name: string; takeOff?: () => void }

type Props = {
  tags: TagOnTheLine[]
  inherited?: { name: string; from: string[] }[]
  automatic?: string[]
  /**
   * Where the automatic tags come from, shown on each one. Without it, each one just says it is automatic.
   */
  automaticFrom?: string
  /** Without it, « Ajouter un tag » is not offered. */
  onTag?: (typed: string) => void
}

/**
 * A line of chips. Each tag put by hand has a chip, which its cross takes off when it can be. The tags that a contact
 * inherits from the named organizations and the automatic tags follow. Neither of these can be taken off (ADR 0141,
 * 0142). « Ajouter un tag », when offered, opens the picker of the tags proposed to the account. The predefined tags
 * and the account's tags look alike (ADR 0138).
 */
export function TagsLine({ tags, inherited = [], automatic = [], automaticFrom, onTag }: Props) {
  const { t } = useTranslation()

  return (
    <ul aria-label={t('tags.title')} className="flex flex-wrap items-center gap-1.5">
      {tags.map(({ name, takeOff }) => (
        <li key={name}>
          <Badge variant="secondary" className="gap-0.5 pr-1">
            <Link to="/contacts" search={{ tags: searchOfTags([name]) }} className="hover:underline">
              {name}
            </Link>
            {takeOff && (
              <button
                type="button"
                aria-label={t('tags.takeOff', { tag: name })}
                className="rounded-full p-0.5 hover:bg-background/60 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                onClick={takeOff}
              >
                <X className="size-3" aria-hidden />
              </button>
            )}
          </Badge>
        </li>
      ))}
      {inherited.map((tag) => (
        <li key={tag.name}>
          <ExplainedTag
            tag={tag.name}
            explanation={
              tag.from.length > 0
                ? t('tags.inheritedFrom', { organizations: tag.from.join(', ') })
                : t('tags.inheritedFromAnOrganization')
            }
          />
        </li>
      ))}
      {automatic.map((tag) => (
        <li key={tag}>
          <ExplainedTag tag={tag} explanation={automaticFrom ?? t('tags.automatic')} automatic />
        </li>
      ))}
      {onTag && (
        <li>
          <AddATag carried={tags.map(({ name }) => name)} onPick={onTag} />
        </li>
      )}
    </ul>
  )
}

/** The line's place while its tags load, so that what sits below it does not move when they arrive. */
export function TagsLineSkeleton() {
  const { t } = useTranslation()

  return (
    <ul aria-label={t('tags.title')} aria-busy="true" className="flex items-center">
      <li>
        <Skeleton className="h-6 w-48" />
      </li>
    </ul>
  )
}

function AddATag({ carried, onPick }: { carried: string[]; onPick: (typed: string) => void }) {
  const { t } = useTranslation()
  const [open, setOpen] = useState(false)
  const suggested = useQuery({ ...suggestedTagsQuery(), enabled: open })

  return (
    <Popover open={open} onOpenChange={setOpen}>
      <PopoverTrigger asChild>
        <Button type="button" variant="ghost" size="sm" className="h-6 px-2 text-xs">
          <Plus aria-hidden />
          {t('tags.add')}
        </Button>
      </PopoverTrigger>
      <PopoverContent align="start" className="w-80">
        {suggested.data && (
          <TagPicker
            suggested={suggested.data}
            carried={carried}
            onPick={(typed) => {
              onPick(typed)
              setOpen(false)
            }}
          />
        )}
      </PopoverContent>
    </Popover>
  )
}
