import { Link } from '@tanstack/react-router'
import { Link2, UserRound } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { formatDay, formatHour } from '@/shared/lib/format'
import { cn } from '@/shared/lib/utils'
import { Button } from '@/shared/ui/button'
import { GESTURES_COLUMN, LINE_COLUMNS, TITLE_COLUMN, WHEN_COLUMN } from '@/shared/ui/line-columns'
import { KeyOfTheLine } from '@/shared/ui/line-keys'
import { daysBeforeErasure, type Urgency, urgencyOf } from '../erasure'
import { type ContactToAttach, nameOf } from '../queries'
import { AttachDialog } from './attach-dialog'

const URGENCY_LOOKS: Record<Urgency, string> = {
  later: 'border bg-muted text-muted-foreground',
  soon: 'text-warning-foreground bg-warning/20',
  imminent: 'text-destructive bg-destructive/10',
}

/** The line takes an exchange's columns, so that it lines up with the exchanges in « À traiter ». */
export function ContactToAttachLine({ contact }: { contact: ContactToAttach }) {
  const { t } = useTranslation()
  const [attaching, setAttaching] = useState(false)
  const days = daysBeforeErasure(contact.erasableFrom, new Date())
  const urgency = urgencyOf(days)

  return (
    <div className={LINE_COLUMNS}>
      <span
        aria-hidden
        data-slot="line-avatar"
        className="flex size-8 shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground"
      >
        <UserRound className="size-4" />
      </span>
      <LastMeeting at={contact.lastMeetingAt} />
      <div className={TITLE_COLUMN}>
        <Link
          to="/contacts/$contactId"
          params={{ contactId: contact.id }}
          data-slot="line-title"
          className="block truncate font-medium hover:underline"
        >
          {nameOf(contact)}
        </Link>
        {contact.email && (
          <p data-slot="line-details" className="truncate text-muted-foreground text-xs">
            {contact.email}
          </p>
        )}
      </div>
      <div data-slot="line-gestures" className={GESTURES_COLUMN}>
        <span
          data-urgency={urgency}
          title={t('toAttach.erasedIn', { count: days })}
          className={cn(
            'min-w-18 shrink-0 rounded-md px-1.5 py-0.5 text-center font-medium text-xs tabular-nums',
            URGENCY_LOOKS[urgency],
          )}
        >
          <span aria-hidden>{t('toAttach.daysLeft', { count: days })}</span>
          <span className="sr-only">{t('toAttach.erasedIn', { count: days })}</span>
        </span>
        {contact._links.proposedOrganization && (
          <KeyOfTheLine shortcut="T" label={t('toAttach.attach')}>
            <Button variant="outline" size="sm" className="h-11 sm:h-8" onClick={() => setAttaching(true)}>
              <Link2 aria-hidden className="max-sm:hidden" /> {t('toAttach.attach')}
            </Button>
          </KeyOfTheLine>
        )}
      </div>
      <AttachDialog
        contactId={contact.id}
        name={nameOf(contact)}
        email={contact.email ?? null}
        open={attaching}
        onClose={() => setAttaching(false)}
      />
    </div>
  )
}

function LastMeeting({ at }: { at: string }) {
  return (
    <time dateTime={at} className={cn(WHEN_COLUMN, 'text-sm')}>
      <span className="block font-semibold">{formatDay(new Date(at))}</span>{' '}
      <span className="block text-muted-foreground text-xs">{formatHour(at)}</span>
    </time>
  )
}
