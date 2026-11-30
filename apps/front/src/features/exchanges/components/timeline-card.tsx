import type { UseInfiniteQueryResult } from '@tanstack/react-query'
import { CalendarPlus, type LucideIcon, Plus } from 'lucide-react'
import { type ReactNode, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useWhenVisible } from '@/shared/hooks/use-when-visible'
import { Button } from '@/shared/ui/button'
import { Card, CardAction, CardContent, CardHeader, CardTitle } from '@/shared/ui/card'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from '@/shared/ui/dialog'
import type { StartWith } from './exchange-detail'
import { useOpenTheExchange } from './opened-exchange'

type Props<Item> = {
  timeline: UseInfiniteQueryResult
  /** The upcoming exchanges, the soonest first, above the past ones, one slice at a time. */
  upcoming?: UseInfiniteQueryResult
  upcomingItems?: Item[]
  items: Item[]
  /** The id of an item's exchange, the one that its detail opens. */
  keyOf: (item: Item) => string
  /** The item's line, given the function that opens its detail, possibly on its report or its move. */
  renderItem: (item: Item, open: (startWith?: StartWith) => void) => ReactNode
  /** A new exchange's quick entry, when the timeline offers it. */
  noteExchange?: ReactNode
  /** The planning of an upcoming exchange, when the timeline offers it. */
  planExchange?: ReactNode
  /** The catch-up of the e-mails exchanged with the interlocutor, when the timeline offers it. */
  catchUp?: ReactNode
  className?: string
}

/**
 * A contact's timeline. The upcoming exchanges come first, the soonest first, then the past
 * ones, the most recent first. Scrolling loads more. An exchange opens its detail beside the card.
 */
export function TimelineCard<Item>({
  timeline,
  upcoming,
  upcomingItems = [],
  items,
  keyOf,
  renderItem,
  noteExchange,
  planExchange,
  catchUp,
  className,
}: Props<Item>) {
  const { t } = useTranslation()
  const { hasNextPage, isFetchingNextPage, fetchNextPage } = timeline
  const loadWhatFollows = () => {
    if (hasNextPage && !isFetchingNextPage) {
      void fetchNextPage()
    }
  }
  const end = useWhenVisible<HTMLDivElement>(loadWhatFollows)
  const open = useOpenTheExchange()

  return (
    <Card className={className}>
      <CardHeader>
        <CardTitle>{t('exchanges.title')}</CardTitle>
        {(catchUp || noteExchange || planExchange) && (
          <CardAction className="flex flex-wrap justify-end gap-2">
            {catchUp}
            {planExchange}
            {noteExchange}
          </CardAction>
        )}
      </CardHeader>
      <CardContent className="space-y-4 text-sm">
        {upcomingItems.length > 0 && (
          <section className="space-y-1">
            <h3 className="font-medium text-muted-foreground text-xs uppercase">{t('exchanges.upcoming')}</h3>
            <Exchanges
              label={t('exchanges.upcoming')}
              items={upcomingItems}
              keyOf={keyOf}
              renderItem={renderItem}
              onOpen={open}
            />
            {upcoming?.hasNextPage && (
              <div className="flex justify-center pt-1">
                <Button
                  variant="outline"
                  onClick={() => void upcoming.fetchNextPage()}
                  disabled={upcoming.isFetchingNextPage}
                >
                  {t('common.loadMore')}
                </Button>
              </div>
            )}
          </section>
        )}
        <section className="space-y-1">
          {upcomingItems.length > 0 && (
            <h3 className="font-medium text-muted-foreground text-xs uppercase">{t('exchanges.past')}</h3>
          )}
          {items.length === 0 && <p className="text-muted-foreground">{t('exchanges.none')}</p>}
          <Exchanges
            label={t('exchanges.title')}
            items={items}
            keyOf={keyOf}
            renderItem={renderItem}
            onOpen={open}
          />
        </section>
        <div ref={end} />
        {hasNextPage && (
          <div className="flex justify-center pt-3">
            <Button variant="outline" onClick={loadWhatFollows} disabled={isFetchingNextPage}>
              {t('common.loadMore')}
            </Button>
          </div>
        )}
      </CardContent>
    </Card>
  )
}

type ExchangesProps<Item> = Pick<Props<Item>, 'items' | 'keyOf' | 'renderItem'> & {
  label: string
  onOpen: (exchangeId: string, startWith?: StartWith) => void
}

function Exchanges<Item>({ label, items, keyOf, renderItem, onOpen }: ExchangesProps<Item>) {
  return (
    <ol className="divide-y" aria-label={label}>
      {items.map((item) => (
        <li key={keyOf(item)} className="-mx-2 py-1 first:pt-0 last:pb-0">
          {renderItem(item, (startWith) => onOpen(keyOf(item), startWith))}
        </li>
      ))}
    </ol>
  )
}

