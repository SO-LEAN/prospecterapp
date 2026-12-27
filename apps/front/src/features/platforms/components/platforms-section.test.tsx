import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { fireEvent, render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { Toaster, toast } from 'sonner'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Platforms } from '../mutations'
import { myPlatformsQuery } from '../queries'
import { PlatformsSection } from './platforms-section'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

const links = {
  self: { href: '/api/me/platforms', method: 'GET' },
  changeMyPlatforms: { href: '/api/me/platforms', method: 'PATCH' },
}

const MALT = { address: 'https://www.malt.fr/', host: 'malt.fr' }
const COLLECTIVE = { address: 'https://collective.work/', host: 'collective.work' }
const FREE_WORK = { address: 'https://www.free-work.com/', host: 'free-work.com' }

const platforms = (...kept: Platforms['platforms']): Platforms => ({ platforms: kept, _links: links })

function renderTheSection(shown: Platforms) {
  const queryClient = new QueryClient()
  render(
    <QueryClientProvider client={queryClient}>
      <PlatformsSection platforms={shown} />
      <Toaster />
    </QueryClientProvider>,
  )

  return { user: userEvent.setup(), queryClient }
}

const sent = async () => {
  const request = theApi.mock.calls[0]?.[0] as Request

  return { path: new URL(request.url).pathname, method: request.method, body: await request.clone().json() }
}

const theList = () => screen.getByRole('list', { name: 'Mes plateformes' })

afterEach(() => {
  theApi.mockReset()
  toast.dismiss()
})

