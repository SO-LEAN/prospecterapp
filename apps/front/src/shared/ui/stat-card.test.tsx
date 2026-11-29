import { screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { renderInARouter } from '@/test/render-in-a-router'
import { StatCard } from './stat-card'

describe('a figure’s card', () => {
  it('shows its label, then its figure with the line that details it', async () => {
    await renderInARouter(
      <StatCard label="Organisations actives" value={66} detail="49 placées sur la carte" />,
    )

    expect(screen.getByText('Organisations actives')).toBeInTheDocument()
    expect(screen.getByText('66')).toBeInTheDocument()
    expect(screen.getByText('49 placées sur la carte')).toBeInTheDocument()
  })

  it('says more may follow a figure that counts only the first ones, in its link’s name too', async () => {
    await renderInARouter(
      <StatCard
        label="Rendez-vous à venir"
        value={5}
        more
        detail="prochain ven. 20 nov."
        destination={{ link: { to: '/calendar' }, name: 'l’agenda' }}
      />,
    )

    expect(screen.getByText('5+')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: '5+ Rendez-vous à venir : voir l’agenda' })).toBeInTheDocument()
  })
})
