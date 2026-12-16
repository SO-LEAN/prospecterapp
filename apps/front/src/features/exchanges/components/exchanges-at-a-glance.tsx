import { useInfiniteQuery } from '@tanstack/react-query'
import { MessageSquarePlus } from 'lucide-react'
import { useId, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/shared/ui/button'
import {
  type Exchange,
  type Interlocutor,
  organizationTimelineQuery,
  organizationUpcomingQuery,
  timelineQuery,
  upcomingQuery,
} from '../queries'
import { toHandleApart } from '../still-to-handle'
import { ExchangeLine } from './exchange-line'
import { ExchangeWith } from './exchange-with-someone'
import { useOpenTheExchange } from './opened-exchange'
import type { Chosen } from './with-the-chosen'

/** How many of the last exchanges show. */
const LAST_EXCHANGES_SHOWN = 3

/** An exchange as a glance shows it: with whom, when the timeline names them. */
type Seen = { exchange: Exchange; interlocutor?: Interlocutor }

/** What a glance reads: the exchanges to come and the past ones, once both are read. */
type Read = { upcoming: Seen[] | undefined; past: Seen[] | undefined; mayNote: boolean }

type OfAContact = { contactId: string; name: string }

/**
 * A contact's exchanges at a glance: the next one planned with them, then the past ones that nobody handled yet, then
 * their last three handled. For a contact without any exchange, it says that none is noted yet. It offers to note one
 * when the timeline carries the link. A click on an exchange opens it in its panel, over the page.
 */
export function ExchangesAtAGlance({ contactId, name }: OfAContact) {
  const upcoming = useInfiniteQuery(upcomingQuery(contactId))
  const timeline = useInfiniteQuery(timelineQuery(contactId))
  const past = timeline.data?.pages[0]

  return (
    <AtAGlance
      chosen={{ kind: 'person', id: contactId, name }}
      read={{
        upcoming: upcoming.data?.pages[0]?.items.map(alone),
        past: past?.items.map(alone),
        mayNote: past?._links.noteExchange !== undefined,
      }}
    />
  )
}

type OfAnOrganization = { organizationId: string; name: string }

/** An organization's exchanges at a glance, as a contact's, each line naming whom it was with. */
export function OrganizationExchangesAtAGlance({ organizationId, name }: OfAnOrganization) {
  const upcoming = useInfiniteQuery(organizationUpcomingQuery(organizationId))
  const timeline = useInfiniteQuery(organizationTimelineQuery(organizationId))
  const past = timeline.data?.pages[0]

  return (
    <AtAGlance
      chosen={{ kind: 'organization', id: organizationId, name }}
      read={{
        upcoming: upcoming.data?.pages[0]?.items,
        past: past?.items,
        mayNote: past?._links.noteExchange !== undefined,
      }}
    />
  )
}

const alone = (exchange: Exchange): Seen => ({ exchange })

function AtAGlance({ chosen, read: { upcoming, past, mayNote } }: { chosen: Chosen; read: Read }) {
  const { t } = useTranslation()

  if (!upcoming || !past) return null
  const next = upcoming.slice(0, 1)
  const { toHandle, handled } = toHandleApart(past, ({ exchange }) => exchange)
  const last = handled.slice(0, LAST_EXCHANGES_SHOWN)
  if (next.length === 0 && toHandle.length === 0 && last.length === 0) {
    return <NoExchangeYet chosen={chosen} mayNote={mayNote} />
  }

  return (
    <div className="space-y-4">
      <Exchanges title={t('exchanges.atAGlance.next')} seen={next} />
      <Exchanges title={t('exchanges.toHandle')} seen={toHandle} />
      <Exchanges title={t('exchanges.atAGlance.last')} seen={last} />
    </div>
  )
}

function Exchanges({ title, seen }: { title: string; seen: Seen[] }) {
  const titleId = useId()
  const open = useOpenTheExchange()

  if (seen.length === 0) return null

  return (
    <section aria-labelledby={titleId} className="space-y-1">
      <h3 id={titleId} className="text-label text-muted-foreground uppercase">
        {title}
      </h3>
      <ul>
        {seen.map(({ exchange, interlocutor }) => (
          <li key={exchange.id}>
            <ExchangeLine
              exchange={exchange}
              interlocutor={interlocutor}
              onOpen={() => open(exchange.id)}
              atAGlance
            />
          </li>
        ))}
      </ul>
    </section>
  )
}

function NoExchangeYet({ chosen, mayNote }: { chosen: Chosen; mayNote: boolean }) {
  const { t } = useTranslation()
  const [noting, setNoting] = useState(false)

  return (
    <div className="space-y-3">
      <p className="text-muted-foreground">{t('exchanges.atAGlance.none')}</p>
      {mayNote && (
        <Button variant="outline" size="sm" onClick={() => setNoting(true)}>
          <MessageSquarePlus aria-hidden /> {t('exchanges.note')}
        </Button>
      )}
      <ExchangeWith opened={noting ? { gesture: 'note', chosen } : null} onClose={() => setNoting(false)} />
    </div>
  )
}
