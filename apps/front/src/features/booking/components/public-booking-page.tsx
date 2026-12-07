import { useQuery } from '@tanstack/react-query'
import { ChevronLeft, ChevronRight, Clock } from 'lucide-react'
import { Fragment, type ReactNode, useId, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { BrandMark } from '@/app/layout/brand'
import { CardPage } from '@/app/layout/card-page'
import type { components } from '@/shared/api/schema'
import { useMatchesMedia } from '@/shared/hooks/use-matches-media'
import {
  formatCalendarDay,
  formatFullMoment,
  formatHour,
  formatMoment,
  formatRange,
  initials,
  minutesOnTheClock,
} from '@/shared/lib/format'
import { readerTimeZone } from '@/shared/lib/time-zone'
import { cn } from '@/shared/lib/utils'
import { AccountLogo } from '@/shared/ui/account-logo'
import { Avatar, AvatarFallback, AvatarImage } from '@/shared/ui/avatar'
import { Button } from '@/shared/ui/button'
import { CHANNEL_ICONS } from '@/shared/ui/event/channel'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageSkeleton } from '@/shared/ui/page-skeleton'
import { publicBookingPageQuery } from '../queries'
import { cityOf, endOf, type Row, rowsOf } from '../slots'
import { BookingForm, type BookingOutcome } from './booking-form'

type PublicPage = components['schemas']['PublicBookingPageResource']
type Host = NonNullable<PublicPage['host']>
type Channel = PublicPage['channels'][number]
type Day = PublicPage['days'][number]
type Slot = Day['slots'][number]

type Props = { code: string }

/** From 640 px (`sm`), the row of days holds a week. A phone's row holds three days, each wide enough for its slots. */
const A_WIDE_SCREEN = '(min-width: 40rem)'
const DAYS_ON_A_WIDE_SCREEN = 7
const DAYS_ON_A_PHONE = 3

/**
 * Half a slot's height between two hours that do not touch, the column's gap of 0.5rem included: 1rem beside a slot
 * 2rem high, and 1.375rem beside a phone's slot 2.75rem high.
 */
const GAP_BETWEEN_HOURS = 'h-2 max-md:h-3.5'

/** An empty cell is as tall as a slot: 2rem, and 2.75rem below 48rem, where every button is a thumb's target (`styles.css`). */
const AS_TALL_AS_A_SLOT = 'h-8 max-md:h-11'

/**
 * The page that a public link leads to, read without signing in (ADR 0153, 0256): who the booker meets, the offered
 * channels, then the next 14 days' slots, free or taken, on the visitor's clock. A page that offers nothing says nothing else.
 */
export function PublicBookingPage({ code }: Props) {
  const { t } = useTranslation()
  const page = useQuery({ ...publicBookingPageQuery(code), retry: false })

  if (page.isPending) {
    return <PageSkeleton />
  }
  if (page.isError) {
    return <ErrorState error={page.error} reset={() => void page.refetch()} />
  }
  if (!page.data.open || !page.data.host || !page.data.timeZone || !page.data.slotMinutes) {
    return <CardPage title={t('booking.public.title')} description={t('booking.public.noSlot')} />
  }

  return (
    <OpenPage
      code={code}
      onSlotTaken={() => void page.refetch()}
      host={page.data.host}
      channels={page.data.channels}
      hostTimeZone={page.data.timeZone}
      days={page.data.days}
      slotMinutes={page.data.slotMinutes}
    />
  )
}

type OpenPageProps = {
  code: string
  onSlotTaken: () => void
  host: Host
  channels: Channel[]
  hostTimeZone: string
  days: Day[]
  slotMinutes: number
}

/**
 * The booker chooses a channel, then a slot, then says who they are. Once the booking succeeds, the form gives way to
 * the next step. A slot taken in the meantime sends the booker back to the slots, which the page reads again.
 */
