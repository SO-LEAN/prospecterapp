import { render } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { PlatformMark } from './platform-mark'

const theMarkOf = (host: string) => render(<PlatformMark host={host} />).container.querySelector('svg')

describe('PlatformMark', () => {
  it('shows LinkedIn’s logo', () => {
    expect(theMarkOf('fr.linkedin.com')?.querySelector('path')).toHaveAttribute('fill', '#0A66C2')
  })

  it('shows a known platform’s initials in its colour', () => {
    const mark = theMarkOf('malt.fr')

    expect([
      mark?.querySelector('text')?.textContent,
      mark?.querySelector('rect')?.getAttribute('fill'),
    ]).toEqual(['M', '#FC5757'])
  })

  it('shows the web for a platform it does not know', () => {
    expect(theMarkOf('annuaire-xyz.com')).toHaveClass('lucide-globe')
  })

  it('hides the mark from screen readers: the platform’s name follows it', () => {
    expect(theMarkOf('malt.fr')).toHaveAttribute('aria-hidden')
  })
})
