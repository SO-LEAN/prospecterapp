import { render } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { tileOf } from '@/shared/lib/tile'
import { AccountLogo } from './account-logo'

const LOGO = 'https://static.test/medium/accounts/babbage.png'

function theTile(container: HTMLElement) {
  return container.firstElementChild as HTMLElement
}

describe('AccountLogo', () => {
  it('shows the logo on a white tile with rounded corners, in both themes', () => {
    const { container } = render(<AccountLogo name="Babbage & Co" logoUrl={LOGO} />)

    expect(container.querySelector('img')).toHaveAttribute('src', LOGO)
    expect(theTile(container)).toHaveClass('bg-white', 'rounded-lg')
    expect(theTile(container).className).not.toMatch(/dark:/)
  })

  it('fits a wide logo in a frame of fixed height and capped width, without distorting it', () => {
    const { container } = render(<AccountLogo name="Babbage & Co" logoUrl={LOGO} />)

    expect(theTile(container)).toHaveClass('h-8', 'max-w-28')
    expect(container.querySelector('img')).toHaveClass('h-full', 'w-auto', 'max-w-full', 'object-contain')
  })

  it("shows the account's initials on a tile of its own when it has no logo", () => {
    const { container } = render(<AccountLogo name="Babbage & Co" logoUrl={null} />)

    expect(container.querySelector('img')).not.toBeInTheDocument()
    expect(theTile(container)).toHaveTextContent(/^BC$/)
    expect(theTile(container)).toHaveClass('size-8', 'rounded-lg', ...tileOf('Babbage & Co').split(' '))
  })
})
