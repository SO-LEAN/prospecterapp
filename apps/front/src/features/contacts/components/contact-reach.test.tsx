import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { LinkedInLogo } from '@/shared/ui/linkedin-logo'
import type { ContactInList } from '../queries'
import { ContactReach } from './contact-reach'

const nicolas = (
  contactDetails: ContactInList['contactDetails'],
  masked = false,
): Pick<ContactInList, 'name' | 'contactDetails' | 'masked'> => ({
  name: { firstName: 'Nicolas', lastName: 'Bonnet' },
  contactDetails,
  masked,
})

/**
 * The means' three columns in the table, one per means, each as wide as its button. On a phone, the rows are blocks
 * with no columns to line up, so the means sit side by side and leave room for the name. jsdom lays nothing out, so
 * the test reads the classes.
 */
const THREE_COLUMNS = ['grid', 'grid-cols-[repeat(3,--spacing(8))]', 'max-md:flex']

/** The list item that places a means in its column. */
const placeOf = (name: string) => screen.getByRole('link', { name }).closest('li')

describe('how to reach a listed contact', () => {
  it('calls their phone through its tel: link', () => {
    render(<ContactReach contact={nicolas({ phoneNumber: '+33 6 12 00 00 00', links: [] })} />)

    const call = screen.getByRole('link', { name: 'Appeler Nicolas Bonnet' })
    expect(call).toHaveAttribute('href', 'tel:+33612000000')
    expect(call).not.toHaveAttribute('target')
  })

  it('writes to their e-mail through its mailto: link', () => {
    render(<ContactReach contact={nicolas({ email: 'n.bonnet@safran.test', links: [] })} />)

    const write = screen.getByRole('link', { name: 'Écrire à Nicolas Bonnet' })
    expect(write).toHaveAttribute('href', 'mailto:n.bonnet@safran.test')
    expect(write).not.toHaveAttribute('target')
  })

  it('opens their LinkedIn profile in a new tab', () => {
    render(
      <ContactReach
        contact={nicolas({
          links: [
            { source: 'malt', identifier: 'nbonnet', address: 'https://www.malt.fr/profile/nbonnet' },
            {
              source: 'linkedInProfile',
              identifier: 'nbonnet',
              address: 'https://www.linkedin.com/in/nbonnet',
            },
          ],
        })}
      />,
    )

    const profile = screen.getByRole('link', { name: 'Profil LinkedIn de Nicolas Bonnet' })
    expect(profile).toHaveAttribute('href', 'https://www.linkedin.com/in/nbonnet')
    expect(profile).toHaveAttribute('target', '_blank')
    expect(profile).toHaveAttribute('rel', 'noreferrer')
  })

  it('shows LinkedIn’s logo in the link to their profile', () => {
    const logo = render(<LinkedInLogo className="size-4" />).container.innerHTML
    render(
      <ContactReach
        contact={nicolas({
          links: [
            {
              source: 'linkedInProfile',
              identifier: 'nbonnet',
              address: 'https://www.linkedin.com/in/nbonnet',
            },
          ],
        })}
      />,
    )

    expect(screen.getByRole('link', { name: 'Profil LinkedIn de Nicolas Bonnet' })).toContainHTML(logo)
  })

  it('offers only what their details hold: a call and an e-mail, without LinkedIn', () => {
    render(
      <ContactReach
        contact={nicolas({ phoneNumber: '+33 6 12 00 00 00', email: 'n.bonnet@safran.test', links: [] })}
      />,
    )

    expect(screen.getAllByRole('link').map((link) => link.getAttribute('aria-label'))).toEqual([
      'Appeler Nicolas Bonnet',
      'Écrire à Nicolas Bonnet',
    ])
  })

  it('keeps each means in its own column, whatever the others: a call first, an e-mail second, LinkedIn third', () => {
    render(
      <ContactReach
        contact={nicolas({
          email: 'n.bonnet@safran.test',
          links: [
            {
              source: 'linkedInProfile',
              identifier: 'nbonnet',
              address: 'https://www.linkedin.com/in/nbonnet',
            },
          ],
        })}
      />,
    )

    expect(screen.getByRole('list')).toHaveClass(...THREE_COLUMNS)
    expect(placeOf('Écrire à Nicolas Bonnet')).toHaveClass('col-start-2')
    expect(placeOf('Profil LinkedIn de Nicolas Bonnet')).toHaveClass('col-start-3')
  })

  it('leaves the place of an absent means empty: a call alone takes the first column', () => {
    render(<ContactReach contact={nicolas({ phoneNumber: '+33 6 12 00 00 00', links: [] })} />)

    expect(placeOf('Appeler Nicolas Bonnet')).toHaveClass('col-start-1')
  })

  it('offers nothing masked', () => {
    render(
      <ContactReach
        contact={nicolas(
          {
            phoneNumber: '********',
            email: '********',
            links: [{ source: 'linkedInProfile', identifier: '********', address: '********' }],
          },
          true,
        )}
      />,
    )

    expect(screen.queryByRole('listitem')).not.toBeInTheDocument()
  })
})
