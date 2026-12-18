import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { withMySalesCalendar } from '@/test/my-sales-calendar'
import { renderInARouter } from '@/test/render-in-a-router'
import { chooseTheShortcut } from '@/test/sales-date-picker'
import { chooseInTheSentence } from '@/test/sentence'
import { NoteThenFollowUp } from './follow-up'

/** The plan form reads the exchanges it overlaps. There are none. */
vi.hoisted(() => {
  globalThis.fetch = async () => Response.json({ items: [], _links: { self: { href: '/', method: 'GET' } } })
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

type Props = Parameters<typeof NoteThenFollowUp>[0]

const ROBERT = '0190a1c0-0000-7000-8000-000000000004'

/** Notes a meeting, then shows what the noting offers next. */
async function renderTheNoting({ plan, toDoFor, interlocutors }: Partial<Props>) {
  const note = vi.fn(async () => undefined)
  const close = vi.fn()
  await renderInARouter(
    <QueryClientProvider client={withMySalesCalendar(new QueryClient())}>
      <NoteThenFollowUp
        name="ACME"
        note={note}
        plan={plan}
        toDoFor={toDoFor}
        interlocutors={interlocutors}
        close={close}
      />
    </QueryClientProvider>,
  )
  const user = userEvent.setup()
  await chooseInTheSentence(user, 'Canal', 'Rendez-vous')
  await user.click(screen.getByRole('button', { name: /^Enregistrer/ }))

  return { user, note, close }
}

/** The page's to-do form, which says for whom it is. */
const aToDoForm = () =>
  vi.fn((personId: string | null) => (onDone: () => void) => (
    <button type="button" onClick={onDone}>
      {`Action pour ${personId ?? 'ACME'}`}
    </button>
  ))

describe('NoteThenFollowUp', () => {
  it('asks what comes next once the exchange is logged', async () => {
    const { note, close } = await renderTheNoting({
      plan: vi.fn(async () => undefined),
      toDoFor: aToDoForm(),
    })

    expect(note).toHaveBeenCalledOnce()
    expect(await screen.findByText('Et ensuite ?')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Planifier la suite' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Ajouter une action' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Rien' })).toBeInTheDocument()
    expect(close).not.toHaveBeenCalled()
  })

  it('proposes the logged exchange’s channel again to plan what follows', async () => {
    const { user } = await renderTheNoting({ plan: vi.fn(async () => undefined) })

    await user.click(await screen.findByRole('button', { name: 'Planifier la suite' }))

    expect(screen.getByLabelText('Rendez-vous')).toBeChecked()
  })

  it('plans what follows with the same interlocutor, then closes', async () => {
    const plan = vi.fn(async () => undefined)
    const { user, close } = await renderTheNoting({ plan })

    await user.click(await screen.findByRole('button', { name: 'Planifier la suite' }))
    await chooseTheShortcut(user, 'Demain', 'Quand')
    await user.click(screen.getByRole('button', { name: 'Enregistrer' }))

    expect(plan).toHaveBeenCalledWith(expect.objectContaining({ channel: 'meeting' }), null)
    expect(close).toHaveBeenCalledOnce()
  })

  it('adds a to-do for the contact the exchange was with, then closes', async () => {
    const toDoFor = aToDoForm()
    const { user, close } = await renderTheNoting({
      toDoFor,
      interlocutors: { organization: 'ACME', contacts: [{ id: ROBERT, name: 'Robert Petit' }] },
    })

    await user.click(await screen.findByRole('button', { name: 'Ajouter une action' }))
    await user.click(screen.getByRole('button', { name: `Action pour ${ROBERT}` }))

    expect(close).toHaveBeenCalledOnce()
  })

  it('offers no to-do when none can be noted for whoever the exchange was with', async () => {
    await renderTheNoting({ plan: vi.fn(async () => undefined), toDoFor: () => undefined })

    expect(await screen.findByText('Et ensuite ?')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Ajouter une action' })).not.toBeInTheDocument()
  })

  it('offers no planning when planning is not offered', async () => {
    await renderTheNoting({ toDoFor: aToDoForm() })

    expect(await screen.findByText('Et ensuite ?')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Planifier la suite' })).not.toBeInTheDocument()
  })

  it('closes once the exchange is logged when nothing can come next', async () => {
    const { close } = await renderTheNoting({ toDoFor: () => undefined })

    expect(close).toHaveBeenCalledOnce()
    expect(screen.queryByText('Et ensuite ?')).not.toBeInTheDocument()
  })

  it('closes when nothing comes next', async () => {
    const plan = vi.fn(async () => undefined)
    const { user, close } = await renderTheNoting({ plan })

    await user.click(await screen.findByRole('button', { name: 'Rien' }))

    expect(close).toHaveBeenCalledOnce()
    expect(plan).not.toHaveBeenCalled()
  })
})
