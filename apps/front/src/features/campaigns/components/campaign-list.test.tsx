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
  tags: ['#IT_SERVICES_FIRM'],
  targetedTags: ['#IT_SERVICES_FIRM'],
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
})
