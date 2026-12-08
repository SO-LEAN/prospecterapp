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
import { A_ROW_OF_THE_TABLE, LINES_TABLE } from '@/shared/ui/line-columns'
import { LineWithKeys } from '@/shared/ui/line-keys'
import type { StartWith } from '../../components/exchange-detail'
import { ExchangeGestureColumns } from '../../components/exchange-gestures'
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
 * A to-do's line, ticked off in place, which says since when it waits. It takes itself away with `onLeave` while its
 * erasing can be taken back, and puts itself back with the function `onLeave` returns. The page that composes the
 * to-dos gives it, because a feature never imports another.
 */
export type ToDoLineOf = (
  toDo: ToDoToProcess,
  onTickedOff: () => void,
  onLeave: () => () => void,
) => ReactNode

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
 * attach. I mark each exchange done from its report, missed at once, or cancelled once I confirm it. Its toast can take
 * either back. I can also move it. I tick each to-do off in place. An exchange's panel outlives the card, so I can plan what follows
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
  const present = shown.filter(isPresent)
  const { active, choose } = useKeysOnTheQueue(present, list)
  const designating = useLinesDesignated(choose)
  const { isActive: isTheActiveCard } = useActiveCard(useContext(KeysCardContext))

  const leave = (key: string) => {
    onStarted()
    return leaving.add(key)
  }

  const lineOf = (line: QueueLine) => {
    const isActive = line.key === active
    const item = {
      active: isActive,
      answering: isActive && isTheActiveCard,
      designating: designating(line.key),
      leaving: leaving.has(line.key),
    }
    if (line.kind === 'toDo')
      return (
        <QueueItem key={line.key} {...item}>
          {toDoLine(line.toDo, onStarted, () => leave(line.key))}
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
        onOpen={(startWith) => onOpen(line.item, startWith)}
        onLeave={() => leave(line.key)}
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
          <KeysReminder lines={present.length} />
        </CardAction>
      </CardHeader>
      <CardContent>
        <ul
          ref={list}
          aria-label={t('toProcess.title')}
          data-lines-table
          className={cn(LINES_TABLE, 'divide-y')}
        >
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

/** The queue's first lines, up to the most urgent ones still present. The lines leaving stay while they fold away. */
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
  /** It leaves while its gesture can still be taken back. */
  leaving: boolean
  children: ReactNode
}

/**
 * One line of the queue, outlined while the keys act on it. It folds away as it fades out while it leaves, so that the
 * lines below move up at once, and unfolds when it comes back. Under reduced motion, it only fades.
 */
function QueueItem({ active, answering, designating, leaving, children }: ItemProps) {
  return (
    <li
      {...designating}
      aria-current={active || undefined}
      aria-hidden={leaving || undefined}
      inert={leaving}
      className={cn(
        A_ROW_OF_THE_TABLE,
        'grid grid-rows-[1fr] rounded-lg transition-[grid-template-rows,opacity] duration-300 ease-exit motion-reduce:transition-opacity',
        active && activeOutline,
        leaving && 'grid-rows-[0fr] border-b-0 opacity-0',
      )}
    >
      <div className={cn(A_ROW_OF_THE_TABLE, 'min-h-0 overflow-hidden')}>
        <LineWithKeys answering={answering}>{children}</LineWithKeys>
      </div>
    </li>
  )
}

const activeOutline = 'ring-2 ring-ring ring-offset-2 ring-offset-background'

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
  onOpen: (startWith?: StartWith) => void
  /** Takes the line away, and returns the function that puts it back. */
  onLeave: () => () => void
}

/** The exchange's line, with its gestures in their columns. It leaves while its gesture can be taken back. */
function ExchangeToProcessLine({ item, onOpen, onLeave, ...line }: LineProps) {
  const { exchange, interlocutor, organization } = item

  return (
    <QueueItem {...line}>
      <ExchangeLine
        exchange={exchange}
        interlocutor={interlocutor}
        organization={organization?.name}
        onOpen={() => onOpen()}
        actions={<ExchangeGestureColumns exchange={exchange} onOpen={onOpen} onLeave={onLeave} />}
      />
    </QueueItem>
  )
}
