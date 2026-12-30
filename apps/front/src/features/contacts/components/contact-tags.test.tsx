import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { renderInARouter } from '@/test/render-in-a-router'
import type { TagsOfContact } from '../queries'
import { ContactTags } from './contact-tags'

const SAFRAN = '0190a1c0-0000-7000-8000-000000000101'

const THALES = '0190a1c0-0000-7000-8000-000000000102'

const ORGANIZATIONS = [
  { id: SAFRAN, name: 'Safran SA' },
  { id: THALES, name: 'Thales' },
]

const tagged = (tags: Partial<TagsOfContact>): TagsOfContact => ({
  own: [],
  inherited: [],
  automatic: [],
  toAttach: false,
  ...tags,
})

const fromHand = (name: string, ...from: string[]) => ({ name, from, geographic: false })

const fromWhereItIs = (name: string, ...from: string[]) => ({ name, from, geographic: true })

const renderTheTags = (tags: TagsOfContact) =>
  renderInARouter(<ContactTags name="Nicolas Bonnet" tags={tags} organizations={ORGANIZATIONS} />)

const tagsShown = () =>
  within(screen.getByRole('list', { name: 'Tags de Nicolas Bonnet' }))
    .queryAllByRole('link')
    .map((tag) => tag.textContent)

describe("a listed contact's tags", () => {
  it('shows the tags put by hand as chips, which open the contacts carrying them', async () => {
    await renderTheTags(tagged({ own: ['#DECISION_MAKER', '#TECH'] }))

    expect(tagsShown()).toEqual(['#DECISION_MAKER', '#TECH'])
    expect(screen.getByRole('link', { name: '#TECH' })).toHaveAttribute('href', '/contacts?tags=TECH')
  })

  it('shows the inherited tags after its own, which open the contacts carrying them', async () => {
    await renderTheTags(tagged({ own: ['#TECH'], inherited: [fromHand('#INDUSTRIE', SAFRAN)] }))

    expect(tagsShown()).toEqual(['#TECH', '#INDUSTRIE'])
    expect(screen.getByRole('link', { name: '#INDUSTRIE' })).toHaveAttribute(
      'href',
      '/contacts?tags=INDUSTRIE',
    )
  })

  it('marks an inherited tag with a building, and names the organizations it comes from', async () => {
    await renderTheTags(tagged({ own: ['#TECH'], inherited: [fromHand('#INDUSTRIE', SAFRAN)] }))

    const inherited = screen.getByRole('link', { name: '#INDUSTRIE' })
    expect(inherited.querySelector('svg.lucide-building-2')).toBeInTheDocument()
    expect(inherited).toHaveAccessibleDescription('Hérité de Safran SA')
    const own = screen.getByRole('link', { name: '#TECH' })
    expect(own.querySelector('svg')).not.toBeInTheDocument()
    expect(own).not.toHaveAccessibleDescription()
  })

  it('names each organization an inherited tag comes from', async () => {
    await renderTheTags(tagged({ inherited: [fromHand('#INDUSTRIE', SAFRAN, THALES)] }))

    expect(screen.getByRole('link', { name: '#INDUSTRIE' })).toHaveAccessibleDescription(
      'Hérité de Safran SA, Thales',
    )
  })

  it('says an inherited tag comes from an organization when the list names none of them', async () => {
    await renderTheTags(
      tagged({ inherited: [fromHand('#INDUSTRIE', '0190a1c0-0000-7000-8000-000000000999')] }),
    )

    expect(screen.getByRole('link', { name: '#INDUSTRIE' })).toHaveAccessibleDescription(
      'Hérité d’une organisation',
    )
  })

  it('folds nothing when the contact carries no automatic tag', async () => {
    await renderTheTags(tagged({ own: ['#DECISION_MAKER'] }))

    expect(screen.queryByRole('button')).not.toBeInTheDocument()
  })

  it('folds the automatic tags behind their count', async () => {
    await renderTheTags(tagged({ own: ['#DECISION_MAKER'], automatic: ['#EMAIL', '#PHONE', '#SMS'] }))

    expect(tagsShown()).toEqual(['#DECISION_MAKER'])
    expect(screen.getByRole('button', { name: 'Voir les 3 tags automatiques' })).toHaveTextContent('+3')
  })

  it('draws their count as a dashed chip, like the tags it folds, its edge in line with the column', async () => {
    await renderTheTags(tagged({ automatic: ['#EMAIL', '#PHONE', '#SMS'] }))

    const count = screen.getByRole('button', { name: 'Voir les 3 tags automatiques' })
    expect(count).toHaveAttribute('data-variant', 'outline')
    expect(count).toHaveClass('border-dashed', 'text-muted-foreground')
  })

  it('unfolds the automatic tags, dimmed, after the others when their count is pressed', async () => {
    await renderTheTags(
      tagged({
        own: ['#DECISION_MAKER'],
        inherited: [fromHand('#INDUSTRIE', SAFRAN)],
        automatic: ['#EMAIL', '#PHONE', '#SMS'],
      }),
    )

    await userEvent.click(screen.getByRole('button', { name: 'Voir les 3 tags automatiques' }))

    expect(tagsShown()).toEqual(['#DECISION_MAKER', '#INDUSTRIE', '#EMAIL', '#PHONE', '#SMS'])
    const automatic = screen.getByRole('link', { name: '#SMS' })
    expect(automatic).toHaveAttribute('data-variant', 'outline')
    expect(automatic).toHaveClass('border-dashed', 'text-muted-foreground')
    const own = screen.getByRole('link', { name: '#DECISION_MAKER' })
    expect(own).toHaveAttribute('data-variant', 'secondary')
    expect(own).not.toHaveClass('text-muted-foreground')
    expect(screen.queryByRole('button', { name: /tags automatiques/ })).not.toBeInTheDocument()
  })

  it('folds the tags for where its organizations are with the automatic tags', async () => {
    await renderTheTags(
      tagged({
        inherited: [
          fromWhereItIs('#67', SAFRAN),
          fromHand('#INDUSTRIE', SAFRAN),
          fromWhereItIs('#STRASBOURG', SAFRAN),
        ],
        automatic: ['#EMAIL'],
      }),
    )

    expect(tagsShown()).toEqual(['#INDUSTRIE'])
    expect(screen.getByRole('button', { name: 'Voir les 3 tags automatiques' })).toHaveTextContent('+3')
  })

  it('unfolds the tags for where its organizations are, dimmed and without a building, after the automatic ones', async () => {
    await renderTheTags(
      tagged({
        inherited: [fromWhereItIs('#67', SAFRAN), fromHand('#INDUSTRIE', SAFRAN)],
        automatic: ['#EMAIL'],
      }),
    )

    await userEvent.click(screen.getByRole('button', { name: 'Voir les 2 tags automatiques' }))

    expect(tagsShown()).toEqual(['#INDUSTRIE', '#EMAIL', '#67'])
    const geographic = screen.getByRole('link', { name: '#67' })
    expect(geographic).toHaveAttribute('data-variant', 'outline')
    expect(geographic).toHaveClass('border-dashed', 'text-muted-foreground')
    expect(geographic.querySelector('svg')).not.toBeInTheDocument()
    expect(geographic).not.toHaveAccessibleDescription()
  })
})
