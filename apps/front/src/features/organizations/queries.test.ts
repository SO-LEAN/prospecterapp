import { describe, expect, it } from 'vitest'
import {
  asOrganizationContact,
  type CollectedContact,
  contactsToNoteAToDoFor,
  type OrganizationContact,
} from './queries'

const link = (href: string, method = 'GET') => ({ href, method })

const aContact = (
  id: string,
  firstName: string,
  lastName: string,
  mayNoteAToDo: boolean,
): OrganizationContact => ({
  id,
  name: { firstName, lastName },
  title: 'x',
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  masked: false,
  _links: {
    self: link(`/api/contacts/${id}`),
    ...(mayNoteAToDo && { noteToDo: link(`/api/contacts/${id}/to-dos`, 'POST') }),
  },
})

describe('contactsToNoteAToDoFor', () => {
  it('offers by their name, with the link that notes it, only the contacts for whom a to-do can be noted', () => {
    expect(
      contactsToNoteAToDoFor([
        aContact('a', 'Nicolas', 'Bonnet', true),
        aContact('b', 'Lou', 'Durand', false),
      ]),
    ).toEqual([{ id: 'a', name: 'Nicolas Bonnet', noteToDo: link('/api/contacts/a/to-dos', 'POST') }])
  })
})

describe('asOrganizationContact', () => {
  it('shows a contact just collected with its own link only, before the API attaches it', () => {
    const collected: CollectedContact = {
      prospectingStatus: 'neverContacted',
      temperature: 'none',
      id: 'a',
      revision: 1,
      name: { firstName: 'Nicolas', lastName: 'Bonnet' },
      title: 'mr',
      possibleDuplicates: [],
      createdByAnAI: false,
      contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
      masked: false,
      _links: { self: link('/api/contacts/a'), rename: link('/api/contacts/a/name', 'PUT') },
    }

    expect(asOrganizationContact(collected)._links).toEqual({ self: link('/api/contacts/a') })
  })
})
