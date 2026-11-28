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
  ...tags,
})

const renderTheTags = (tags: TagsOfContact) =>
  renderInARouter(<ContactTags name="Nicolas Bonnet" tags={tags} organizations={ORGANIZATIONS} />)

const tagsShown = () =>
  within(screen.getByRole('list', { name: 'Tags de Nicolas Bonnet' }))
    .queryAllByRole('link')
    .map((tag) => tag.textContent)

describe("a listed contact's tags", () => {
  it('shows the tags put by hand as chips, which open the contacts carrying them', async () => {
    await renderTheTags(tagged({ own: ['#DECIDEUR', '#TECH'] }))

    expect(tagsShown()).toEqual(['#DECIDEUR', '#TECH'])
    expect(screen.getByRole('link', { name: '#TECH' })).toHaveAttribute('href', '/contacts?tags=TECH')
  })

  it('shows the inherited tags after its own, which open the contacts carrying them', async () => {
    await renderTheTags(tagged({ own: ['#TECH'], inherited: [{ name: '#INDUSTRIE', from: [SAFRAN] }] }))

    expect(tagsShown()).toEqual(['#TECH', '#INDUSTRIE'])
    expect(screen.getByRole('link', { name: '#INDUSTRIE' })).toHaveAttribute(
      'href',
      '/contacts?tags=INDUSTRIE',
    )
  })

  it('marks an inherited tag with a building, and names the organizations it comes from', async () => {
    await renderTheTags(tagged({ own: ['#TECH'], inherited: [{ name: '#INDUSTRIE', from: [SAFRAN] }] }))

    const inherited = screen.getByRole('link', { name: '#INDUSTRIE' })
    expect(inherited.querySelector('svg.lucide-building-2')).toBeInTheDocument()
    expect(inherited).toHaveAccessibleDescription('Hérité de Safran SA')
    const own = screen.getByRole('link', { name: '#TECH' })
    expect(own.querySelector('svg')).not.toBeInTheDocument()
    expect(own).not.toHaveAccessibleDescription()
  })

  it('names each organization an inherited tag comes from', async () => {
    await renderTheTags(tagged({ inherited: [{ name: '#INDUSTRIE', from: [SAFRAN, THALES] }] }))

    expect(screen.getByRole('link', { name: '#INDUSTRIE' })).toHaveAccessibleDescription(
      'Hérité de Safran SA, Thales',
    )
  })

  it('says an inherited tag comes from an organization when the list names none of them', async () => {
    await renderTheTags(
      tagged({ inherited: [{ name: '#INDUSTRIE', from: ['0190a1c0-0000-7000-8000-000000000999'] }] }),
    )

    expect(screen.getByRole('link', { name: '#INDUSTRIE' })).toHaveAccessibleDescription(
      'Hérité d’une organisation',
    )
  })

  it('folds nothing when the contact carries no automatic tag', async () => {
    await renderTheTags(tagged({ own: ['#DECIDEUR'] }))

    expect(screen.queryByRole('button')).not.toBeInTheDocument()
  })

  it('folds the automatic tags behind their count', async () => {
    await renderTheTags(tagged({ own: ['#DECIDEUR'], automatic: ['#EMAIL', '#PHONE', '#SMS'] }))

    expect(tagsShown()).toEqual(['#DECIDEUR'])
    expect(screen.getByRole('button', { name: 'Voir les 3 tags automatiques' })).toHaveTextContent('+3')
  })

  it('unfolds the automatic tags, dimmed, after the others when their count is pressed', async () => {
    await renderTheTags(
      tagged({
        own: ['#DECIDEUR'],
        inherited: [{ name: '#INDUSTRIE', from: [SAFRAN] }],
        automatic: ['#EMAIL', '#PHONE', '#SMS'],
      }),
    )

    await userEvent.click(screen.getByRole('button', { name: 'Voir les 3 tags automatiques' }))

    expect(tagsShown()).toEqual(['#DECIDEUR', '#INDUSTRIE', '#EMAIL', '#PHONE', '#SMS'])
    const automatic = screen.getByRole('link', { name: '#SMS' })
    expect(automatic).toHaveAttribute('data-variant', 'outline')
    expect(automatic).toHaveClass('border-dashed', 'text-muted-foreground')
    const own = screen.getByRole('link', { name: '#DECIDEUR' })
    expect(own).toHaveAttribute('data-variant', 'secondary')
    expect(own).not.toHaveClass('text-muted-foreground')
    expect(screen.queryByRole('button', { name: /tags automatiques/ })).not.toBeInTheDocument()
  })
})
