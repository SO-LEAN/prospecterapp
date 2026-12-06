import { useSuspenseQuery } from '@tanstack/react-query'
import {
  type ComponentProps,
  type ReactNode,
  type RefObject,
  useContext,
  useEffect,
  useRef,
  useState,
} from 'react'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { KeysCardContext, useActiveCard } from '@/shared/hooks/use-active-card'
import { cn } from '@/shared/lib/utils'
import { Badge } from '@/shared/ui/badge'
import { Button } from '@/shared/ui/button'
import { Card, CardAction, CardContent, CardHeader, CardTitle } from '@/shared/ui/card'
import { CardWithKeys, KeysReminder } from '@/shared/ui/card-with-keys'
import { LineWithKeys } from '@/shared/ui/line-keys'
import type { StartWith } from '../../components/exchange-detail'
import { ExchangeGestures } from '../../components/exchange-gestures'
import { ExchangeLine } from '../../components/exchange-line'
import { useOpenTheExchange } from '../../components/opened-exchange'
import { useActiveLine } from '../active-line'
import { useQueueKeys } from '../keys'
import {
  type ContactsToAttach,
  countOf,
  type ExchangeToProcess,
  exchangesToProcessQuery,
  type ToDoToProcess,
} from '../queries'
import { type QueueLine, queueOf } from '../queue'

/**
 * A to-do's line, ticked off in place, which says since when it waits. The page that composes the to-dos gives it,
 * because a feature never imports another.
 */
export type ToDoLineOf = (toDo: ToDoToProcess, onTickedOff: () => void) => ReactNode

type Props = {
  toDoLine: ToDoLineOf
  /** A contact I hold to attach, on its line. The page that composes the contacts to attach gives it (ADR 0146). */
  contactToAttachLine: (contact: ContactsToAttach[number]) => ReactNode
  /** What lets me note a to-do once nothing is left to process. The page that composes the to-dos gives it. */
  addAToDo: ReactNode
}

/**
 * On « Aujourd’hui », one queue of what I have to process: the exchanges I planned whose end
 * has passed and that I have not handled yet, my to-dos due today and the late ones, then the contacts I hold to
 * attach. I mark each exchange done from its report, or missed or cancelled at once, which its toast can take back. I
 * can also move it. I tick each to-do off in place. An exchange's panel outlives the card, so I can plan what follows
 * its report once the last exchange is done. J and K move from line to line, and each gesture's key acts on the
 * active line. Once nothing is left, the card stays in its place: it says so and offers to note a to-do.
 */
export function ExchangesToProcessCard({ toDoLine, contactToAttachLine, addAToDo }: Props) {
  const { data: toProcess } = useSuspenseQuery(exchangesToProcessQuery())
  const openTheExchange = useOpenTheExchange()
  const processed = useEverythingProcessedTold(countOf(toProcess) === 0)
  const queue = queueOf(toProcess)

  const open = ({ exchange }: ExchangeToProcess, startWith?: StartWith) => {
    processed.started()
    openTheExchange(exchange.id, startWith)
  }

  if (queue.length === 0) return <NothingToProcessCard addAToDo={addAToDo} />

  return (
    <CardWithKeys opensActive className="border-warning">
      <Queue
        queue={queue}
        toDoLine={toDoLine}
        contactToAttachLine={contactToAttachLine}
        onOpen={open}
        onStarted={processed.started}
      />
    </CardWithKeys>
  )
}

type QueueProps = Pick<Props, 'toDoLine' | 'contactToAttachLine'> & {
  queue: QueueLine[]
  onOpen: (item: ExchangeToProcess, startWith?: StartWith) => void
  /** Tells that I started processing what the card shows. */
  onStarted: () => void
}

/**
 * The card's header and its lines, which the keys drive. They sit in the card with keys, so that its keys act only
 * while it is the page's active card.
 */
