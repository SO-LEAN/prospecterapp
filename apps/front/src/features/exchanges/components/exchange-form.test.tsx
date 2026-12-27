import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { myAccountIs } from '@/test/my-account'
import { mySalesCalendarIs } from '@/test/my-sales-calendar'
import type { ExchangeValues } from '../schema'
import { ExchangeForm } from './exchange-form'

/** A LinkedIn message received, logged with a text: the exchange the form corrects unless told otherwise. */
const aLinkedInMessage = (): ExchangeValues => ({
  channel: 'linkedIn',
  direction: 'inbound',
  occurredAt: '2026-10-15T14:30',
  text: 'Intéressée',
  missed: false,
  personId: '',
  redacted: false,
})

function renderForm(onSubmit = vi.fn().mockResolvedValue(undefined), defaultValues = aLinkedInMessage()) {
  const queryClient = new QueryClient()
  myAccountIs(queryClient)
  mySalesCalendarIs(queryClient)
  render(
    <QueryClientProvider client={queryClient}>
      <ExchangeForm onSubmit={onSubmit} onCancel={vi.fn()} defaultValues={defaultValues} />
    </QueryClientProvider>,
  )
  return { onSubmit, user: userEvent.setup() }
}

const save = () => screen.getByRole('button', { name: 'Enregistrer' })

describe('ExchangeForm', () => {
  it('corrects a message into a Malt message received or sent, as any message', async () => {
    const { onSubmit, user } = renderForm()

    await user.click(screen.getByLabelText('Malt'))
    await user.click(screen.getByLabelText('Envoyé'))
    await user.click(save())

    expect(onSubmit).toHaveBeenCalledWith(expect.objectContaining({ channel: 'malt', direction: 'outbound' }))
  })

  it('offers to say a call, a meeting or a video call was missed, and none of the messages', async () => {
    const { onSubmit, user } = renderForm()

    for (const message of ['E-mail', 'SMS', 'LinkedIn', 'Malt', 'Autre']) {
      await user.click(screen.getByLabelText(message))
      expect(screen.queryByLabelText(/Manqué/)).not.toBeInTheDocument()
    }
    for (const agreedUpon of ['Rendez-vous', 'Visio']) {
      await user.click(screen.getByLabelText(agreedUpon))
      expect(screen.getByLabelText(/Manqué/)).toBeInTheDocument()
    }

    await user.click(screen.getByLabelText('Appel'))
    await user.click(screen.getByLabelText('Émis'))
    await user.click(screen.getByLabelText(/Manqué/))
    await user.clear(screen.getByLabelText(/Texte/))
    await user.type(screen.getByLabelText(/Texte/), 'Messagerie')
    await user.click(save())

    expect(onSubmit).toHaveBeenCalledWith(
      expect.objectContaining({ channel: 'call', direction: 'outbound', missed: true, text: 'Messagerie' }),
    )
  })

  it('names the direction in the words of the channel chosen', async () => {
    const { user } = renderForm()

    expect(screen.getByLabelText('Envoyé')).toBeInTheDocument()
    await user.click(screen.getByLabelText('Appel'))
    expect(screen.getByLabelText('Émis')).toBeInTheDocument()
    expect(screen.getByLabelText('Reçu')).toBeInTheDocument()
    await user.click(screen.getByLabelText('Visio'))
    expect(screen.getByLabelText('À mon initiative')).toBeInTheDocument()
    expect(screen.getByLabelText('À son initiative')).toBeInTheDocument()
    await user.click(screen.getByLabelText('E-mail'))
    expect(screen.getByLabelText('Envoyé')).toBeInTheDocument()
    expect(screen.getByLabelText('Reçu')).toBeInTheDocument()
  })

  it('sends a meeting that took place as not missed', async () => {
    const { onSubmit, user } = renderForm()

    await user.click(screen.getByLabelText('Rendez-vous'))
    await user.click(save())

    expect(onSubmit).toHaveBeenCalledWith(expect.objectContaining({ channel: 'meeting', missed: false }))
  })

  it('joins no file to a correction', () => {
    renderForm()

    expect(screen.queryByText('Pièces jointes')).not.toBeInTheDocument()
  })

  it('corrects the moment in the sales date picker, with no shortcut to a future day', async () => {
    const { onSubmit, user } = renderForm()

    await user.click(screen.getByLabelText('Moment'))
    expect(screen.queryByRole('group', { name: 'Raccourcis' })).not.toBeInTheDocument()
    await user.click(screen.getByRole('button', { name: 'mardi 13 octobre 2026' }))
    await user.click(screen.getByRole('button', { name: '15h00' }))
    await user.click(save())

    expect(onSubmit).toHaveBeenCalledWith(
      expect.objectContaining({ occurredAt: new Date('2026-10-13T15:00').toISOString() }),
    )
  })

  it('corrects the moment to the day and time typed', async () => {
    const { onSubmit, user } = renderForm()

    await user.click(screen.getByLabelText('Moment'))
    await user.type(screen.getByLabelText('Taper une date'), 'hier 15h{Enter}')
    await user.click(save())

    expect(screen.getByLabelText('Moment').textContent).toBe('mar. 17 nov. · 15h00')
    expect(onSubmit).toHaveBeenCalledWith(
      expect.objectContaining({ occurredAt: new Date('2026-11-17T15:00').toISOString() }),
    )
  })

  it('refuses a moment in the future', async () => {
    const { onSubmit, user } = renderForm(undefined, {
      ...aLinkedInMessage(),
      occurredAt: '2026-11-16T10:00',
    })

    await user.click(screen.getByLabelText('Moment'))
    await user.click(screen.getByRole('button', { name: 'jeudi 19 novembre 2026' }))
    await user.click(screen.getByRole('button', { name: '16h00' }))
    await user.click(save())

    expect(await screen.findByText('Un échange ne peut pas être dans le futur.')).toBeInTheDocument()
    expect(onSubmit).not.toHaveBeenCalled()
  })

  it('shows the refusal of the API on its field', async () => {
    const { user } = renderForm(
      vi.fn().mockRejectedValue({
        title: 'Validation Failed',
        status: 422,
        detail: 'A logged exchange cannot be in the future',
        violations: [
          {
            propertyPath: 'occurredAt',
            title: 'A logged exchange cannot be in the future',
            reason: 'exchangeInTheFuture',
          },
        ],
        type: 'about:blank',
      }),
    )

    await user.click(screen.getByLabelText('Rendez-vous'))
    await user.click(save())

    expect(await screen.findByText('Un échange ne peut pas être dans le futur.')).toBeInTheDocument()
  })

  it('corrects an exchange from what it was', async () => {
    const { onSubmit, user } = renderForm()

    await user.click(screen.getByLabelText('E-mail'))
    await user.click(save())

    expect(onSubmit).toHaveBeenCalledWith({
      channel: 'email',
      direction: 'inbound',
      occurredAt: new Date('2026-10-15T14:30').toISOString(),
      text: 'Intéressée',
      missed: false,
    })
  })
})
