import { ArrowDown, ArrowUp, Plus, X } from 'lucide-react'
import { type FormEvent, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { isProblem, messageOf } from '@/shared/api/problem'
import { Button } from '@/shared/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/shared/ui/card'
import { Field } from '@/shared/ui/form/field'
import { Input } from '@/shared/ui/input'
import { platformNameOf } from '../known-platforms'
import { type Platform, type Platforms, useChangeMyPlatforms } from '../mutations'
import { PlatformMark } from './platform-mark'

type Props = { platforms: Platforms }

/** One step up or down in the list. */
const UP = -1
const DOWN = 1

/** The list with one platform moved one step, the others in their order. */
function moved(addresses: string[], index: number, step: number) {
  const reordered = [...addresses]
  reordered.splice(index + step, 0, ...reordered.splice(index, 1))

  return reordered
}

/**
 * My prospecting platforms in « Mon compte »: I add one by its address, and order or remove them. Each change saves
 * the whole list at once. I alone see them.
 */
export function PlatformsSection({ platforms }: Props) {
  const { t } = useTranslation()
  const changeMyPlatforms = useChangeMyPlatforms()
  const [address, setAddress] = useState('')
  const [refusal, setRefusal] = useState<string>()
  const changeable = Boolean(platforms._links.changeMyPlatforms) && !changeMyPlatforms.isPending
  const addresses = platforms.platforms.map((platform) => platform.address)
  const save = (next: string[]) =>
    changeMyPlatforms.mutate({ link: platforms._links.changeMyPlatforms, body: { platforms: next } })

  const add = (event: FormEvent) => {
    event.preventDefault()
    setRefusal(undefined)
    changeMyPlatforms.mutate(
      { link: platforms._links.changeMyPlatforms, body: { platforms: [...addresses, address] } },
      {
        onSuccess: () => setAddress(''),
        onError: (error) => setRefusal(isProblem(error) ? messageOf(error) : undefined),
      },
    )
  }

  return (
    <Card>
      <CardHeader>
        <CardTitle>{t('settings.platforms.title')}</CardTitle>
        <CardDescription>{t('settings.platforms.description')}</CardDescription>
      </CardHeader>
      <CardContent className="space-y-6 text-sm">
        {platforms.platforms.length === 0 ? (
          <p className="text-muted-foreground">{t('settings.platforms.none')}</p>
        ) : (
          <ul aria-label={t('settings.platforms.list')} className="divide-y rounded-lg border">
            {platforms.platforms.map((platform, index) => (
              <PlatformRow
                key={platform.address}
                platform={platform}
                changeable={changeable}
                first={index === 0}
                last={index === addresses.length - 1}
                onMove={(step) => save(moved(addresses, index, step))}
                onRemove={() => save(addresses.filter((_, kept) => kept !== index))}
              />
            ))}
          </ul>
        )}
        <form onSubmit={add} className="flex items-end gap-2">
          <Field label={t('settings.platforms.address')} error={refusal} className="flex-1">
            <Input
              type="text"
              inputMode="url"
              value={address}
              placeholder={t('settings.platforms.placeholder')}
              onChange={(event) => setAddress(event.target.value)}
            />
          </Field>
          <Button type="submit" variant="outline" disabled={!changeable || address.trim() === ''}>
            <Plus aria-hidden /> {t('settings.platforms.add')}
          </Button>
        </form>
      </CardContent>
    </Card>
  )
}

type RowProps = {
  platform: Platform
  changeable: boolean
  first: boolean
  last: boolean
  onMove: (step: number) => void
  onRemove: () => void
}

function PlatformRow({ platform, changeable, first, last, onMove, onRemove }: RowProps) {
  const { t } = useTranslation()
  const name = platformNameOf(platform.host)

  return (
    <li className="flex items-center gap-2 px-3 py-2">
      <a
        href={platform.address}
        target="_blank"
        rel="noopener noreferrer"
        className="flex min-w-0 flex-1 items-center gap-2 text-primary hover:underline"
      >
        <PlatformMark host={platform.host} />
        <span className="truncate">{name}</span>
      </a>
      <Button
        variant="ghost"
        size="icon"
        aria-label={t('settings.platforms.moveUp', { name })}
        disabled={!changeable || first}
        onClick={() => onMove(UP)}
      >
        <ArrowUp aria-hidden />
      </Button>
      <Button
        variant="ghost"
        size="icon"
        aria-label={t('settings.platforms.moveDown', { name })}
        disabled={!changeable || last}
        onClick={() => onMove(DOWN)}
      >
        <ArrowDown aria-hidden />
      </Button>
      <Button
        variant="ghost"
        size="icon"
        aria-label={t('settings.platforms.remove', { name })}
        disabled={!changeable}
        onClick={onRemove}
      >
        <X aria-hidden />
      </Button>
    </li>
  )
}