function OpenPage({ code, onSlotTaken, host, channels, hostTimeZone, days, slotMinutes }: OpenPageProps) {
  const { t } = useTranslation()
  const [channel, setChannel] = useState(channels.length === 1 ? channels[0] : undefined)
  const [slot, setSlot] = useState<string>()
  const [outcome, setOutcome] = useState<BookingOutcome>()
  const visitorTimeZone = readerTimeZone()
  const whenId = useId()

  const done = (ended: BookingOutcome) => {
    setOutcome(ended)
    if (ended.kind === 'slotTaken') {
      setSlot(undefined)
      onSlotTaken()
    }
  }

  if (outcome?.kind === 'booked' && channel) {
    return <Booked host={host} channel={channel} email={outcome.email} phone={outcome.phone} />
  }
  if (outcome?.kind === 'alreadyBooked') {
    return (
      <CardPage
        title={t('booking.public.title')}
        description={t('booking.public.alreadyBooked', {
          moment: formatMoment(outcome.appointment, new Date(), visitorTimeZone),
          host: host.firstName ?? '',
        })}
      />
    )
  }

  return (
    <main className="min-h-dvh bg-background px-4 py-6 sm:px-6 sm:py-10">
      <div className="mx-auto grid w-full max-w-5xl grid-cols-1 overflow-hidden rounded-card border bg-card shadow-rest lg:grid-cols-[17rem_minmax(0,1fr)]">
        <HostPanel host={host} slotMinutes={slotMinutes} />
        <div className="grid content-start gap-6 p-5 sm:p-6">
          <ChannelChoice channels={channels} chosen={channel} onChoose={setChannel} />
          <fieldset aria-labelledby={whenId} className="grid gap-3">
            <h2 id={whenId} className="font-semibold text-sm">
              {t('booking.public.when')}
            </h2>
            <DaysOfTheRow
              days={days}
              slotMinutes={slotMinutes}
              timeZone={visitorTimeZone}
              choosable={channel !== undefined}
              chosen={slot}
              onChoose={setSlot}
            >
              <ClockOfTheSlots visitorTimeZone={visitorTimeZone} hostTimeZone={hostTimeZone} />
            </DaysOfTheRow>
          </fieldset>
          {outcome?.kind === 'slotTaken' && !slot && (
            <p role="alert" className="font-medium text-destructive text-sm">
              {t('refusals.slotNotFree')}
            </p>
          )}
          {channel && slot && (
            <BookingForm
              key={`${channel}${slot}`}
              code={code}
              channel={channel}
              slot={slot}
              recap={t('booking.public.recap', {
                channel: t(`booking.channels.${channel}`),
                range: formatRange(slot, endOf(slot, slotMinutes), new Date(), visitorTimeZone),
              })}
              onDone={done}
            />
          )}
        </div>
      </div>
      <PoweredByProspecter className="mt-6" />
    </main>
  )
}

type BookedProps = { host: Host; channel: Channel; email: string; phone: string }

function Booked({ host, channel, email, phone }: BookedProps) {
  const { t } = useTranslation()

  return (
    <CardPage
      title={t('booking.public.booked.title')}
      description={t('booking.public.booked.invitation', { email })}
      brand={host.organizationLogo ? <AccountLogo logoUrl={host.organizationLogo.mediumUrl} /> : undefined}
      foot={<PoweredByProspecter />}
    >
      <p className="text-sm">
        {channel === 'call'
          ? t('booking.public.booked.call', { host: host.firstName ?? '', phone })
          : t('booking.public.booked.videoCall')}
      </p>
    </CardPage>
  )
}

/**
 * Whom the booker meets, on the ink panel: the host's company logo, or Prospecter's brand while the company has none,
 * then the host's photo, name and organization, then what to do.
 */
