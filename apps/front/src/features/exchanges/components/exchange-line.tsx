import { Link } from '@tanstack/react-router'
import type { TFunction } from 'i18next'
import {
  ArrowDownLeft,
  ArrowUpRight,
  Building2,
  CalendarClock,
  CalendarX2,
  FileText,
  type LucideIcon,
  PhoneMissed,
  UserRound,
} from 'lucide-react'
import { Fragment, type ReactNode, useId } from 'react'
import { useTranslation } from 'react-i18next'
import { de } from '@/shared/i18n/de'
import { formatDay, formatHour, formatHours, formatMoment, formatUpcoming } from '@/shared/lib/format'
import { cn } from '@/shared/lib/utils'
import { Button } from '@/shared/ui/button'
import { CreatedByAnAIBadge } from '@/shared/ui/created-by-an-ai-badge'
import { ExchangeMarkers, type Marked } from '@/shared/ui/event/markers'
import { TypeTile } from '@/shared/ui/event/type-tile'
import { BOX_COLUMN, WHEN_COLUMN } from '@/shared/ui/line-columns'
import { SHOWN_ON_HOVER } from '@/shared/ui/shown-on-hover'
import { Tooltip, TooltipContent, TooltipTrigger } from '@/shared/ui/tooltip'
import { endOf } from '../planning'
import { directionWordsOf, type Exchange, type Interlocutor } from '../queries'
import { videoCallServiceOf } from '../video-call-link'
import { CampaignOfTheLine, campaignInTheLine } from './campaign-of-the-exchange'
import { ExchangeText, PersonalDataWarning } from './exchange-text'

type Summarized = Pick<
  Exchange,
  'channel' | 'direction' | 'occurredAt' | 'status' | 'canceller' | 'durationInMinutes'
> &
  Partial<Pick<Exchange, 'contactToAttach' | 'importedFrom' | 'createdByAnAI'>>

const STATUS_ICONS: Partial<Record<Exchange['status'], LucideIcon>> = {
  planned: CalendarClock,
  missed: PhoneMissed,
  cancelled: CalendarX2,
}

const iconOf = (exchange: Summarized) =>
  STATUS_ICONS[exchange.status] ?? (exchange.direction === 'inbound' ? ArrowDownLeft : ArrowUpRight)

export const INTERLOCUTOR_ICONS: Record<Interlocutor['kind'], LucideIcon> = {
  organization: Building2,
  person: UserRound,
}

/**
 * One exchange, the same in every timeline, read as a sentence: its type tile in its status's material, its day and
 * its hours, then its title, which says what happened and with whom, and its markers. One grey line below says the
 * rest, and the text of an exchange done reads in a tinted box, in full on a record's feed and beside an opened
 * exchange. Once its contact is forgotten, it shows what is to redact. A click on the line opens its detail. Its
 * actions, its campaign and its markers stay outside the button that opens it. Its text keeps a legible width: when the
 * line is too narrow for the text and the actions side by side, the actions go below, to the right. At a glance, in a
 * list's preview, it keeps its tile, its day and hours and its title, and its text hides behind an icon.
 */
