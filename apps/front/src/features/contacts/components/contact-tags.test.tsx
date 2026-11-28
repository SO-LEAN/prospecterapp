import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { renderInARouter } from '@/test/render-in-a-router'
import { ContactTags } from './contact-tags'

const AUTOMATIC = ['#EMAIL', '#PHONE', '#SMS', '#LINKEDIN', '#ALSACE']

const tagsShown = () =>
  within(screen.getByRole('list', { name: 'Tags de Nicolas Bonnet' }))
    .queryAllByRole('link')
    .map((tag) => tag.textContent)

describe("a listed contact's tags", () => {
  it('shows the tags put by hand as chips, which open the contacts carrying them', async () => {
    await renderInARouter(
      <ContactTags name="Nicolas Bonnet" tags={['#DECIDEUR', '#TECH']} automatic={AUTOMATIC} />,
    )

    expect(tagsShown()).toEqual(['#DECIDEUR', '#TECH'])
    expect(screen.getByRole('link', { name: '#TECH' })).toHaveAttribute('href', '/contacts?tags=TECH')
  })

  it('folds nothing when the contact carries no automatic tag', async () => {
    await renderInARouter(<ContactTags name="Nicolas Bonnet" tags={['#DECIDEUR']} automatic={AUTOMATIC} />)

    expect(screen.queryByRole('button')).not.toBeInTheDocument()
  })

  it('folds the automatic tags behind their count', async () => {
    await renderInARouter(
      <ContactTags
        name="Nicolas Bonnet"
        tags={['#DECIDEUR', '#EMAIL', '#PHONE', '#SMS']}
        automatic={AUTOMATIC}
      />,
    )

    expect(tagsShown()).toEqual(['#DECIDEUR'])
    expect(screen.getByRole('button', { name: 'Voir les 3 tags automatiques' })).toHaveTextContent('+3')
  })

  it('unfolds the automatic tags, dimmed, when their count is pressed', async () => {
    await renderInARouter(
      <ContactTags
        name="Nicolas Bonnet"
        tags={['#DECIDEUR', '#EMAIL', '#PHONE', '#SMS']}
        automatic={AUTOMATIC}
      />,
    )

    await userEvent.click(screen.getByRole('button', { name: 'Voir les 3 tags automatiques' }))

    expect(tagsShown()).toEqual(['#DECIDEUR', '#EMAIL', '#PHONE', '#SMS'])
    const automatic = screen.getByRole('link', { name: '#SMS' })
    expect(automatic).toHaveAttribute('data-variant', 'outline')
    expect(automatic).toHaveClass('border-dashed', 'text-muted-foreground')
    const own = screen.getByRole('link', { name: '#DECIDEUR' })
    expect(own).toHaveAttribute('data-variant', 'secondary')
    expect(own).not.toHaveClass('text-muted-foreground')
    expect(screen.queryByRole('button', { name: /tags automatiques/ })).not.toBeInTheDocument()
  })
})