function HostPanel({ host, slotMinutes }: { host: Host; slotMinutes: number }) {
  const { t } = useTranslation()
  const name = [host.firstName, host.lastName].filter(Boolean).join(' ')

  return (
    <header className="grid content-start gap-5 bg-sidebar p-6 text-sidebar-foreground">
      {host.organizationLogo ? (
        <AccountLogo logoUrl={host.organizationLogo.mediumUrl} className="justify-self-start" />
      ) : (
        <BrandMark className="justify-self-start" />
      )}
      <Avatar className="size-14">
        {host.picture && <AvatarImage src={host.picture.mediumUrl} alt="" />}
        <AvatarFallback className="bg-gold-soft font-semibold text-gold-foreground dark:text-gold">
          {initials(name)}
        </AvatarFallback>
      </Avatar>
      <div className="grid gap-1">
        <h1 className="font-display text-title">{name}</h1>
        {host.organization && (
          <p className="text-label text-sidebar-muted-foreground uppercase">{host.organization}</p>
        )}
      </div>
      <p className="text-sidebar-muted-foreground">
        {t('booking.public.introduction', { minutes: slotMinutes })}
      </p>
    </header>
  )
}

/** Credits Prospecter discreetly at the page's foot, whether the page's top shows the host's company logo or not. */
function PoweredByProspecter({ className }: { className?: string }) {
  const { t } = useTranslation()

  return (
    <footer
      className={cn('flex items-center justify-center gap-1.5 text-muted-foreground text-xs', className)}
    >
      <BrandMark className="size-4" />
      <span>{t('booking.public.poweredBy')}</span>
    </footer>
  )
}

type ChannelChoiceProps = {
  channels: Channel[]
  chosen?: Channel
  onChoose: (channel: Channel) => void
}

/** The channels its host offers, and only those, each with its icon. */
function ChannelChoice({ channels, chosen, onChoose }: ChannelChoiceProps) {
  const { t } = useTranslation()

  return (
    <fieldset className="grid gap-2">
      <legend className="mb-2 font-semibold text-sm">{t('booking.public.channel')}</legend>
      <div className="flex flex-wrap gap-2">
        {channels.map((offered) => {
          const Icon = CHANNEL_ICONS[offered]
          return (
            <label
              key={offered}
              className="flex items-center gap-2 rounded-button border px-3 py-1.5 font-medium text-sm transition-colors duration-120 ease-standard hover:bg-accent has-checked:border-primary has-checked:bg-primary has-checked:text-primary-foreground has-focus-visible:ring-[3px] has-focus-visible:ring-ring/50"
            >
              <input
                type="radio"
                name="channel"
                value={offered}
                className="sr-only"
                checked={chosen === offered}
                onChange={() => onChoose(offered)}
              />
              <Icon className="size-4" aria-hidden />
              {t(`booking.channels.${offered}`)}
            </label>
          )
        })}
      </div>
    </fieldset>
  )
}

type ClockProps = { visitorTimeZone: string; hostTimeZone: string }

/** The clock the slots are written on: the host's, or the visitor's when it differs. */
function ClockOfTheSlots({ visitorTimeZone, hostTimeZone }: ClockProps) {
  const { t } = useTranslation()

  return visitorTimeZone === hostTimeZone
    ? t('booking.public.hoursOf', { city: cityOf(hostTimeZone), timeZone: hostTimeZone })
    : t('booking.public.hoursConverted', {
        city: cityOf(visitorTimeZone),
        timeZone: visitorTimeZone,
        hostCity: cityOf(hostTimeZone),
      })
}

type DaysProps = {
  days: Day[]
  slotMinutes: number
  timeZone: string
  choosable: boolean
  chosen?: string
  onChoose: (moment: string) => void
  children: ReactNode
}

/**
 * The days offered, one row at a time: a week on a wide screen, three days on a phone. The arrows beside the slots'
 * clock go from one row to the next, and stop at the first and the last days.
 */
