import { useSuspenseQuery } from '@tanstack/react-query'
import { useId } from 'react'
import { useTranslation } from 'react-i18next'
import {
  connectionsQuery,
  googleClientQuery,
  googleConnectionOf,
  isGoogleOffered,
  isTheGoogleClientConfigurable,
} from '../queries'
import { GoogleCalendarCard } from './google-calendar-card'
import { GoogleClientCard } from './google-client-card'

type Props = {
  /** Google did not answer the check when the page opened. The connection is shown as last seen. */
  googleUnreachable?: boolean
}

/**
 * The services that the member connects their accounts at. Google Calendar is the only one so far. The connections
 * are checked when the page opens. An administrator also sees the account's Google client, below, in a section of its own.
 */
export function ConnectorsSection({ googleUnreachable = false }: Props) {
  const { data: connections } = useSuspenseQuery(connectionsQuery())

  return (
    <div className="space-y-6">
      <GoogleCalendarCard
        connection={googleConnectionOf(connections)}
        offered={isGoogleOffered(connections)}
        unchecked={googleUnreachable}
      />
      {isTheGoogleClientConfigurable(connections) && <Administration />}
    </div>
  )
}

/** What only the account's administrator sees: its Google client. */
function Administration() {
  const { t } = useTranslation()
  const headingId = useId()

  return (
    <section aria-labelledby={headingId} className="space-y-3">
      <div className="flex flex-wrap items-baseline justify-between gap-2">
        <h2 id={headingId} className="font-semibold text-muted-foreground text-xs uppercase tracking-wide">
          {t('settings.administration.title')}
        </h2>
        <p className="text-muted-foreground text-xs">{t('settings.administration.description')}</p>
      </div>
      <GoogleClientOfTheAccount />
    </section>
  )
}

function GoogleClientOfTheAccount() {
  const { data: client } = useSuspenseQuery(googleClientQuery())

  return <GoogleClientCard client={client} />
}
