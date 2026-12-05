import { screen, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { renderInARouter } from '@/test/render-in-a-router'
import type { Campaign } from '../queries'
import { CampaignList } from './campaign-list'

const RELANCE = '0190a1c0-0000-7000-8000-00000000ca00'

const aCampaign = (campaign: Partial<Campaign>): Campaign => ({
  id: RELANCE,
  name: 'Relance ESN',
  channel: 'email',
  tags: ['#ESN'],
  targetedTags: ['#ESN'],
  message: 'Bonjour {firstName}',
  subject: null,
  messageMode: 'asIs',
  status: 'draft',
  author: { name: { firstName: 'Alan', lastName: 'Turing' }, email: null },
  progress: { processed: 0, dismissed: 0 },
  targeted: 2,
  startedAt: null,
  stoppedAt: null,
  endedAt: null,
  dailyCap: null,
  processedToday: null,
  _links: { self: { href: `/api/campaigns/${RELANCE}`, method: 'GET' } },
  ...campaign,
})

describe('CampaignList', () => {
  it('heads its columns', async () => {
    await renderInARouter(<CampaignList campaigns={[aCampaign({})]} />)

    expect(screen.getAllByRole('columnheader').map((header) => header.textContent)).toEqual([
      'Nom',
      'Statut',
      'Canal',
      'Auteur',
      'Avancement',
    ])
  })

  it('puts the name, the status, the channel, the author and the progress each in its column', async () => {
    await renderInARouter(<CampaignList campaigns={[aCampaign({})]} />)

    const row = screen.getByRole('row', { name: /Relance ESN/ })
    expect(
      within(row)
        .getAllByRole('cell')
        .map((cell) => cell.textContent),
    ).toEqual(['Relance ESN', 'Brouillon', 'E-mail', 'Alan Turing', '0 / 2'])
  })

  it('links each name to its campaign’s page', async () => {
    await renderInARouter(<CampaignList campaigns={[aCampaign({})]} />)

    expect(screen.getByRole('link', { name: 'Relance ESN' })).toHaveAttribute('href', `/campaigns/${RELANCE}`)
  })

  it('cuts a long name with an ellipsis inside its column, whose width does not follow the name', async () => {
    const longName = 'Relance des ESN de la région Grand Est après le salon de Strasbourg 2026'
    await renderInARouter(<CampaignList campaigns={[aCampaign({ name: longName })]} />)

    const name = screen.getByRole('link', { name: longName })
    expect(name).toHaveClass('block', 'truncate')
    expect(name.closest('td')).toHaveClass('md:w-2/5', 'md:max-w-0')
  })

  it('lays each campaign on a phone as a block, its name on its own line within the screen, its headers left to the screen readers', async () => {
    await renderInARouter(<CampaignList campaigns={[aCampaign({})]} />)

    expect(screen.getByRole('table')).toHaveClass('block', 'md:table')
    expect(screen.getAllByRole('rowgroup')[0]).toHaveClass('max-md:sr-only')
    expect(screen.getByRole('row', { name: /Relance ESN/ })).toHaveClass('flex', 'flex-wrap', 'md:table-row')
    expect(screen.getByRole('link', { name: 'Relance ESN' }).closest('td')).toHaveClass('w-full', 'min-w-0')
  })
})
