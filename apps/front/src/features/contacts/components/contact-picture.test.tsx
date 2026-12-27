import { QueryClient, QueryClientProvider, useSuspenseQuery } from '@tanstack/react-query'
import { render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { Suspense } from 'react'
import { Toaster, toast } from 'sonner'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { mutationsToastingTheirRefusals } from '@/app/query-client'
import { tileOf } from '@/shared/lib/tile'
import { type Contact, contactQuery } from '../queries'
import { ContactPicture } from './contact-picture'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const NICOLAS = '0190a1c0-0000-7000-8000-000000000001'

const PICTURE = {
  url: 'https://static.test/persons/nicolas.png',
  smallUrl: 'https://static.test/small/persons/nicolas.png',
  mediumUrl: 'https://static.test/medium/persons/nicolas.png',
}

const SELF = { href: `/api/contacts/${NICOLAS}`, method: 'GET' }
const CHANGE_PICTURE = { href: `/api/contacts/${NICOLAS}/picture`, method: 'POST' }

const aContact = (contact: Partial<Contact> = {}): Contact => ({
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  id: NICOLAS,
  revision: 1,
  name: { firstName: 'Nicolas', lastName: 'Bonnet' },
  title: 'mr',
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  masked: false,
  picture: null,
  possibleDuplicates: [],
  createdByAnAI: false,
  _links: { self: SELF },
  ...contact,
})

function TheHeaderPicture() {
  const { data: contact } = useSuspenseQuery(contactQuery(NICOLAS))

  return <ContactPicture contact={contact} name="Nicolas Bonnet" />
}

function renderThePicture(contact: Contact) {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { staleTime: Number.POSITIVE_INFINITY } },
    mutationCache: mutationsToastingTheirRefusals(),
  })
  queryClient.setQueryData(contactQuery(NICOLAS).queryKey, contact)
  render(
    <QueryClientProvider client={queryClient}>
      <Suspense>
        <TheHeaderPicture />
      </Suspense>
      <Toaster />
    </QueryClientProvider>,
  )
  return userEvent.setup()
}

const sentPicture = () =>
  theApi.mock.calls
    .map(([sent]) => sent as Request)
    .find(
      (sent) => sent.method === 'POST' && new URL(sent.url).pathname === `/api/contacts/${NICOLAS}/picture`,
    )

const theFileInputOf = (dialog: HTMLElement) => dialog.querySelector('input[type="file"]') as HTMLInputElement

const aPng = () => new File(['png'], 'nicolas.png', { type: 'image/png' })

describe("the contact's picture in their card's header", () => {
  afterEach(() => {
    toast.dismiss()
    theApi.mockReset()
  })

  it('shows their initials on their tile, without a picture', () => {
    renderThePicture(aContact())

    expect(screen.getByText('NB')).toHaveClass(...tileOf(NICOLAS).split(' '))
  })

  it('shows their picture in place of their initials', () => {
    renderThePicture(aContact({ picture: PICTURE }))

    expect(document.querySelector(`img[src="${PICTURE.mediumUrl}"]`)).toBeInTheDocument()
    expect(screen.queryByText('NB')).not.toBeInTheDocument()
  })

  it('offers no change to a member the contact does not offer it to', () => {
    renderThePicture(aContact({ picture: PICTURE }))

    expect(screen.queryByRole('button')).not.toBeInTheDocument()
  })

  it('sends a picture dropped from a click on the initials, then shows it', async () => {
    const user = renderThePicture(aContact({ _links: { self: SELF, changePicture: CHANGE_PICTURE } }))
    theApi.mockResolvedValue(
      Response.json(aContact({ picture: PICTURE, _links: { self: SELF, changePicture: CHANGE_PICTURE } })),
    )

    await user.click(screen.getByRole('button', { name: 'Ajouter une photo' }))
    await user.upload(theFileInputOf(screen.getByRole('dialog')), aPng())

    expect(((await sentPicture()?.formData())?.get('file') as Blob | null)?.size).toBe(aPng().size)
    await waitFor(() =>
      expect(document.querySelector('[aria-haspopup="dialog"]')).toContainElement(
        document.querySelector(`img[src="${PICTURE.mediumUrl}"]`),
      ),
    )
    expect(document.querySelector('[aria-haspopup="dialog"]')).toHaveAccessibleName('Changer la photo')
  })

  it('says why a picture is refused, and keeps the initials', async () => {
    const user = renderThePicture(aContact({ _links: { self: SELF, changePicture: CHANGE_PICTURE } }))
    theApi.mockResolvedValue(
      Response.json(
        {
          type: 'about:blank',
          title: 'Unprocessable Content',
          status: 422,
          detail: 'This file is not a valid image.',
          violations: [],
        },
        { status: 422, headers: { 'Content-Type': 'application/problem+json' } },
      ),
    )

    await user.click(screen.getByRole('button', { name: 'Ajouter une photo' }))
    await user.upload(theFileInputOf(screen.getByRole('dialog')), aPng())

    expect(await screen.findByText('This file is not a valid image.')).toBeInTheDocument()
    expect(document.querySelector('[aria-haspopup="dialog"]')).toHaveTextContent('NB')
  })
})
