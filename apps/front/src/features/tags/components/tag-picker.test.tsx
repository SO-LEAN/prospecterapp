import { render, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import type { SuggestedTags } from '../queries'
import { TagPicker } from './tag-picker'

const suggested: SuggestedTags = {
  families: [
    { family: 'organizationType', tags: ['#REFERRAL_PARTNER', '#IT_SERVICES_FIRM', '#SOFTWARE_VENDOR'] },
    { family: 'relationship', tags: ['#CLIENT', '#DECISION_MAKER'] },
    { family: 'technology', tags: ['#PHP', '#SYMFONY'] },
  ],
  own: ['#SALON_2026'],
  automatic: ['#EMAIL', '#PHONE', '#SMS', '#LINKEDIN', '#67', '#GRAND_EST', '#STRASBOURG'],
  geographic: ['#67', '#GRAND_EST', '#STRASBOURG'],
  ofOrganizations: [
    '#NEVER_CONTACTED',
    '#CONTACTED',
    '#IN_CONVERSATION',
    '#CUSTOMER',
    '#67',
    '#GRAND_EST',
    '#STRASBOURG',
  ],
}

function renderThePicker(carried: string[] = [], onPick = vi.fn()) {
  render(<TagPicker suggested={suggested} carried={carried} onPick={onPick} />)
  return onPick
}

const optionsOf = (group: string) =>
  within(screen.getByRole('group', { name: group }))
    .getAllByRole('option')
    .map((option) => option.textContent)

describe('the picker of a tag', () => {
  it('proposes the predefined tags by family, then those of my account, without those already carried', () => {
    renderThePicker(['#IT_SERVICES_FIRM'])

    expect(optionsOf('Type d’organisation')).toEqual(['#REFERRAL_PARTNER', '#SOFTWARE_VENDOR'])
    expect(optionsOf('Relation avec le contact')).toEqual(['#CLIENT', '#DECISION_MAKER'])
    expect(optionsOf('Technos')).toEqual(['#PHP', '#SYMFONY'])
    expect(optionsOf('Mes tags')).toEqual(['#SALON_2026'])
  })

  it('never proposes an automatic tag to put by hand', () => {
    renderThePicker()

    expect(screen.queryByRole('group', { name: 'Automatiques' })).not.toBeInTheDocument()
  })

  it('proposes the automatic tags last to search the contacts, and creates none', async () => {
    render(
      <TagPicker
        searching="contacts"
        suggested={suggested}
        carried={['#IT_SERVICES_FIRM']}
        onPick={vi.fn()}
      />,
    )

    expect(optionsOf('Automatiques')).toEqual([
      '#EMAIL',
      '#PHONE',
      '#SMS',
      '#LINKEDIN',
      '#67',
      '#GRAND_EST',
      '#STRASBOURG',
    ])
    await userEvent.type(screen.getByRole('combobox', { name: 'Tag' }), 'salon pro')
    expect(screen.queryByRole('option', { name: /Créer/ })).not.toBeInTheDocument()
  })

  it('proposes the tags of the statuses then the geographic ones last to search the organizations, and creates none', async () => {
    render(<TagPicker searching="organizations" suggested={suggested} carried={['#67']} onPick={vi.fn()} />)

    expect(optionsOf('Automatiques')).toEqual([
      '#NEVER_CONTACTED',
      '#CONTACTED',
      '#IN_CONVERSATION',
      '#CUSTOMER',
      '#GRAND_EST',
      '#STRASBOURG',
    ])
    await userEvent.type(screen.getByRole('combobox', { name: 'Tag' }), 'salon pro')
    expect(screen.queryByRole('option', { name: /Créer/ })).not.toBeInTheDocument()
  })

  it('keeps the tags matching what is typed, whatever its case, accents and mark', async () => {
    renderThePicker()

    await userEvent.type(screen.getByRole('combobox', { name: 'Tag' }), '#déci')

    expect(screen.getAllByRole('option').map((option) => option.textContent)).toEqual([
      '#DECISION_MAKER',
      'Créer « #déci »',
    ])
  })

  it('picks a tag proposed', async () => {
    const onPick = renderThePicker()

    await userEvent.click(screen.getByRole('option', { name: '#SALON_2026' }))

    expect(onPick).toHaveBeenCalledWith('#SALON_2026')
  })

  it('creates the tag typed, by its option or by Enter', async () => {
    const onPick = renderThePicker()

    await userEvent.type(screen.getByRole('combobox', { name: 'Tag' }), 'salon pro')
    await userEvent.click(screen.getByRole('option', { name: 'Créer « salon pro »' }))
    await userEvent.type(screen.getByRole('combobox', { name: 'Tag' }), 'salon pro{Enter}')

    expect(onPick.mock.calls).toEqual([['salon pro'], ['salon pro']])
  })

  it('offers no creation of a tag already proposed', async () => {
    renderThePicker()

    await userEvent.type(screen.getByRole('combobox', { name: 'Tag' }), 'it_services_firm')

    expect(screen.getAllByRole('option').map((option) => option.textContent)).toEqual(['#IT_SERVICES_FIRM'])
  })
})