export function ExchangeLine({
  exchange,
  interlocutor,
  organization,
  onOpen,
  actions,
  gesturesOnHover = false,
  onTheTimeline = false,
  wholeText = onTheTimeline,
  atAGlance = false,
  keepsTheBoxColumn = false,
  notice,
}: {
  exchange: Exchange
  interlocutor?: Interlocutor
  /** The name of the interlocutor's organization, when the timeline knows it. */
  organization?: string | null
  onOpen?: () => void
  /** What the line warns about in context, beside its markers: a day off. */
  notice?: ReactNode
  /** What the line offers at hand: its gestures, joining its video call. */
  actions?: ReactNode
  /** Its actions show on hover and on keyboard focus only, and always on a touch screen: a record's feed. */
  gesturesOnHover?: boolean
  /** Its tile sits on the rule of a record's feed, and hides it. */
  onTheTimeline?: boolean
  /** Its text reads in full, its line breaks kept: on a record's feed, and beside an opened exchange. */
  wholeText?: boolean
  /** A preview's line: its tile, its day and hours, and its title, nothing more. */
  atAGlance?: boolean
  /** Leaves an empty space where its neighbours show their box, so its tile lines up with theirs (« À traiter »). */
  keepsTheBoxColumn?: boolean
}) {
  const id = useId()
  const parts = { when: `${id}-when`, title: `${id}-title` }
  const cancelled = exchange.status === 'cancelled'

  return (
    <div className="group/line @container relative flex flex-wrap items-start gap-x-3 gap-y-2 rounded-row px-2 py-2 transition-colors hover:bg-accent has-[[data-opens]:focus-visible]:ring-[3px] has-[[data-opens]:focus-visible]:ring-ring/50">
      {keepsTheBoxColumn && <span aria-hidden className={BOX_COLUMN} />}
      {onTheTimeline ? (
        <OverTheRule>
          <TypeTile channel={exchange.channel} status={exchange.status} />
        </OverTheRule>
      ) : (
        <TypeTile channel={exchange.channel} status={exchange.status} />
      )}
      <When id={parts.when} exchange={exchange} />
      <div className="min-w-0 flex-1 @md:basis-56">
        <p className="flex flex-wrap items-center gap-1.5">
          <LineTitle
            id={parts.title}
            labelledBy={`${parts.when} ${parts.title}`}
            cancelled={cancelled}
            onOpen={onOpen}
          >
            <Sentence exchange={exchange} interlocutor={interlocutor} />
          </LineTitle>
          {atAGlance && exchange.text && <TextTip exchange={{ ...exchange, text: exchange.text }} />}
          {!atAGlance && (
            <span className="relative z-10 inline-flex flex-wrap items-center gap-1.5">
              <ExchangeMarkers exchange={withoutWhatItsGreyLineSays(exchange)} />
              {notice}
            </span>
          )}
        </p>
        {!atAGlance && (
          <Details exchange={exchange} interlocutor={interlocutor} organization={organization} />
        )}
        {exchange.text && !atAGlance && !readsInTheGreyLine(exchange) && (
          <ExchangeText
            text={exchange.text}
            flagged={exchange.textFlagged}
            toMakeConform={exchange.textToRedact}
            className={cn(
              'break-words',
              wholeText ? WHOLE_TEXT : 'line-clamp-2',
              isPlain(exchange) && TINTED_BOX,
            )}
          />
        )}
        {exchange.toRedact && !exchange.textToRedact && <ToMakeConform />}
      </div>
      {actions && (
        <div
          className={cn(
            'relative z-10 flex basis-full flex-wrap items-center justify-end gap-2 @md:ml-auto @md:basis-auto',
            gesturesOnHover && SHOWN_ON_HOVER,
          )}
        >
          {actions}
        </div>
      )}
    </div>
  )
}

/**
 * The tile hides the timeline's rule behind it, even a tile without a fill (missed, cancelled). It takes the line's
 * colour on hover.
 */
function OverTheRule({ children }: { children: ReactNode }) {
  return <span className="relative flex rounded-md bg-card group-hover/line:bg-accent">{children}</span>
}

/** Its channel and how it went: its direction once done, or its status. */
function titleOf(exchange: Pick<Exchange, 'channel' | 'direction' | 'status'>, t: TFunction) {
  const direction =
    exchange.status === 'done'
      ? t(`exchanges.directions.${directionWordsOf(exchange.channel)}.${exchange.direction}`)
      : t(`exchanges.statuses.${exchange.status}`)

  return t('exchanges.summary', { channel: t(`exchanges.channels.${exchange.channel}`), direction })
}

/** Its day in bold, and its hour below it. An exchange to come says when it starts and when it ends. */
function When({ id, exchange }: { id: string; exchange: Exchange }) {
  return (
    <time
      id={id}
      dateTime={exchange.occurredAt}
      className={cn(WHEN_COLUMN, 'text-sm', exchange.status === 'cancelled' && 'line-through')}
    >
      <span className="block font-semibold">{formatDay(new Date(exchange.occurredAt))}</span>{' '}
      <span className="block text-muted-foreground text-xs">{hoursOf(exchange)}</span>
    </time>
  )
}

function hoursOf({ occurredAt, status, durationInMinutes }: Exchange): string {
  return status === 'planned' && durationInMinutes
    ? formatHours(occurredAt, endOf(occurredAt, durationInMinutes))
    : formatHour(occurredAt)
}

type DetailsProps = { exchange: Exchange; interlocutor?: Interlocutor; organization?: string | null }

/**
 * The rest, on one grey line: the organization of whom it is with, who missed it or cancelled it, where it is held,
 * where it comes from, how many files are attached to it, its campaign, then the text of an exchange that is not done.
 * It ends with « … » when it is too long, as on a phone. Its title shows all of it on hover.
 */
