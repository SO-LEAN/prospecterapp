import { useInfiniteQuery, useQuery } from '@tanstack/react-query'
import { ExchangeWith } from '@/features/exchanges/components/exchange-with-someone'
import type { Chosen } from '@/features/exchanges/components/with-the-chosen'
import { organizationTimelineQuery, timelineQuery } from '@/features/exchanges/queries'
import { contactsToNoteAToDoFor, organizationContactsQuery } from '@/features/organizations/queries'
import { ToDoForTheContact } from '@/features/to-dos/components/to-do-for-the-contact'
import { ToDoForTheOrganization } from '@/features/to-dos/components/to-do-for-the-organization'
import { contactToDosQuery, organizationToDosQuery } from '@/features/to-dos/queries'

/** What the member does with a result: note an exchange, plan one, or note a to-do. */
export type ResultGesture = 'note' | 'plan' | 'toDo'

/** A gesture started on a result, with the result. */
export type Started = { gesture: ResultGesture; chosen: Chosen }

/**
 * The gestures the result offers: those whose link its timeline and its to-dos carry, which the dialogs read again
 * from the cache.
 */
export function useGesturesOffered(result: Chosen | null): Offered {
  const id = result?.id ?? ''
  const ofAContact = result?.kind === 'person'
  const ofAnOrganization = result?.kind === 'organization'
  const contactTimeline = useInfiniteQuery({ ...timelineQuery(id), enabled: ofAContact })
  const organizationTimeline = useInfiniteQuery({
    ...organizationTimelineQuery(id),
    enabled: ofAnOrganization,
  })
  const contactToDos = useQuery({ ...contactToDosQuery(id), enabled: ofAContact })
  const organizationToDos = useQuery({ ...organizationToDosQuery(id), enabled: ofAnOrganization })
  const timeline = (ofAContact ? contactTimeline : organizationTimeline).data?.pages[0]?._links
  const toDos = (ofAContact ? contactToDos : organizationToDos).data?._links

  return {
    note: timeline?.noteExchange !== undefined,
    plan: timeline?.planExchange !== undefined,
    toDo: toDos?.noteToDo !== undefined,
  }
}

/** Whether a result offers each gesture. */
export type Offered = Record<ResultGesture, boolean>

/** What a result that is not active offers. */
export const NOTHING_OFFERED: Offered = { note: false, plan: false, toDo: false }

type Props = {
  started: Started | null
  onClose: () => void
  /** Where the focus goes once the gesture's dialog closes, when nothing triggered it. */
  onCloseAutoFocus?: (event: Event) => void
}

/**
 * The dialog of a gesture started on a result, its contact or organization already chosen: from the command palette,
 * the « Nouveau » menu or a row of the organizations' list.
 */
export function GestureOnTheResult({ started, onClose, onCloseAutoFocus }: Props) {
  const toDoFor = started?.gesture === 'toDo' ? started.chosen : null

  return (
    <>
      <ExchangeWith
        opened={
          started && started.gesture !== 'toDo' ? { gesture: started.gesture, chosen: started.chosen } : null
        }
        onClose={onClose}
        onCloseAutoFocus={onCloseAutoFocus}
      />
      <ToDoForTheContact
        contact={toDoFor?.kind === 'person' ? toDoFor : null}
        onClose={onClose}
        onCloseAutoFocus={onCloseAutoFocus}
      />
      <ToDoForAnOrganization
        organization={toDoFor?.kind === 'organization' ? toDoFor : null}
        onClose={onClose}
        onCloseAutoFocus={onCloseAutoFocus}
      />
    </>
  )
}

type ForAnOrganizationProps = Pick<Props, 'onClose' | 'onCloseAutoFocus'> & { organization: Chosen | null }

/** A to-do for the organization itself, or for one of its contacts, whom it reads once the dialog opens. */
function ToDoForAnOrganization({ organization, onClose, onCloseAutoFocus }: ForAnOrganizationProps) {
  const contacts = useQuery({
    ...organizationContactsQuery(organization?.id ?? ''),
    enabled: organization !== null,
  })

  return (
    <ToDoForTheOrganization
      organization={organization}
      recipients={
        organization
          ? { organization: organization.name, contacts: contactsToNoteAToDoFor(contacts.data?.items ?? []) }
          : undefined
      }
      onClose={onClose}
      onCloseAutoFocus={onCloseAutoFocus}
    />
  )
}