function DaysOfTheRow({ days, slotMinutes, children, ...slots }: DaysProps) {
  const { t } = useTranslation()
  const [first, setFirst] = useState(0)
  const daysInARow = useMatchesMedia(A_WIDE_SCREEN) ? DAYS_ON_A_WIDE_SCREEN : DAYS_ON_A_PHONE
  const next = first + daysInARow
  const shown = days.slice(first, next)
  const rows = rowsOf(shown, slotMinutes, slots.timeZone)

  return (
    <>
      <div className="flex items-center justify-between gap-4">
        <p className="flex items-center gap-1.5 text-muted-foreground text-xs">
          <Clock className="size-3.5 shrink-0" aria-hidden />
          {children}
        </p>
        <div className="flex shrink-0 gap-1">
          <Button
            type="button"
            variant="outline"
            size="icon-sm"
            aria-label={t('booking.public.previousDays')}
            disabled={first === 0}
            onClick={() => setFirst(Math.max(0, first - daysInARow))}
          >
            <ChevronLeft aria-hidden />
          </Button>
          <Button
            type="button"
            variant="outline"
            size="icon-sm"
            aria-label={t('booking.public.nextDays')}
            disabled={next >= days.length}
            onClick={() => setFirst(next)}
          >
            <ChevronRight aria-hidden />
          </Button>
        </div>
      </div>
      <div className="grid grid-cols-3 gap-x-2 sm:grid-cols-7">
        {shown.map((day) => (
          <DayOfSlots key={day.day} day={day} rows={rows} {...slots} />
        ))}
      </div>
    </>
  )
}

type DayProps = {
  day: Day
  rows: Row[]
  timeZone: string
  choosable: boolean
  chosen?: string
  onChoose: (moment: string) => void
}

/** A day's column: one cell per row of the days shown, its slot at that hour or an empty cell. */
function DayOfSlots({ day, rows, ...cells }: DayProps) {
  const { t } = useTranslation()
  const label = formatCalendarDay(day.day)
  const empty = day.slots.length === 0

  return (
    <fieldset aria-label={label} className={cn('grid content-start gap-2', empty && 'text-muted-foreground')}>
      <legend className="float-left mb-1 font-semibold text-xs">{label}</legend>
      {empty ? (
        <span className="text-xs">{t('booking.public.noSlotThatDay')}</span>
      ) : (
        rows.map((row) => (
          <Fragment key={row.minutes}>
            {row.afterAGap && <span data-cell="gap" aria-hidden className={GAP_BETWEEN_HOURS} />}
            <CellOfTheRow
              slot={day.slots.find((slot) => minutesOnTheClock(slot.start, cells.timeZone) === row.minutes)}
              {...cells}
            />
          </Fragment>
        ))
      )}
    </fieldset>
  )
}

type CellProps = Omit<DayProps, 'day' | 'rows'> & { slot?: Slot }

/** A day's cell on a row: its slot at that hour, free or taken, or nothing, as tall as a slot. */
function CellOfTheRow({ slot, timeZone, choosable, chosen, onChoose }: CellProps) {
  if (!slot) {
    return <span data-cell="empty" aria-hidden className={AS_TALL_AS_A_SLOT} />
  }
  if (slot.taken) {
    return <TakenSlot start={slot.start} timeZone={timeZone} />
  }

  return (
    <Button
      type="button"
      size="sm"
      variant={chosen === slot.start ? 'default' : 'outline'}
      aria-label={formatFullMoment(slot.start, timeZone)}
      aria-pressed={chosen === slot.start}
      disabled={!choosable}
      onClick={() => onChoose(slot.start)}
    >
      {formatHour(slot.start, timeZone)}
    </Button>
  )
}

/** A slot when the host is busy: in its place, struck through, and never chosen. It does not say why it is taken. */
function TakenSlot({ start, timeZone }: { start: string; timeZone: string }) {
  const { t } = useTranslation()

  return (
    <Button
      type="button"
      size="sm"
      variant="ghost"
      aria-label={t('booking.public.takenSlot', { moment: formatFullMoment(start, timeZone) })}
      disabled
      className="bg-muted text-muted-foreground line-through disabled:opacity-100"
    >
      {formatHour(start, timeZone)}
    </Button>
  )
}
