import { screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { renderInARouter } from '@/test/render-in-a-router'
import { StatCard } from './stat-card'

describe('a figure’s card', () => {
  it('shows its label, then its figure, then the line that details it', async () => {
    await renderInARouter(
      <StatCard label="Organisations actives" value={66} detail="49 placées sur la carte" />,
    )

    expect(screen.getByText('Organisations actives')).toBeInTheDocument()
    expect(screen.getByText('66')).toBeInTheDocument()
    expect(screen.getByText('49 placées sur la carte')).toBeInTheDocument()
  })

  it('lets the line that details it wrap, never cut', async () => {
    await renderInARouter(
      <StatCard label="Organisations actives" value={66} detail="49 placées sur la carte" />,
    )

    expect(screen.getByText('49 placées sur la carte')).not.toHaveClass('truncate')
  })

  it('names its link after its figure, its label and where it leads', async () => {
    await renderInARouter(
      <StatCard
        label="Rendez-vous à venir"
        value={12}
        detail="prochain ven. 20 nov."
        destination={{ link: { to: '/calendar' }, name: 'l’agenda' }}
      />,
    )

    expect(screen.getByRole('link', { name: '12 Rendez-vous à venir : voir l’agenda' })).toBeInTheDocument()
  })
})