function Details({ exchange, interlocutor, organization }: DetailsProps) {
  const { t } = useTranslation()
  const maybeSaid: (string | Detail | false | null | undefined)[] = [
    organization,
    exchange.status === 'missed' && whoMissedIt(exchange, interlocutor, t),
    exchange.canceller && t(`exchanges.cancelledBy.${exchange.canceller}`),
    exchange.place,
    exchange.link && linkOf(exchange.link, t),
    exchange.importedFrom === 'google' && t('events.markers.importedFromGmail'),
    exchange.attachmentCount > 0 && t('exchanges.attachments.count', { count: exchange.attachmentCount }),
    exchange.campaign && {
      said: campaignInTheLine(exchange.campaign, t),
      shown: <CampaignOfTheLine campaign={exchange.campaign} linked={Boolean(exchange._links.campaign)} />,
    },
    readsInTheGreyLine(exchange) && exchange.text,
  ]
  const details = maybeSaid
    .filter((detail): detail is string | Detail => Boolean(detail))
    .map((detail) => (typeof detail === 'string' ? { said: detail } : detail))

  if (details.length === 0) return null
  return (
    <p
      data-slot="line-details"
      title={details.map(({ said }) => said).join(SEPARATOR)}
      className="truncate text-muted-foreground text-sm"
    >
      {details.map(({ said, shown }, index) => (
        // biome-ignore lint/suspicious/noArrayIndexKey: the details keep their order, and none moves
        <Fragment key={index}>
          {index > 0 && SEPARATOR}
          {shown ?? said}
        </Fragment>
      ))}
    </p>
  )
}

/** A detail's words, and what shows them when they are more than text: the campaign's link. */
type Detail = { said: string; shown?: ReactNode }

const SEPARATOR = ' · '

/** « Lien Meet », « Lien Teams », « Lien Zoom », or « Lien de visio » for any other service. */
function linkOf(link: string, t: TFunction): string {
  const service = videoCallServiceOf(link)

  return service ? t('exchanges.line.link', { service }) : t('exchanges.line.anyLink')
}

/**
 * « Pauline Martin n’a pas répondu » to a call or a message, « … n’est pas venu » to a meeting or a video call. The
 * contact's card names no one: « Le contact n’a pas répondu ».
 */
function whoMissedIt(
  exchange: Pick<Exchange, 'channel'>,
  interlocutor: Interlocutor | undefined,
  t: TFunction,
) {
  const who = interlocutor ? nameOf(interlocutor, t) : t('exchanges.line.theContact')

  return directionWordsOf(exchange.channel) === 'encounter'
    ? t('exchanges.line.didNotCome', { who })
    : t('exchanges.line.noAnswer', { who })
}

/**
 * The text of an exchange that is not done, its agenda, reads in the grey line, unless it keeps the yellow ground of
 * what may hold personal data.
 */
const readsInTheGreyLine = (exchange: Pick<Exchange, 'status' | 'textFlagged' | 'textToRedact'>) =>
  exchange.status !== 'done' && isPlain(exchange)

/** Its text needs no yellow ground: it holds no personal data to warn about. */
const isPlain = (exchange: Pick<Exchange, 'textFlagged' | 'textToRedact'>) =>
  !exchange.textFlagged && !exchange.textToRedact

/** A record's feed reads what was said in full, line breaks kept; the other lists keep two lines. */
const WHOLE_TEXT = 'whitespace-pre-wrap'

/** What was said in an exchange done reads in a box tinted like the page. */
const TINTED_BOX = 'mt-1 rounded-md bg-muted px-3 py-2 text-sm'

type SentenceProps = { exchange: Exchange; interlocutor?: Interlocutor }

/**
 * What happened, and with whom: « Appel émis avec Pauline Martin », « E-mail reçu d’Anaïs Andre ». A meeting or a video
 * call says only its channel: « Rendez-vous avec Pauline Martin ». A missed one says it was missed, and leaves whom to
 * the line below it: « Appel émis, manqué ».
 */
function Sentence({ exchange, interlocutor }: SentenceProps) {
  const { t } = useTranslation()
  const what = whatOf(exchange, t)

  if (exchange.status === 'missed') return t('exchanges.line.missed', { what })
  if (!interlocutor) return what

  const name = nameOf(interlocutor, t)
  return (
    <>
      {what} {prepositionBefore(name, exchange, t)}
      <Name name={name} removed={interlocutor.presence === 'removed'} />
    </>
  )
}

/** The interlocutor's name, struck through once the contact has left the organization. */
function Name({ name, removed }: { name: string; removed: boolean }) {
  const { t } = useTranslation()

  if (!removed) return name
  return (
    <>
      <span className="line-through">{name}</span>
      <span className="sr-only"> {t('exchanges.removedContact')}</span>
    </>
  )
}

