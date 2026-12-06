import { useQuery } from '@tanstack/react-query'
import { Plus } from 'lucide-react'
import { type ReactNode, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { cn } from '@/shared/lib/utils'
import { Button } from '@/shared/ui/button'
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/shared/ui/dialog'
import { FeedSection, ON_THE_RULE } from '@/shared/ui/feed-section'
import { split } from '../due'
import { useNoteOrganizationToDo, useNoteToDo } from '../mutations'
import {
  contactToDosQuery,
  organizationToDosQuery,
  type ToDo,
  type ToDoInput,
  type ToDoList,
} from '../queries'
import { type Recipients, ToDoForm } from './to-do-form'
import { ToDoInTheFeed } from './to-do-in-the-feed'

/** Called once a to-do is ticked off. The page may then propose to log the exchange it led to. */
export type OnTickedOff = (toDo: ToDo) => void

type SectionProps = { onTickedOff?: OnTickedOff; className?: string }

/** The contact's to-dos, as the « À faire » section of their activity. */
export function ContactToDosSection({ contactId, ...props }: SectionProps & { contactId: string }) {
  const { data } = useQuery(contactToDosQuery(contactId))
  const note = useNoteToDo()

  return (
    data && (
      <ToDosSection
        list={data}
        onNote={(body) => note.mutateAsync({ link: data._links.noteToDo, body })}
        {...props}
      />
    )
  )
}

/**
 * The to-dos kept for the organization, as the « À faire » section of its activity: those for the organization itself
 * and those for its contacts, each contact named. A new one is noted for the organization, or for the contact chosen
 * among the recipients.
 */
export function OrganizationToDosSection({
  organizationId,
  ...props
}: SectionProps & { organizationId: string; recipients?: Recipients }) {
  const { data } = useQuery(organizationToDosQuery(organizationId))
  const note = useNoteForTheOrganization(data, props.recipients)

  return data && <ToDosSection list={data} onNote={note} withTheirContact {...props} />
}

/**
 * Notes a to-do for the organization itself, through its to-dos' link, or for the contact chosen among its recipients,
 * through that contact's link.
 */
export function useNoteForTheOrganization(toDos: ToDoList | undefined, recipients: Recipients | undefined) {
  const noteForTheOrganization = useNoteOrganizationToDo()
  const noteForTheContact = useNoteToDo()

  return (body: ToDoInput, contactId: string | null) =>
    contactId
      ? noteForTheContact.mutateAsync({
          link: recipients?.contacts.find((contact) => contact.id === contactId)?.noteToDo,
          body,
        })
      : noteForTheOrganization.mutateAsync({ link: toDos?._links.noteToDo, body })
}

type SectionListProps = SectionProps & {
  list: ToDoList
  /** Gets the to-do and the contact chosen among the recipients. The contact is null for the organization itself, or without recipients. */
  onNote: (body: ToDoInput, contactId: string | null) => Promise<unknown>
  withTheirContact?: boolean
  recipients?: Recipients
}

type AddProps = Pick<SectionListProps, 'onNote' | 'recipients'> & {
  open: boolean
  onOpenChange: (open: boolean) => void
}

/** Adds a new to-do in a dialog. */
function AddToDoDialog({ onNote, recipients, open, onOpenChange }: AddProps) {
  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <AddToDoContent>
        <AddToDoForm onNote={onNote} recipients={recipients} onDone={() => onOpenChange(false)} />
      </AddToDoContent>
    </Dialog>
  )
}

/** A new to-do's window, with its title and description. */
export function AddToDoContent({
  children,
  onCloseAutoFocus,
}: {
  children: ReactNode
  onCloseAutoFocus?: (event: Event) => void
}) {
  const { t } = useTranslation()

  return (
    <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto" onCloseAutoFocus={onCloseAutoFocus}>
      <DialogHeader>
        <DialogTitle>{t('toDos.new')}</DialogTitle>
        <DialogDescription>{t('toDos.newDescription')}</DialogDescription>
      </DialogHeader>
      {children}
    </DialogContent>
  )
}

