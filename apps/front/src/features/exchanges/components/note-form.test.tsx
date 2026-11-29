import { cleanup, fireEvent, render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { chooseInTheSentence } from '@/test/sentence'
import type { Interlocutors } from './exchange-form'
import { NoteForm } from './note-form'

const JULIE = '0190a1c0-0000-7000-8000-000000000003'
const ROBERT = '0190a1c0-0000-7000-8000-000000000004'

type Options = { interlocutors?: Interlocutors; personId?: string | null }

function renderTheSentence(onSubmit = vi.fn().mockResolvedValue(undefined), options: Options = {}) {
  render(<NoteForm onSubmit={onSubmit} onCancel={vi.fn()} name="Atelier Neuf" {...options} />)
  return { onSubmit, user: userEvent.setup() }
}

const save = () => screen.getByRole('button', { name: /^Enregistrer/ })

describe('NoteForm', () => {
  it('proposes the organization’s only contact', () => {
    renderTheSentence(undefined, {
      interlocutors: { organization: 'Atelier Neuf', contacts: [{ id: JULIE, name: 'Julie Martin' }] },
    })

    expect(screen.getByRole('button', { name: 'Avec : Julie Martin' })).toBeInTheDocument()
  })

  it('proposes the organization itself when it has several contacts', () => {
    renderTheSentence(undefined, {
      interlocutors: {
        organization: 'Atelier Neuf',
        contacts: [
          { id: JULIE, name: 'Julie Martin' },
          { id: ROBERT, name: 'Robert Petit' },
        ],
      },
    })

    expect(screen.getByRole('button', { name: 'Avec : Atelier Neuf' })).toBeInTheDocument()
  })

  it('proposes the organization itself when a gesture for it led to the exchange', () => {
    renderTheSentence(undefined, {
      interlocutors: { organization: 'Atelier Neuf', contacts: [{ id: JULIE, name: 'Julie Martin' }] },
      personId: null,
    })

    expect(screen.getByRole('button', { name: 'Avec : Atelier Neuf' })).toBeInTheDocument()
  })

  it('proposes the contact a gesture for them led to the exchange', () => {
    renderTheSentence(undefined, {
      interlocutors: {
        organization: 'Atelier Neuf',
        contacts: [
          { id: JULIE, name: 'Julie Martin' },
          { id: ROBERT, name: 'Robert Petit' },
        ],
      },
      personId: ROBERT,
    })

    expect(screen.getByRole('button', { name: 'Avec : Robert Petit' })).toBeInTheDocument()
  })

  it('proposes a call made, now, the first time', () => {
    renderTheSentence()

    expect(screen.getByRole('button', { name: 'Canal : Appel' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Sens : Émis' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Moment : mer. 18 nov. · 9h00' })).toBeInTheDocument()
  })

  it('notes the exchange as proposed, with whom it proposes', async () => {
    const { onSubmit, user } = renderTheSentence(undefined, {
      interlocutors: { organization: 'Atelier Neuf', contacts: [{ id: JULIE, name: 'Julie Martin' }] },
    })

    await user.click(save())

    expect(onSubmit).toHaveBeenCalledWith(
      {
        channel: 'call',
        direction: 'outbound',
        occurredAt: '2026-11-18T09:00:00.000Z',
        text: null,
        missed: false,
      },
      JULIE,
      [],
    )
  })

  it('proposes again the channel and the direction of the last exchange noted', async () => {
    const { user } = renderTheSentence()
    await chooseInTheSentence(user, 'Canal', 'SMS')
    await chooseInTheSentence(user, 'Sens', 'Reçu')
    await user.click(save())
    cleanup()

    renderTheSentence()

    expect(screen.getByRole('button', { name: 'Canal : SMS' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Sens : Reçu' })).toBeInTheDocument()
  })

  it('notes a call without an answer as missed', async () => {
    const { onSubmit, user } = renderTheSentence()

    await user.click(screen.getByRole('radio', { name: 'Pas de réponse' }))
    await user.click(save())

    expect(onSubmit).toHaveBeenCalledWith(
      expect.objectContaining({ channel: 'call', missed: true }),
      null,
      [],
    )
  })

  it('asks a call’s result instead of whether it was missed', () => {
    renderTheSentence()

    expect(screen.getByRole('group', { name: 'Résultat' })).toBeInTheDocument()
    expect(screen.queryByLabelText(/Manqué/)).not.toBeInTheDocument()
  })

  it('notes the exchange on ⌘ Entrée, from its text', async () => {
    const { onSubmit, user } = renderTheSentence()

    await user.type(screen.getByLabelText(/^Texte/), 'Disponible en janvier.')
    await user.keyboard('{Meta>}{Enter}{/Meta}')

    expect(onSubmit).toHaveBeenCalledWith(
      expect.objectContaining({ text: 'Disponible en janvier.' }),
      null,
      [],
    )
  })

  it('notes the exchange on Ctrl Entrée, away from a Mac', async () => {
    const { onSubmit, user } = renderTheSentence()

    await user.click(screen.getByLabelText(/^Texte/))
    await user.keyboard('{Control>}{Enter}{/Control}')

    expect(onSubmit).toHaveBeenCalledOnce()
  })

  it('goes to the next line of the text on Entrée alone', async () => {
    const { onSubmit, user } = renderTheSentence()

    await user.type(screen.getByLabelText(/^Texte/), 'Rappeler{Enter}en janvier')

    expect(screen.getByLabelText(/^Texte/)).toHaveValue('Rappeler\nen janvier')
    expect(onSubmit).not.toHaveBeenCalled()
  })

  it('names its shortcut on its button', () => {
    renderTheSentence()

    expect(save()).toHaveAttribute('aria-keyshortcuts', 'Meta+Enter Control+Enter')
    expect(save()).toHaveTextContent('⌘ Entrée')
  })

  it('says who the exchange is with when there is nobody to choose', () => {
    renderTheSentence()

    expect(screen.getByText('avec Atelier Neuf')).toBeInTheDocument()
  })

  it('notes the exchange at the moment chosen', async () => {
    const { onSubmit, user } = renderTheSentence()

    await user.click(screen.getByRole('button', { name: /^Moment :/ }))
    fireEvent.change(screen.getByLabelText('Moment'), { target: { value: '2026-11-17T16:00' } })
    await user.click(save())

    expect(onSubmit).toHaveBeenCalledWith(
      expect.objectContaining({ occurredAt: '2026-11-17T16:00:00.000Z' }),
      null,
      [],
    )
  })

  it('refuses a moment to come', async () => {
    const { onSubmit, user } = renderTheSentence()

    await user.click(screen.getByRole('button', { name: /^Moment :/ }))
    fireEvent.change(screen.getByLabelText('Moment'), { target: { value: '2026-11-19T16:00' } })
    await user.keyboard('{Escape}')
    await user.click(save())

    expect(await screen.findByText('Un échange ne peut pas être dans le futur.')).toBeInTheDocument()
    expect(onSubmit).not.toHaveBeenCalled()
  })

  it('attaches the files chosen, one removed before saving', async () => {
    const { onSubmit, user } = renderTheSentence()
    const devis = new File(['devis'], 'devis.pdf', { type: 'application/pdf' })
    const photo = new File(['photo'], 'photo.png', { type: 'image/png' })

    await user.upload(screen.getByLabelText(/choisissez-les/), [devis, photo])
    await user.click(screen.getByRole('button', { name: 'Retirer photo.png' }))
    expect(screen.queryByText('photo.png')).not.toBeInTheDocument()
    await user.click(save())

    expect(onSubmit).toHaveBeenCalledWith(expect.anything(), null, [devis])
  })

  it('lists no file before one is chosen', () => {
    renderTheSentence()

    expect(screen.queryByRole('list')).not.toBeInTheDocument()
  })

  it('notes the exchange with the contact chosen in the sentence', async () => {
    const { onSubmit, user } = renderTheSentence(undefined, {
      interlocutors: {
        organization: 'Atelier Neuf',
        contacts: [
          { id: JULIE, name: 'Julie Martin' },
          { id: ROBERT, name: 'Robert Petit' },
        ],
      },
    })

    await chooseInTheSentence(user, 'Avec', 'Robert Petit')
    await user.click(save())

    expect(onSubmit).toHaveBeenCalledWith(expect.anything(), ROBERT, [])
  })

  it('shows what the API refuses', async () => {
    const { user } = renderTheSentence(
      vi.fn().mockRejectedValue({ status: 403, title: 'Vous ne pouvez pas noter cet échange.' }),
    )

    await user.click(save())

    expect(await screen.findByText('Vous ne pouvez pas noter cet échange.')).toBeInTheDocument()
  })

  it('cancels', async () => {
    const onCancel = vi.fn()
    render(<NoteForm onSubmit={vi.fn()} onCancel={onCancel} name="Atelier Neuf" />)

    await userEvent.click(screen.getByRole('button', { name: 'Annuler' }))

    expect(onCancel).toHaveBeenCalledOnce()
  })

  it('asks no result for a message', async () => {
    const { user } = renderTheSentence()

    await chooseInTheSentence(user, 'Canal', 'SMS')

    expect(screen.queryByRole('group', { name: 'Résultat' })).not.toBeInTheDocument()
  })

  it('notes a meeting the contact missed', async () => {
    const { onSubmit, user } = renderTheSentence()

    await chooseInTheSentence(user, 'Canal', 'Rendez-vous')
    await user.click(screen.getByLabelText(/Manqué/))
    await user.click(save())

    expect(onSubmit).toHaveBeenCalledWith(
      expect.objectContaining({ channel: 'meeting', missed: true }),
      null,
      [],
    )
  })
})
