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
import { useLeavingLines } from '../leaving'
import {
  type ContactsToAttach,
  countOf,
  type ExchangeToProcess,
  exchangesToProcessQuery,
  type ToDoToProcess,
} from '../queries'
import { type QueueLine, queueOf } from '../queue'

/**
 * A feature never imports another, so the to-do's line is given. It takes itself away with `onLeave` while its erasing
 * can be taken back, and puts itself back with the function that `onLeave` returns.
 */
export type ToDoLineOf = (
  toDo: ToDoToProcess,
  onTickedOff: () => void,
  onLeave: () => () => void,
) => ReactNode

type Props = {
  toDoLine: ToDoLineOf
  contactToAttachLine: (contact: ContactsToAttach[number]) => ReactNode
  addAToDo: ReactNode
}

/**
 * An exchange's panel outlives the card, so I can plan what follows its report once the last exchange is done. Once
 * nothing is left, the card stays in its place.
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
  onStarted: () => void
}

/** The lines sit in the card with keys, so that its keys act only while it is the page's active card. */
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

/** The card's height stays the same however much is left. */
const MOST_URGENT = 5

/** The lines leaving stay while they fold away. */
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
 * A gesture's key presses the active line's button that names it. So it sends that button's one command, and nothing
 * when the line's links do not offer the button.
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

type Designating = Pick<ComponentProps<'li'>, 'onPointerMove' | 'onPointerDown' | 'onFocus'>

/**
 * The pointer designates a line only when it moves: a list scrolling under a still pointer leaves the active line as
 * it is.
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
  answering: boolean
  designating: Designating
  leaving: boolean
  children: ReactNode
}

/**
 * It folds away as it fades out while it leaves, so that the lines below move up at once. Under reduced motion, it only
 * fades.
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
  /** Returns the function that puts the line back. */
  onLeave: () => () => void
}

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