function whatOf(exchange: Pick<Exchange, 'channel' | 'direction' | 'status'>, t: TFunction): string {
  const channel = t(`exchanges.channels.${exchange.channel}`)
  const words = directionWordsOf(exchange.channel)

  if (words === 'encounter' || !happened(exchange)) return channel
  return t('exchanges.line.what', {
    channel,
    direction: t(`exchanges.line.directions.${words}.${exchange.direction}`),
  })
}

/** Whether it took place, done or missed, rather than still to come or called off. */
const happened = (exchange: Pick<Exchange, 'status'>) =>
  exchange.status === 'done' || exchange.status === 'missed'

/**
 * « avec » after a call made, an encounter or what did not happen yet, « à » after a message sent, « de » after what was
 * received, elided before a vowel: « d’Anaïs ».
 */
function prepositionBefore(
  name: string,
  exchange: Pick<Exchange, 'channel' | 'direction' | 'status'>,
  t: TFunction,
): string {
  const words = directionWordsOf(exchange.channel)

  if (words === 'encounter' || !happened(exchange)) return `${t('exchanges.line.with')} `
  if (exchange.direction === 'inbound') return withoutTheName(de(name), name)
  return words === 'message' ? `${t('exchanges.line.to')} ` : `${t('exchanges.line.with')} `
}

const withoutTheName = (phrase: string, name: string) => phrase.slice(0, phrase.length - name.length)

/** The line's campaign shows apart, as a link to the campaign when the API gives it. */
const withoutItsCampaign = <Line extends Marked>(exchange: Line) => ({ ...exchange, campaign: null })

/** The line's grey line says where it was imported from. */
const withoutWhatItsGreyLineSays = (exchange: Exchange) => ({
  ...withoutItsCampaign(exchange),
  importedFrom: null,
})

/** The detail shows its campaign below its title, and its AI badge beside it, with a name for screen readers. */
const withoutWhatTheDetailShowsApart = (exchange: Marked) => ({
  ...withoutItsCampaign(exchange),
  createdByAnAI: false,
})

type TitleProps = {
  id: string
  /** The parts of the line that name the button: its moment, its title and who it is with. */
  labelledBy: string
  cancelled: boolean
  onOpen?: () => void
  children: ReactNode
}

/** The line's title. When the line opens a detail, it is the button that covers the whole line. */
function LineTitle({ id, labelledBy, cancelled, onOpen, children }: TitleProps) {
  const className = cn('font-medium', cancelled && 'text-muted-foreground line-through')

  if (!onOpen) {
    return (
      <span id={id} data-slot="line-title" className={className}>
        {children}
      </span>
    )
  }
  return (
    <button
      type="button"
      data-opens
      aria-labelledby={labelledBy}
      onClick={onOpen}
      className={cn(className, "text-left outline-none after:absolute after:inset-0 after:content-['']")}
    >
      <span id={id} data-slot="line-title">
        {children}
      </span>
    </button>
  )
}

/** The interlocutor's name. It reads « Contact effacé » once the contact is forgotten. */
const nameOf = (interlocutor: Interlocutor, t: TFunction) =>
  (interlocutor.presence === 'forgotten' ? null : interlocutor.name) ?? t('exchanges.unknownPerson')

/**
 * Who communicated, when known, with a link to their card when given. Then the exchange's type tile, its channel and
 * direction, or what became of it (missed, or cancelled and struck through, with who cancelled it when known), its
 * markers, and when. Then the content given as its children. A planned exchange shows how soon it comes and how long
 * it lasts. Its campaign shows apart, below it.
 */
export function ExchangeSummary({
  exchange,
  interlocutor,
  linkedToTheCard = false,
  children,
}: {
  exchange: Summarized & Marked
  interlocutor?: Interlocutor
  linkedToTheCard?: boolean
  children?: ReactNode
}) {
  const { t } = useTranslation()
  const planned = exchange.status === 'planned'
  const cancelled = exchange.status === 'cancelled'
  const StatusIcon = iconOf(exchange)

  return (
    <div className="flex items-start gap-3">
      <TypeTile channel={exchange.channel} direction={exchange.direction} />
      <div className="min-w-0 flex-1">
        {interlocutor && <InterlocutorName interlocutor={interlocutor} linkedToTheCard={linkedToTheCard} />}
        <p
          className={cn(
            'flex items-center gap-1.5 font-medium',
            cancelled && 'text-muted-foreground line-through',
          )}
        >
          {titleOf(exchange, t)}
          <StatusIcon
            aria-hidden
            className={
              exchange.status === 'missed' ? 'size-4 text-destructive' : 'size-4 text-muted-foreground'
            }
          />
          {exchange.createdByAnAI && <CreatedByAnAIBadge />}
          <ExchangeMarkers exchange={withoutWhatTheDetailShowsApart(exchange)} />
        </p>
        {exchange.canceller && (
          <p className="text-muted-foreground text-xs">{t(`exchanges.cancelledBy.${exchange.canceller}`)}</p>
        )}
        <p className="text-muted-foreground text-xs">
          {planned ? (
            <time dateTime={exchange.occurredAt}>
              {t('exchanges.lasting', {
                moment: formatUpcoming(exchange.occurredAt),
                duration: formatDuration(exchange.durationInMinutes ?? 0, t),
              })}
            </time>
          ) : (
            <time dateTime={exchange.occurredAt} className={cn(cancelled && 'line-through')}>
              {formatMoment(exchange.occurredAt)}
            </time>
          )}
        </p>
        {children}
      </div>
    </div>
  )
}

