import { useQuery } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import { useNoteToDo } from '../mutations'
import { contactToDosQuery, organizationToDosQuery } from '../queries'
import type { Recipients } from './to-do-form'
import { AddToDoForm, useNoteForTheOrganization } from './to-dos-section'

/** A to-do's form, which calls `onDone` once the to-do is noted or the member gives up. */
type ToDoForm = (onDone: () => void) => ReactNode

/**
 * The form of a to-do for the contact an exchange was just logged with, while their to-dos offer to note one. They are
 * read only while the contact links them.
 */
export function useToDoAfterAnExchangeWithTheContact(
  contactId: string,
  linked: boolean,
): ToDoForm | undefined {
  const { data } = useQuery({ ...contactToDosQuery(contactId), enabled: linked })
  const note = useNoteToDo()

  if (!data?._links.noteToDo) return undefined
  return (onDone) => (
    <AddToDoForm
      onNote={(body) => note.mutateAsync({ params: { path: { id: contactId } }, body })}
      onDone={onDone}
    />
  )
}

/**
 * The form of a to-do for whoever an exchange was just logged with on the organization's card: the contact, among those
 * a to-do can be noted for, or the organization itself (null) while its to-dos offer to note one.
 */
export function useToDoAfterAnExchangeWithTheOrganization(
  organizationId: string,
  recipients: Recipients,
): (personId: string | null) => ToDoForm | undefined {
  const { data } = useQuery(organizationToDosQuery(organizationId))
  const note = useNoteForTheOrganization(organizationId)
  const mayNoteFor = (personId: string | null) =>
    personId === null
      ? Boolean(data?._links.noteToDo)
      : recipients.contacts.some((contact) => contact.id === personId)

  return (personId) =>
    mayNoteFor(personId)
      ? (onDone) => <AddToDoForm onNote={(body) => note(body, personId)} onDone={onDone} />
      : undefined
}
