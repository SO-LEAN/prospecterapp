import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { screen } from '@testing-library/react'
import { describe, expect, it, vi } from 'vitest'
import { renderInARouter } from '@/test/render-in-a-router'
import { type Contact, contactQuery, organizationsOfContactQuery } from '../queries'
import { ContactSummary } from './contact-summary'

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const ADA = '0190a1c0-0000-7000-8000-00000000a000'
const ACME = '0190a1c0-0000-7000-8000-00000000b000'

/** Ada Lovelace as the API reads her, with what the test gives. */
const ada = (contact: Partial<Contact>): Contact => ({
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  id: ADA,
  revision: 1,
  name: { firstName: 'Ada', lastName: 'Lovelace' },
  title: 'x',
  possibleDuplicates: [],
  createdByAnAI: false,
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  masked: false,
  _links: { self: { href: `/api/contacts/${ADA}`, method: 'GET' } },
  ...contact,
})

describe('ContactSummary', () => {
  it('says who the contact is and where, called or written to in a click', async () => {
    const queryClient = new QueryClient({
      defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
    })
    queryClient.setQueryData(
      contactQuery(ADA).queryKey,
      ada({
        jobTitle: 'CTO',
        contactDetails: {
          email: 'ada@acme.test',
          phoneNumber: '+33 3 88 11 22 33',
          language: null,
          links: [],
        },
      }),
    )
    queryClient.setQueryData(organizationsOfContactQuery(ADA).queryKey, {
      items: [
        { id: ACME, name: 'ACME', _links: { self: { href: `/api/organizations/${ACME}`, method: 'GET' } } },
      ],
    })

    await renderInARouter(
      <QueryClientProvider client={queryClient}>
        <ContactSummary contactId={ADA} />
      </QueryClientProvider>,
    )

    expect(screen.getByText('Ada Lovelace')).toBeInTheDocument()
    expect(screen.getByText('AL')).toBeInTheDocument()
    expect(screen.getByText('CTO')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'ACME' })).toHaveAttribute('href', `/organizations/${ACME}`)
    expect(screen.getByRole('link', { name: '+33 3 88 11 22 33' })).toHaveAttribute(
      'href',
      'tel:+33388112233',
    )
    expect(screen.getByRole('link', { name: 'ada@acme.test' })).toHaveAttribute(
      'href',
      'mailto:ada@acme.test',
    )
  })

  it('shows their picture in place of their initials', async () => {
    const picture = {
      url: 'https://static.test/persons/ada.png',
      smallUrl: 'https://static.test/small/persons/ada.png',
      mediumUrl: 'https://static.test/medium/persons/ada.png',
    }
    const queryClient = new QueryClient({
      defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
    })
    queryClient.setQueryData(contactQuery(ADA).queryKey, ada({ picture }))
    queryClient.setQueryData(organizationsOfContactQuery(ADA).queryKey, { items: [] })

    await renderInARouter(
      <QueryClientProvider client={queryClient}>
        <ContactSummary contactId={ADA} />
      </QueryClientProvider>,
    )

    expect(document.querySelector('img')).toHaveAttribute('src', picture.smallUrl)
    expect(screen.queryByText('AL')).not.toBeInTheDocument()
  })

  it('names a contact read without the right to their personal data, nothing else of them', async () => {
    const queryClient = new QueryClient({
      defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
    })
    queryClient.setQueryData(
      contactQuery(ADA).queryKey,
      ada({
        jobTitle: 'C***O',
        contactDetails: { email: 'a***@***', phoneNumber: '******33', language: null, links: [] },
        masked: true,
      }),
    )
    queryClient.setQueryData(organizationsOfContactQuery(ADA).queryKey, { items: [] })

    await renderInARouter(
      <QueryClientProvider client={queryClient}>
        <ContactSummary contactId={ADA} />
      </QueryClientProvider>,
    )

    expect(screen.getByText('Ada Lovelace')).toBeInTheDocument()
    expect(screen.queryByText('C***O')).not.toBeInTheDocument()
    expect(screen.queryByText('******33')).not.toBeInTheDocument()
    expect(screen.queryByText('a***@***')).not.toBeInTheDocument()
  })
})