function Queue({ queue, toDoLine, contactToAttachLine, onOpen, onStarted }: QueueProps) {
  const { t } = useTranslation()
  const leaving = useLeavingLines()
  const isPresent = (line: QueueLine) => !leaving.has(line.key)
  const left = queue.filter(isPresent).length
  const [unfolded, setUnfolded] = useState(false)
  const shown = unfolded ? queue : mostUrgentOf(queue, isPresent)
  const list = useRef<HTMLUListElement>(null)
  const { active, choose } = useKeysOnTheQueue(shown.filter(isPresent), list)
  const designating = useLinesDesignated(choose)
  const { isActive: isTheActiveCard } = useActiveCard(useContext(KeysCardContext))

  const lineOf = (line: QueueLine) => {
    const isActive = line.key === active
    const item = {
      active: isActive,
      answering: isActive && isTheActiveCard,
      designating: designating(line.key),
    }
    if (line.kind === 'toDo')
      return (
        <QueueItem key={line.key} {...item}>
          {toDoLine(line.toDo, onStarted)}
        </QueueItem>
      )
    if (line.kind === 'contactToAttach')
      return (
        <QueueItem key={line.key} {...item}>
          {contactToAttachLine(line.contact)}
        </QueueItem>
      )
    return (
      <ExchangeToProcessLine
        key={line.key}
        {...item}
        item={line.item}
        leaving={leaving.has(line.key)}
        onOpen={(startWith) => onOpen(line.item, startWith)}
        onLeave={() => {
          onStarted()
          return leaving.add(line.key)
        }}
      />
    )
  }

  return (
    <>
      <CardHeader>
        <CardTitle className="flex items-center gap-2">
          {t('toProcess.title')}
          <Badge className="bg-warning px-1.5 text-foreground tabular-nums">
            <span aria-hidden>{left}</span>
            <span className="sr-only">{t('toProcess.count', { count: left })}</span>
          </Badge>
        </CardTitle>
        <CardAction>
          <KeysReminder />
        </CardAction>
      </CardHeader>
      <CardContent>
        <ul ref={list} aria-label={t('toProcess.title')} className={cn('divide-y', ONE_ROW_PER_LINE)}>
          {shown.map(lineOf)}
        </ul>
        {left > MOST_URGENT && (
          <Button variant="ghost" size="sm" className="mt-2" onClick={() => setUnfolded((was) => !was)}>
            {unfolded ? t('toProcess.fold') : t('toProcess.seeAll', { count: left })}
          </Button>
        )}
      </CardContent>
    </>
  )
}

/** « À traiter » once everything is processed, calm: no count and no warning edge. */
function NothingToProcessCard({ addAToDo }: { addAToDo: ReactNode }) {
  const { t } = useTranslation()

  return (
    <Card>
      <CardHeader>
        <CardTitle>{t('toProcess.title')}</CardTitle>
      </CardHeader>
      <CardContent className="flex flex-wrap items-center justify-between gap-3">
        <p className="text-muted-foreground text-sm">{t('toProcess.nothingLeft')}</p>
        {addAToDo}
      </CardContent>
    </Card>
  )
}

/** How many lines « À traiter » shows, so that its height stays the same however much is left. */
const MOST_URGENT = 5

/** The queue's first lines, up to the most urgent ones still present. The lines leaving stay while they fade out. */
function mostUrgentOf(queue: QueueLine[], isPresent: (line: QueueLine) => boolean): QueueLine[] {
  const shown: QueueLine[] = []
  let presentShown = 0
  for (const line of queue) {
    if (presentShown === MOST_URGENT) break
    shown.push(line)
    if (isPresent(line)) presentShown += 1
  }
  return shown
}

/**
 * The line the keys act on (`useActiveLine`), among the lines still there. J and K move it. A gesture's key presses the
 * active line's button that names it, so it sends that button's one command, and nothing when the line's links do not
 * offer the button.
 */
function useKeysOnTheQueue(present: QueueLine[], list: RefObject<HTMLUListElement | null>) {
  const { active, move, choose } = useActiveLine(present.map(({ key }) => key))

  useQueueKeys((key) => {
    if (key.kind === 'move') move(key.step)
    else
      list.current
        ?.querySelector<HTMLButtonElement>(`[aria-current="true"] [aria-keyshortcuts="${key.key}"]`)
        ?.click()
  })

  return { active, choose }
}

/** What makes a line the active one: the pointer moving on it, a press on it, or the focus moving into it. */
type Designating = Pick<ComponentProps<'li'>, 'onPointerMove' | 'onPointerDown' | 'onFocus'>