const MINUTES_IN_AN_HOUR = 60

/** "30 min", "1 h", "1 h 30". */
export function formatDuration(minutes: number, t: TFunction): string {
  const hours = Math.floor(minutes / MINUTES_IN_AN_HOUR)
  const rest = minutes % MINUTES_IN_AN_HOUR

  if (hours === 0) {
    return t('exchanges.minutes', { count: minutes })
  }
  return rest === 0
    ? t('exchanges.hours', { hours })
    : t('exchanges.hoursAndMinutes', { hours, minutes: String(rest).padStart(2, '0') })
}

/** The interlocutor's name, struck through once the contact has left the organization. It reads "Contact effacé" once the contact is forgotten. */
function InterlocutorName({
  interlocutor,
  linkedToTheCard,
}: {
  interlocutor: Interlocutor
  linkedToTheCard: boolean
}) {
  const { t } = useTranslation()
  const Icon = INTERLOCUTOR_ICONS[interlocutor.kind]
  const removed = interlocutor.presence === 'removed'
  const name = nameOf(interlocutor, t)
  const className = cn('truncate', removed && 'text-muted-foreground line-through')

  return (
    <p className="flex min-w-0 items-center gap-1.5 font-semibold">
      <Icon aria-hidden className="size-4 shrink-0 text-muted-foreground" />
      <span className="sr-only">{t(`exchanges.interlocutors.${interlocutor.kind}`)}</span>
      {linkedToTheCard ? (
        <CardLink interlocutor={interlocutor} className={cn(className, 'hover:underline')}>
          {name}
        </CardLink>
      ) : (
        <span className={className}>{name}</span>
      )}
      {removed && <span className="sr-only">{t('exchanges.removedContact')}</span>}
    </p>
  )
}

type CardLinkProps = { interlocutor: Interlocutor; className: string; children: ReactNode }

function CardLink({ interlocutor, className, children }: CardLinkProps) {
  return interlocutor.kind === 'person' ? (
    <Link to="/contacts/$contactId" params={{ contactId: interlocutor.id }} className={className}>
      {children}
    </Link>
  ) : (
    <Link
      to="/organizations/$organizationId"
      params={{ organizationId: interlocutor.id }}
      className={className}
    >
      {children}
    </Link>
  )
}

/** At a glance, what was said hides behind a small icon, whose hover or focus shows it in a tooltip. */
function TextTip({
  exchange,
}: {
  exchange: Pick<Exchange, 'textFlagged' | 'textToRedact'> & { text: string }
}) {
  const { t } = useTranslation()
  const warning = warningOf(exchange, t)

  return (
    <Tooltip>
      <TooltipTrigger asChild>
        <Button
          variant="ghost"
          size="icon-xs"
          aria-label={t('exchanges.atAGlance.text')}
          className="relative z-10 text-muted-foreground"
        >
          <FileText aria-hidden />
        </Button>
      </TooltipTrigger>
      <TooltipContent className="max-w-xs whitespace-pre-wrap text-left">
        {warning && <p className="font-medium">{warning}</p>}
        <p>{exchange.text}</p>
      </TooltipContent>
    </Tooltip>
  )
}

/** What the reader should know about a text before reading it: it is still to redact, or it may hold personal data. */
function warningOf(exchange: Pick<Exchange, 'textFlagged' | 'textToRedact'>, t: TFunction) {
  if (exchange.textToRedact) return t('exchanges.toMakeConform')
  return exchange.textFlagged ? t('exchanges.mayHoldPersonalData') : null
}

/** The exchange's files are still to redact, while its text is redacted or empty. */
function ToMakeConform() {
  const { t } = useTranslation()

  return <PersonalDataWarning warning={t('exchanges.toMakeConform')} />
}
