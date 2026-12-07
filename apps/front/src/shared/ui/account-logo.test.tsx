import { render } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { AccountLogo } from './account-logo'

const LOGO = 'https://static.test/medium/accounts/babbage.png'

function theFrame(container: HTMLElement) {
  return container.firstElementChild as HTMLElement
}

describe('AccountLogo', () => {
  it('shows the logo with its own shape, without rounded corners, framed by a thin white border in both themes', () => {
    const { container } = render(<AccountLogo logoUrl={LOGO} />)
    const logo = container.querySelector('img') as HTMLImageElement

    expect(logo).toHaveAttribute('src', LOGO)
    expect(logo).toHaveClass('border-2', 'border-white')
    expect(`${theFrame(container).className} ${logo.className}`).not.toMatch(/rounded|bg-|dark:/)
  })

  it('fits a wide logo in a frame of fixed height and capped width, without distorting it', () => {
    const { container } = render(<AccountLogo logoUrl={LOGO} />)

    expect(theFrame(container)).toHaveClass('h-8', 'max-w-28')
    expect(container.querySelector('img')).toHaveClass('h-full', 'w-auto', 'max-w-full', 'object-contain')
  })
})