describe('PlatformsSection', () => {
  it('shows my platforms in my order, each opening in a new tab', () => {
    renderTheSection(platforms(MALT, COLLECTIVE))

    const malt = screen.getByRole('link', { name: 'Malt' })
    const collective = screen.getByRole('link', { name: 'Collective.work' })
    expect(within(theList()).getAllByRole('link')).toEqual([malt, collective])
    expect(
      [malt, collective].map((link) => [link.getAttribute('href'), link.getAttribute('target')]),
    ).toEqual([
      [MALT.address, '_blank'],
      [COLLECTIVE.address, '_blank'],
    ])
  })

  it('names a platform it does not know by its domain', () => {
    renderTheSection(
      platforms({ address: 'https://www.annuaire-xyz.com/missions', host: 'annuaire-xyz.com' }),
    )

    expect(within(theList()).getByRole('link', { name: 'annuaire-xyz.com' })).toBeInTheDocument()
  })

  it('says what the platforms are for, and how an address reads', () => {
    renderTheSection(platforms())

    expect(
      screen.getByText(/à ouvrir en un clic depuis la barre latérale\. Vous seul les voyez\.$/),
    ).toBeInTheDocument()
    expect(screen.getByRole('textbox', { name: 'Adresse de la plateforme' })).toHaveAttribute(
      'placeholder',
      'https://www.malt.fr/',
    )
  })

  it('says the list is saved', async () => {
    theApi.mockResolvedValue(Response.json(platforms()))
    const { user } = renderTheSection(platforms(MALT))

    await user.click(screen.getByRole('button', { name: 'Retirer Malt' }))

    expect(await screen.findByText('Modification enregistrée')).toBeInTheDocument()
  })

  it('stays on the page when I add a platform: the form does not submit', () => {
    renderTheSection(platforms())
    const form = screen.getByRole('button', { name: 'Ajouter' }).closest('form') as HTMLFormElement

    expect(fireEvent.submit(form)).toBe(false)
  })

  it('no longer says the address was refused once a new one is added', async () => {
    theApi.mockResolvedValueOnce(
      Response.json(
        { title: 'Validation failed', status: 422, reason: 'notAWebAddress', violations: [] },
        { status: 422, headers: { 'Content-Type': 'application/problem+json' } },
      ),
    )
    theApi.mockResolvedValueOnce(Response.json(platforms(MALT)))
    const { user } = renderTheSection(platforms())
    const address = screen.getByRole('textbox', { name: 'Adresse de la plateforme' })
    await user.type(address, 'malt')
    await user.click(screen.getByRole('button', { name: 'Ajouter' }))
    await waitFor(() => expect(address).toHaveAccessibleDescription('Ce n’est pas l’adresse d’une page web.'))

    await user.clear(address)
    await user.type(address, MALT.address)
    await user.click(screen.getByRole('button', { name: 'Ajouter' }))

    await waitFor(() => expect(address).toHaveValue(''))
    expect(address).not.toHaveAccessibleDescription()
  })

  it('says I have no platform yet', () => {
    renderTheSection(platforms())

    expect(screen.getByText('Aucune plateforme pour l’instant.')).toBeInTheDocument()
  })

  it('adds a platform at the end of my list, and shows the list as the API answers', async () => {
    theApi.mockResolvedValue(Response.json(platforms(MALT, FREE_WORK)))
    const { user, queryClient } = renderTheSection(platforms(MALT))

    await user.type(screen.getByRole('textbox', { name: 'Adresse de la plateforme' }), 'www.free-work.com/')
    await user.click(screen.getByRole('button', { name: 'Ajouter' }))

    expect(await sent()).toEqual({
      path: '/api/me/platforms',
      method: 'PATCH',
      body: { platforms: [MALT.address, 'www.free-work.com/'] },
    })
    await waitFor(() =>
      expect(queryClient.getQueryData(myPlatformsQuery().queryKey)).toEqual(platforms(MALT, FREE_WORK)),
    )
    expect(screen.getByRole('textbox', { name: 'Adresse de la plateforme' })).toHaveValue('')
  })

  it('adds nothing while the address is blank', async () => {
    const { user } = renderTheSection(platforms(MALT))

    await user.type(screen.getByRole('textbox', { name: 'Adresse de la plateforme' }), '   ')

    expect(screen.getByRole('button', { name: 'Ajouter' })).toBeDisabled()
  })

  it('says on the address why the API refused it, and keeps what I typed', async () => {
    theApi.mockResolvedValue(
      Response.json(
        {
          title: 'Validation failed',
          status: 422,
          reason: 'notAWebAddress',
          violations: [
            {
              propertyPath: 'platforms',
              title: '"malt" is not the address of a web page',
              reason: 'notAWebAddress',
              context: { link: 'malt' },
            },
          ],
        },
        { status: 422, headers: { 'Content-Type': 'application/problem+json' } },
      ),
    )
    const { user } = renderTheSection(platforms())

    await user.type(screen.getByRole('textbox', { name: 'Adresse de la plateforme' }), 'malt')
    await user.click(screen.getByRole('button', { name: 'Ajouter' }))

    const address = screen.getByRole('textbox', { name: 'Adresse de la plateforme' })
    await waitFor(() => expect(address).toHaveAccessibleDescription('Ce n’est pas l’adresse d’une page web.'))
    expect(address).toHaveValue('malt')
  })

  it('moves a platform up', async () => {
    theApi.mockResolvedValue(Response.json(platforms(COLLECTIVE, MALT)))
    const { user } = renderTheSection(platforms(MALT, COLLECTIVE))

    await user.click(screen.getByRole('button', { name: 'Monter Collective.work' }))

    expect((await sent()).body).toEqual({ platforms: [COLLECTIVE.address, MALT.address] })
  })

  it('moves a platform down', async () => {
    theApi.mockResolvedValue(Response.json(platforms(COLLECTIVE, MALT)))
    const { user } = renderTheSection(platforms(MALT, COLLECTIVE))

    await user.click(screen.getByRole('button', { name: 'Descendre Malt' }))

    expect((await sent()).body).toEqual({ platforms: [COLLECTIVE.address, MALT.address] })
  })

  it('offers to move neither the first platform up nor the last one down', () => {
    renderTheSection(platforms(MALT, COLLECTIVE))

    expect(screen.getByRole('button', { name: 'Monter Malt' })).toBeDisabled()
    expect(screen.getByRole('button', { name: 'Descendre Collective.work' })).toBeDisabled()
  })

  it('removes a platform', async () => {
    theApi.mockResolvedValue(Response.json(platforms(COLLECTIVE)))
    const { user } = renderTheSection(platforms(MALT, COLLECTIVE))

    await user.click(screen.getByRole('button', { name: 'Retirer Malt' }))

    expect((await sent()).body).toEqual({ platforms: [COLLECTIVE.address] })
  })

  it('changes nothing without the link to change my platforms', () => {
    renderTheSection({ platforms: [MALT], _links: { self: links.self } } as Platforms)

    expect(screen.getByRole('button', { name: 'Ajouter' })).toBeDisabled()
    expect(screen.getByRole('button', { name: 'Retirer Malt' })).toBeDisabled()
  })
})