type AddFormProps = Pick<SectionListProps, 'onNote' | 'recipients'> & { onDone: () => void }

/**
 * The form is done once the to-do is added, or stays for another one. It then shows a new, empty form, due tomorrow,
 * with its text focused. Emptying the same form in place would count on a render that registers its fields again, and
 * the React Compiler skips that render (`docs/architecture/front.md`, Forms).
 */
export function AddToDoForm({ onNote, recipients, onDone }: AddFormProps) {
  const { t } = useTranslation()
  const [added, setAdded] = useState(0)

  return (
    <ToDoForm
      key={added}
      submitLabel={t('toDos.add')}
      recipients={recipients}
      onCancel={onDone}
      onSubmit={async (body, contactId) => {
        await onNote(body, contactId)
        onDone()
      }}
      onSubmitThenAnother={async (body, contactId) => {
        await onNote(body, contactId)
        setAdded((count) => count + 1)
      }}
    />
  )
}

/**
 * The « À faire » section of an activity feed: what there is to do on its timeline, the soonest due first and the
 * overdue ones in red. The done ones are folded beneath. « Ajouter » sits beside its title while the list links the
 * noting of a to-do.
 */
export function ToDosSection({
  list,
  onNote,
  onTickedOff,
  withTheirContact = false,
  recipients,
  className,
}: SectionListProps) {
  const { t } = useTranslation()
  const [adding, setAdding] = useState(false)
  const mayAdd = Boolean(list._links.noteToDo)

  return (
    <FeedSection
      title={t('toDos.title')}
      action={
        mayAdd && (
          <Button size="sm" variant="ghost" onClick={() => setAdding(true)}>
            <Plus aria-hidden /> {t('toDos.add')}
          </Button>
        )
      }
      className={className}
    >
      {split(list.toDos).toDo.length === 0 && (
        <p className={cn('text-muted-foreground text-sm', ON_THE_RULE)}>{t('toDos.none')}</p>
      )}
      <ToDos list={list} withTheirContact={withTheirContact} onTickedOff={onTickedOff} />
      {mayAdd && (
        <AddToDoDialog onNote={onNote} recipients={recipients} open={adding} onOpenChange={setAdding} />
      )}
    </FeedSection>
  )
}

type ToDosProps = Pick<SectionListProps, 'list' | 'onTickedOff'> & { withTheirContact: boolean }

/** The to-dos still to do, then the done ones folded under their count. */
function ToDos({ list, withTheirContact, onTickedOff }: ToDosProps) {
  const { t } = useTranslation()
  const { toDo, done } = split(list.toDos)

  return (
    <div className="text-sm">
      <ToDoLines
        label={t('toDos.title')}
        toDos={toDo}
        withTheirContact={withTheirContact}
        onTickedOff={onTickedOff}
      />
      {done.length > 0 && (
        <details>
          <summary className={cn('py-2 text-muted-foreground', ON_THE_RULE)}>
            {t('toDos.doneCount', { count: done.length })}
          </summary>
          <ToDoLines
            label={t('toDos.done')}
            toDos={done}
            withTheirContact={withTheirContact}
            onTickedOff={onTickedOff}
          />
        </details>
      )}
    </div>
  )
}

type LinesProps = {
  label: string
  toDos: ToDo[]
  withTheirContact: boolean
  onTickedOff?: OnTickedOff
}

/** Shows each to-do on the feed's timeline, its contact named on an organization's card. */
function ToDoLines({ label, toDos, withTheirContact, onTickedOff }: LinesProps) {
  return (
    <ul aria-label={label}>
      {toDos.map((toDo) => (
        <li key={toDo.id}>
          <ToDoInTheFeed
            toDo={toDo}
            withoutItsContact={!withTheirContact}
            onTickedOff={() => onTickedOff?.(toDo)}
          />
        </li>
      ))}
    </ul>
  )
}
