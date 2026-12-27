import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { tileOf } from '@/shared/lib/tile'
import { OrganizationAvatar } from './organization-avatar'

const ACME = '01a231c3-c320-7f30-9dfd-315e77bcfae8'

describe('OrganizationAvatar', () => {
  it('shows the initials of the name, letters only', () => {
    render(<OrganizationAvatar id={ACME} name="[TEST] Filon Audit SARL" />)

    expect(screen.getByText('FA')).toBeInTheDocument()
  })

  it('shows the initials on the tile of the organization', () => {
    render(<OrganizationAvatar id={ACME} name="Acme Corp" />)

    expect(screen.getByText('AC').parentElement).toHaveClass(...tileOf(ACME).split(' '))
  })

  it('keeps its tile when the organization is renamed', () => {
    const { rerender } = render(<OrganizationAvatar id={ACME} name="Acme Corp" />)
    rerender(<OrganizationAvatar id={ACME} name="Globex Labs" />)

    expect(screen.getByText('GL').parentElement).toHaveClass(...tileOf(ACME).split(' '))
  })

  it('shows an organization not chosen yet as a building on the accent', () => {
    const { container } = render(<OrganizationAvatar name={null} />)

    expect(container.firstElementChild).toHaveClass('bg-accent', 'text-accent-foreground')
    expect(container.querySelector('svg')).toBeInTheDocument()
  })

  it('shows the logo in place of the initials', () => {
    const { container } = render(
      <OrganizationAvatar id={ACME} name="Acme Corp" logoUrl="https://static.test/small/acme.png" />,
    )

    expect(container.querySelector('img')).toHaveAttribute('src', 'https://static.test/small/acme.png')
    expect(screen.queryByText('AC')).not.toBeInTheDocument()
  })

  it('shows the logo on the accent, never on the tile, which would show behind a transparent logo', () => {
    const { container } = render(
      <OrganizationAvatar id={ACME} name="Acme Corp" logoUrl="https://static.test/small/acme.png" />,
    )

    expect(container.firstElementChild).toHaveClass('bg-accent')
    expect(container.firstElementChild).not.toHaveClass(...tileOf(ACME).split(' '))
  })
})