/**
 * Makes the line I designate the active one. The pointer designates a line only when it moves: a list scrolling under a
 * still pointer leaves the active line as it is.
 */
function useLinesDesignated(choose: (key: string) => void) {
  const pointer = useRef<{ x: number; y: number } | null>(null)

  return (key: string): Designating => ({
    onPointerMove: ({ clientX, clientY }) => {
      if (pointer.current?.x === clientX && pointer.current.y === clientY) return
      pointer.current = { x: clientX, y: clientY }
      choose(key)
    },
    onPointerDown: () => choose(key),
    onFocus: () => choose(key),
  })
}

type ItemProps = {
  active: boolean
  /** Whether its buttons answer their keys now: it is the active line of the page's active card. */
  answering: boolean
  designating: Designating
  children: ReactNode
}

/** One line of the queue, outlined while the keys act on it. */
function QueueItem({ active, answering, designating, children }: ItemProps) {
  return (
    <li
      aria-current={active || undefined}
      className={cn('rounded-lg', active && activeOutline)}
      {...designating}
    >
      <LineWithKeys answering={answering}>{children}</LineWithKeys>
    </li>
  )
}

const activeOutline = 'ring-2 ring-ring ring-offset-2 ring-offset-background'

/**
 * The queue's lines, on rows the list divides, without the frame a to-do's line has elsewhere. A late to-do keeps
 * its stripe, drawn within its padding, so that its tile stays in line with the others'.
 */
const ONE_ROW_PER_LINE = cn(
  '[&_[data-to-do]]:rounded-none [&_[data-to-do]]:border-0 [&_[data-to-do]]:px-2 [&_[data-to-do]]:py-2',
  '[&_[data-to-do][data-late]]:border-l-4 [&_[data-to-do][data-late]]:pl-1',
)

/** The handled lines, taken away at once while their gesture can still be taken back. */
function useLeavingLines() {
  const [leaving, setLeaving] = useState<ReadonlySet<string>>(new Set())

  return {
    has: (id: string) => leaving.has(id),
    /** Takes the line away. The returned function puts it back when its gesture is taken back. */
    add: (id: string) => {
      setLeaving((ids) => new Set(ids).add(id))
      return () =>
        setLeaving((ids) => {
          const back = new Set(ids)
          back.delete(id)
          return back
        })
    },
  }
}

/** « Tout est à jour 🎉 », once what I processed on the page leaves nothing to process. */
function useEverythingProcessedTold(nothingLeft: boolean) {
  const { t } = useTranslation()
  const [processing, setProcessing] = useState(false)

  useEffect(() => {
    if (!processing || !nothingLeft) return
    toast.success(t('toProcess.allDone'))
    setProcessing(false)
  }, [processing, nothingLeft, t])

  return { started: () => setProcessing(true) }
}

type LineProps = Omit<ItemProps, 'children'> & {
  item: ExchangeToProcess
  leaving: boolean
  onOpen: (startWith?: StartWith) => void
  /** Takes the line away, and returns the function that puts it back. */
  onLeave: () => () => void
}

/** The exchange's line, with the gestures it offers at hand. It leaves while its gesture can be taken back. */
function ExchangeToProcessLine({
  item,
  active,
  answering,
  designating,
  leaving,
  onOpen,
  onLeave,
}: LineProps) {
  const { exchange, interlocutor, organization } = item

  return (
    <li
      {...designating}
      aria-current={active || undefined}
      aria-hidden={leaving || undefined}
      inert={leaving}
      className={cn(
        'rounded-lg',
        active && activeOutline,
        leaving && 'fade-out-0 slide-out-to-right-4 animate-out fill-mode-forwards duration-300',
      )}
    >
      <LineWithKeys answering={answering}>
        <ExchangeLine
          exchange={exchange}
          interlocutor={interlocutor}
          organization={organization?.name}
          onOpen={() => onOpen()}
          keepsTheBoxColumn
          actions={<ExchangeGestures exchange={exchange} onOpen={onOpen} onLeave={onLeave} />}
        />
      </LineWithKeys>
    </li>
  )
}
