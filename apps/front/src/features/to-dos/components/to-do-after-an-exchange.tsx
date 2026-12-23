import { useQuery } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import { useNoteToDo } from '../mutations'
import { contactToDosQuery, organizationToDosQuery } from '../queries'
import type { Recipients } from './to-do-form'
import { AddToDoForm, useNoteForTheOrganization } from './to-dos-section'

type ToDoForm = (onDone: () => void) => ReactNode

export function useToDoAfterAnExchangeWithTheContact(
  contactId: string,
  linked: boolean,
): ToDoForm | undefined {
  const { data } = useQuery({ ...contactToDosQuery(contactId), enabled: linked })
  const note = useNoteToDo()

  if (!data?._links.noteToDo) return undefined
  return (onDone) => (
    <AddToDoForm onNote={(body) => note.mutateAsync({ link: data._links.noteToDo, body })} onDone={onDone} />
  )
}

export function useToDoAfterAnExchangeWithTheOrganization(
  organizationId: string,
  recipients: Recipients,
): (personId: string | null) => ToDoForm | undefined {
  const { data } = useQuery(organizationToDosQuery(organizationId))
  const note = useNoteForTheOrganization(data, recipients)
  const mayNoteFor = (personId: string | null) =>
    personId === null
      ? Boolean(data?._links.noteToDo)
      : recipients.contacts.some((contact) => contact.id === personId)

  return (personId) =>
    mayNoteFor(personId)
      ? (onDone) => <AddToDoForm onNote={(body) => note(body, personId)} onDone={onDone} />
      : undefined
}
