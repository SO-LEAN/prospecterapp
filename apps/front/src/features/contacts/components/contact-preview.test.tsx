import { render, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { LinkedInLogo } from '@/shared/ui/linkedin-logo'
import { renderInARouter } from '@/test/render-in-a-router'
import type { ContactInList } from '../queries'
import { ContactPreview } from './contact-preview'

const NICOLAS = '0190a1c0-0000-7000-8000-000000000007'
const SAFRAN = '0190a1c0-0000-7000-8000-000000000101'

const nicolas: ContactInList = {
  prospectingStatus: 'neverContacted',
  temperature: 'none',
  id: NICOLAS,
  name: { firstName: 'Nicolas', lastName: 'Bonnet' },
  title: 'mr',
  jobTitle: 'Engineering Manager',
  contactDetails: {
    email: 'n.bonnet@safran.test',
    phoneNumber: '+33 6 12 00 00 00',
    links: [
      { source: 'linkedInProfile', identifier: 'nbonnet', address: 'https://www.linkedin.com/in/nbonnet' },
    ],
  },
  masked: false,
  organizations: [
    {
      id: SAFRAN,
      name: 'Safran SA',
      _links: { self: { href: `/api/organizations/${SAFRAN}`, method: 'GET' } },
    },
  ],
  tags: { own: [], inherited: [], automatic: [], toAttach: false },
  _links: { self: { href: `/api/contacts/${NICOLAS}`, method: 'GET' } },
}

async function renderThePreview(contact: ContactInList, onClose = () => {}) {
  await renderInARouter(
    <ContactPreview
      contact={contact}
      gestures={<button type="button">Noter</button>}
      exchanges={<p>Ses échanges</p>}
      onClose={onClose}
    />,
  )
  return screen.getByRole('complementary', { name: 'Aperçu de Nicolas Bonnet' })
}

describe("a contact's preview", () => {
  it('shows their name, their job title, their organization and the means to reach them', async () => {
    const preview = await renderThePreview(nicolas)

    expect(within(preview).getByRole('heading', { name: 'Nicolas Bonnet' })).toBeInTheDocument()
    expect(preview).toHaveTextContent('Engineering Manager')
    expect(within(preview).getByRole('link', { name: 'Safran SA' })).toHaveAttribute(
      'href',
      `/organizations/${SAFRAN}`,
    )
    expect(within(preview).getByRole('link', { name: '+33 6 12 00 00 00' })).toHaveAttribute(
      'href',
      'tel:+33612000000',
    )
    expect(within(preview).getByRole('link', { name: 'n.bonnet@safran.test' })).toHaveAttribute(
      'href',
      'mailto:n.bonnet@safran.test',
    )
    expect(within(preview).getByRole('link', { name: 'Profil LinkedIn' })).toHaveAttribute(
      'href',
      'https://www.linkedin.com/in/nbonnet',
    )
    expect(within(preview).getByText('Ses échanges')).toBeInTheDocument()
  })

  it('shows LinkedIn’s logo beside the link to their profile', async () => {
    const logo = render(<LinkedInLogo className="size-4 shrink-0" />).container.innerHTML
    const preview = await renderThePreview(nicolas)

    expect(within(preview).getByRole('link', { name: 'Profil LinkedIn' })).toContainHTML(logo)
  })

  it('keeps the gestures it offers on one line', async () => {
    await renderThePreview(nicolas)

    expect(screen.getByRole('button', { name: 'Noter' }).parentElement).toHaveClass('flex-nowrap')
  })

  it('shows their picture in place of their initials', async () => {
    const picture = {
      url: 'https://static.test/persons/nicolas.png',
      smallUrl: 'https://static.test/small/persons/nicolas.png',
      mediumUrl: 'https://static.test/medium/persons/nicolas.png',
    }
    const preview = await renderThePreview({ ...nicolas, picture })

    expect(preview.querySelector('img')).toHaveAttribute('src', picture.smallUrl)
    expect(within(preview).queryByText('NB')).not.toBeInTheDocument()
  })

  it('offers the gestures the page gives it', async () => {
    const preview = await renderThePreview(nicolas)

    expect(within(preview).getByRole('button', { name: 'Noter' })).toBeInTheDocument()
  })

  it('shows nothing that is masked to a member without the right to personal data, and says it is masked', async () => {
    const preview = await renderThePreview({
      ...nicolas,
      jobTitle: '********',
      contactDetails: { email: '********', phoneNumber: '********', links: [] },
      masked: true,
    })

    expect(preview).not.toHaveTextContent('********')
    expect(within(preview).getByText('Données masquées')).toBeInTheDocument()
    expect(within(preview).getByRole('heading', { name: 'Nicolas Bonnet' })).toBeInTheDocument()
    expect(within(preview).getByRole('link', { name: 'Safran SA' })).toBeInTheDocument()
  })

  it('shows only the means to reach them that their details hold', async () => {
    const preview = await renderThePreview({
      ...nicolas,
      contactDetails: { email: 'n.bonnet@safran.test', phoneNumber: null, links: [] },
    })

    expect(
      within(preview)
        .getAllByRole('link', { name: /@|\+33|LinkedIn/ })
        .map((link) => link.textContent),
    ).toEqual([' n.bonnet@safran.test'])
  })

  it('offers no LinkedIn profile from a link to another site', async () => {
    const preview = await renderThePreview({
      ...nicolas,
      contactDetails: {
        email: null,
        phoneNumber: null,
        links: [{ source: 'web', identifier: 'nbonnet.test', address: 'https://nbonnet.test' }],
      },
    })

    expect(within(preview).queryByRole('link', { name: 'Profil LinkedIn' })).not.toBeInTheDocument()
  })

  it('opens their card', async () => {
    const preview = await renderThePreview(nicolas)

    expect(within(preview).getByRole('link', { name: 'Ouvrir la fiche' })).toHaveAttribute(
      'href',
      `/contacts/${NICOLAS}`,
    )
  })

  it('closes with its cross', async () => {
    const onClose = vi.fn()
    const preview = await renderThePreview(nicolas, onClose)

    await userEvent.click(within(preview).getByRole('button', { name: 'Fermer l’aperçu' }))

    expect(onClose).toHaveBeenCalledOnce()
  })
})
