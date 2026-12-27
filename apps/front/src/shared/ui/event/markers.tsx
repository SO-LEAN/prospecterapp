import { Link, Megaphone } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import type { components } from '@/shared/api/schema'
import { cn } from '@/shared/lib/utils'
import { Badge } from '@/shared/ui/badge'
import { GmailLogo } from '@/shared/ui/gmail-logo'
import { LATE_EDGE } from './family'
import { type Sync, SyncMarker } from './sync-marker'

type Exchange = components['schemas']['ExchangeResource']

/** An exchange's detail does not say whether its contact waits to be attached. */
export type Marked = Pick<
  Exchange,
  'createdByAnAI' | 'importedFrom' | 'campaign' | 'bookedByLink' | 'toRedact'
> &
  Partial<Pick<Exchange, 'contactToAttach'>>

export const MARKER = 'shrink-0 px-1 py-0 font-normal text-[0.65rem]'

/**
 * Each marker shows only when the API gives its field, and never by its colour alone. Its push into Google and whether
 * it is late come from other answers than the exchange's.
 */
export function ExchangeMarkers({
  exchange,
  sync,
  late = false,
}: {
  exchange: Marked
  sync?: Sync | null
  late?: boolean
}) {
  return (
    <>
      {late && <LateMarker />}
      {exchange.createdByAnAI && <AIMarker />}
      {exchange.importedFrom === 'google' && <GmailMarker />}
      {exchange.bookedByLink && <BookedByLinkMarker />}
      <ToAttachMarker exchange={exchange} />
      {exchange.toRedact && <ToRedactMarker />}
      {exchange.campaign && <CampaignMarker name={exchange.campaign.name} />}
      {sync && <SyncMarker sync={sync} />}
    </>
  )
}

export function LateMarker() {
  const { t } = useTranslation()

  return (
    <Badge variant="outline" className={cn(MARKER, LATE_EDGE)}>
      {t('events.markers.late')}
    </Badge>
  )
}

/** The marker shows the campaign's current name in Campaigns (ADR 0145, 0152). */
export function CampaignMarker({ name }: { name?: string | null }) {
  const { t } = useTranslation()

  if (!name) {
    return <Badge variant="outline">{t('events.markers.campaignErased')}</Badge>
  }
  return (
    <Badge variant="secondary">
      <Megaphone aria-hidden />
      {t('events.markers.campaign', { name })}
    </Badge>
  )
}

/** ADR 0146. */
export function ToAttachMarker({
  exchange,
  className,
}: {
  exchange: Partial<Pick<Exchange, 'contactToAttach'>>
  className?: string
}) {
  const { t } = useTranslation()

  if (!exchange.contactToAttach) return null
  return (
    <Badge variant="outline" className={cn(MARKER, 'border-warning', className)}>
      {t('events.markers.toAttach')}
    </Badge>
  )
}

/** While the forgotten contact's text or files may hold their personal data. */
export function ToRedactMarker() {
  const { t } = useTranslation()

  return (
    <Badge variant="outline" className={cn(MARKER, 'border-destructive text-destructive')}>
      {t('events.markers.toRedact')}
    </Badge>
  )
}

export function GmailMarker() {
  const { t } = useTranslation()

  return (
    <span role="img" aria-label={t('events.markers.importedFromGmail')} className="inline-flex shrink-0">
      <GmailLogo className="size-3" />
    </span>
  )
}

export function BookedByLinkMarker() {
  const { t } = useTranslation()

  return (
    <span
      role="img"
      aria-label={t('events.markers.bookedByLink')}
      title={t('events.markers.bookedByLink')}
      className="inline-flex shrink-0 text-muted-foreground"
    >
      <Link aria-hidden className="size-3" />
    </span>
  )
}

/** Prospecter never knows which AI (ADR 0226). */
export function AIMarker() {
  const { t } = useTranslation()

  return (
    <Badge variant="outline" title={t('events.markers.createdByAnAI')} className={MARKER}>
      {t('events.markers.ai')}
    </Badge>
  )
}