/** A dialog that the page opens and closes itself, from a gesture away from it, rather than from its own button. */
export type OpenedByThePage = { open: boolean; onClose: () => void }

type ExchangeDialogProps = {
  name: string
  openedByThePage?: OpenedByThePage
  children: (close: () => void) => ReactNode
}

type NoteDialogProps = {
  name: string
  openedByThePage?: OpenedByThePage
  /** Its second and third arguments retitle the window once the member chooses to plan what follows or to add a to-do. */
  children: (close: () => void, planTheFollowUp: () => void, addAToDo: () => void) => ReactNode
}

/**
 * The button that opens the quick entry of an exchange with this name, unless the page opens it. The dialog closes once
 * the exchange is logged, or is retitled when the member then plans what follows or adds a to-do.
 */
export function NoteExchangeDialog({ name, openedByThePage, children }: NoteDialogProps) {
  const { t } = useTranslation()

  return (
    <ExchangeDialog
      icon={Plus}
      openedByThePage={openedByThePage}
      heading={{ title: t('exchanges.note'), description: t('exchanges.noteDescription', { name }) }}
      nextSteps={{
        planning: {
          title: t('exchanges.followUp.plan'),
          description: t('exchanges.planDescription', { name }),
        },
        addingAToDo: {
          title: t('exchanges.andThen.addAToDo'),
          description: t('exchanges.andThen.toDoDescription', { name }),
        },
      }}
    >
      {children}
    </ExchangeDialog>
  )
}

type ProposedProps = { name: string; open: boolean; onClose: () => void; children: ReactNode }

/** The quick entry of an exchange with this name. The page opens it instead of a button, to propose it after a gesture. */
export function ProposedExchangeDialog({ name, open, onClose, children }: ProposedProps) {
  const { t } = useTranslation()

  return (
    <Dialog open={open} onOpenChange={(opened) => !opened && onClose()}>
      <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto">
        <DialogHeader>
          <DialogTitle>{t('exchanges.note')}</DialogTitle>
          <DialogDescription>{t('exchanges.noteDescription', { name })}</DialogDescription>
        </DialogHeader>
        {children}
      </DialogContent>
    </Dialog>
  )
}

/**
 * The button that opens the planning of an exchange with this name, unless the page opens it. The dialog closes once
 * the exchange is planned.
 */
export function PlanExchangeDialog({ name, openedByThePage, children }: ExchangeDialogProps) {
  const { t } = useTranslation()

  return (
    <ExchangeDialog
      icon={CalendarPlus}
      variant="outline"
      openedByThePage={openedByThePage}
      heading={{ title: t('exchanges.plan'), description: t('exchanges.planDescription', { name }) }}
    >
      {children}
    </ExchangeDialog>
  )
}

/** A window's title and description. Its title also labels the button that opens it. */
type Heading = { title: string; description: string }

/** What the member goes on to once the exchange is logged. */
type NextStep = 'planning' | 'addingAToDo'

type DialogProps = {
  icon: LucideIcon
  variant?: 'default' | 'outline'
  heading: Heading
  openedByThePage?: OpenedByThePage
  /** The heading once the member goes on to plan what follows, or to add a to-do. */
  nextSteps?: Record<NextStep, Heading>
  children: (close: () => void, planTheFollowUp: () => void, addAToDo: () => void) => ReactNode
}

function ExchangeDialog({
  icon: Icon,
  variant = 'default',
  heading,
  openedByThePage,
  nextSteps,
  children,
}: DialogProps) {
  const [openedByItsButton, setOpenedByItsButton] = useState(false)
  const [step, setStep] = useState<NextStep | null>(null)
  const { title, description } = (step && nextSteps?.[step]) ?? heading
  const openOrClose = (opened: boolean) => {
    if (!opened) openedByThePage?.onClose()
    setOpenedByItsButton(opened)
    setStep(null)
  }

  return (
    <Dialog open={openedByThePage?.open ?? openedByItsButton} onOpenChange={openOrClose}>
      {!openedByThePage && (
        <DialogTrigger asChild>
          <Button size="sm" variant={variant}>
            <Icon aria-hidden /> {heading.title}
          </Button>
        </DialogTrigger>
      )}
      <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto">
        <DialogHeader>
          <DialogTitle>{title}</DialogTitle>
          <DialogDescription>{description}</DialogDescription>
        </DialogHeader>
        {children(
          () => openOrClose(false),
          () => setStep('planning'),
          () => setStep('addingAToDo'),
        )}
      </DialogContent>
    </Dialog>
  )
}
