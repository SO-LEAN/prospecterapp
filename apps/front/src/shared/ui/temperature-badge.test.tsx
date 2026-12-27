import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { TemperatureBadge, TemperatureDot } from './temperature-badge'

describe('TemperatureBadge', () => {
  it.each([
    ['hot', 'Opportunité ouverte'],
    ['warm', 'Chaud'],
    ['mild', 'Tiède'],
    ['cool', 'Frais'],
    ['cold', 'Froid'],
    ['none', 'Aucun échange'],
  ] as const)(
    'names the %s temperature « %s » beside its dot, never by the colour alone',
    (temperature, label) => {
      const { container } = render(<TemperatureBadge temperature={temperature} />)

      expect(screen.getByText(label)).toBeInTheDocument()
      expect(container.querySelector('[aria-hidden]')).toHaveClass(`bg-temperature-${temperature}`)
    },
  )
})

describe('TemperatureDot', () => {
  it('shows the temperature by its dot alone, and names it to a screen reader and on hover', () => {
    render(<TemperatureDot temperature="cold" />)

    const dot = screen.getByRole('img', { name: 'Froid' })
    expect(dot).toHaveClass('bg-temperature-cold')
    expect(dot).toHaveAttribute('title', 'Froid')
  })
})
