import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { TemperatureBadge } from './temperature-badge'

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
