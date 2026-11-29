import { useInfiniteQuery } from '@tanstack/react-query'
import { MessageSquarePlus } from 'lucide-react'
import { useId, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/shared/ui/button'
import { type Exchange, timelineQuery, upcomingQuery } from '../queries'
import { ExchangeLine } from './exchange-line'
import { ExchangeWith } from './exchange-with-someone'
import { useOpenTheExchange } from './opened-exchange'

/** How many of the contact's last exchanges show. */
const LAST_EXCHANGES_SHOWN = 3

type Props = { contactId: string; name: string }

/**
 * A contact's exchanges at a glance: the next one planned with them, then their last three. For a contact without
 * any exchange, it says that none is noted yet. It offers to note one when the timeline carries the link. A click on
 * an exchange opens it in its panel, over the page.
 */
export function ExchangesAtAGlance({ contactId, name }: Props) {
  const { t } = useTranslation()
  const upcoming = useInfiniteQuery(upcomingQuery(contactId))
  const timeline = useInfiniteQuery(timelineQuery(contactId))
  const next = upcoming.data?.pages[0]?.items.slice(0, 1) ?? []
  const past = timeline.data?.pages[0]
  const last = past?.items.slice(0, LAST_EXCHANGES_SHOWN) ?? []

  if (!upcoming.data || !past) return null
  if (next.length === 0 && last.length === 0) {
    return (
      <NoExchangeYet contactId={contactId} name={name} mayNote={past._links.noteExchange !== undefined} />
    )
  }

  return (
    <div className="space-y-4">
      <Exchanges title={t('exchanges.atAGlance.next')} exchanges={next} />
      <Exchanges title={t('exchanges.atAGlance.last')} exchanges={last} />
    </div>
  )
}

function Exchanges({ title, exchanges }: { title: string; exchanges: Exchange[] }) {
  const titleId = useId()
  const open = useOpenTheExchange()

  if (exchanges.length === 0) return null

  return (
    <section aria-labelledby={titleId} className="space-y-1">
      <h3 id={titleId} className="text-label text-muted-foreground uppercase">
        {title}
      </h3>
      <ul>
        {exchanges.map((exchange) => (
          <li key={exchange.id}>
            <ExchangeLine exchange={exchange} onOpen={() => open(exchange.id)} />
          </li>
        ))}
      </ul>
    </section>
  )
}

function NoExchangeYet({ contactId, name, mayNote }: Props & { mayNote: boolean }) {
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
      <ExchangeWith
        opened={noting ? { gesture: 'note', chosen: { kind: 'person', id: contactId, name } } : null}
        onClose={() => setNoting(false)}
      />
    </div>
  )
}
