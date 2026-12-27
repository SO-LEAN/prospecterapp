import { render, screen, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import type { OpportunityFigures as Figures } from '../queries'
import { OpportunityFigures } from './opportunity-figures'

const NO_BREAK_SPACE = ' '

/** Reporting's figures: 2 won and 3 lost, so 40 % converted; four opportunities left « Découverte ». */
const myFigures: Figures = {
  won: 2,
  lost: 3,
  conversionRate: 40,
  stages: [
    { stage: 'discovery', passages: 4, averageDays: 7 },
    { stage: 'qualification', passages: 0, averageDays: null },
    { stage: 'proposal', passages: 1, averageDays: 1.5 },
    { stage: 'clientInterviews', passages: 0, averageDays: null },
    { stage: 'negotiation', passages: 0, averageDays: null },
  ],
  lossReasons: [
    { reason: 'price', opportunities: 2 },
    { reason: 'timing', opportunities: 1 },
    { reason: 'anotherCandidateChosen', opportunities: 1 },
  ],
}

const nothingClosed: Figures = {
  ...myFigures,
  won: 0,
  lost: 0,
  conversionRate: null,
  lossReasons: [],
}

const itemsOf = (name: string) =>
  within(screen.getByRole('list', { name }))
    .getAllByRole('listitem')
    .map((item) => item.textContent)

describe('the figures of my opportunities', () => {
  it('gives the conversion rate Reporting computes, with the won and lost ones it counts', () => {
    render(<OpportunityFigures figures={myFigures} />)

    const card = screen.getByRole('region', { name: 'Opportunités' })
    expect(card.textContent).toContain(`40${NO_BREAK_SPACE}%`)
    expect(card).toHaveTextContent('taux de transformation, sur 2 gagnées et 3 perdues')
  })

  it('says that no rate exists before an opportunity is closed', () => {
    render(<OpportunityFigures figures={nothingClosed} />)

    expect(screen.getByRole('region', { name: 'Opportunités' })).toHaveTextContent(
      'Aucune opportunité close : pas encore de taux de transformation',
    )
  })

  it('gives each stage its average time in the order of the pipeline, a stage nobody left without one', () => {
    render(<OpportunityFigures figures={myFigures} />)

    expect(itemsOf('Temps moyen par étape')).toEqual([
      `Découverte${NO_BREAK_SPACE}: 7 jours`,
      `Qualification${NO_BREAK_SPACE}: —`,
      `Proposition${NO_BREAK_SPACE}: 1,5 jour`,
      `Entretiens client${NO_BREAK_SPACE}: —`,
      `Négociation${NO_BREAK_SPACE}: —`,
    ])
  })

  it('gives the loss reasons in the order Reporting gives them, each named as the loss dialog offers it, with its count', () => {
    render(<OpportunityFigures figures={myFigures} />)

    expect(itemsOf('Raisons de perte')).toEqual([
      `Prix${NO_BREAK_SPACE}: 2`,
      `Timing${NO_BREAK_SPACE}: 1`,
      `Profil retenu ailleurs${NO_BREAK_SPACE}: 1`,
    ])
  })

  it('says that no opportunity was lost yet', () => {
    render(<OpportunityFigures figures={nothingClosed} />)

    expect(screen.getByText('Aucune opportunité perdue')).toBeInTheDocument()
    expect(screen.queryByRole('list', { name: 'Raisons de perte' })).not.toBeInTheDocument()
  })
})
