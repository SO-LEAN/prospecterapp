import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { mutationsToastingTheirRefusals } from '@/app/query-client'
import { fr } from '@/shared/i18n/fr'
import { Toaster } from '@/shared/ui/sonner'
import { myTeamQuery, type Team } from '../queries'
import { TeamSection } from './team-section'

const theApi = vi.hoisted(() => {
  const fetch = vi.fn<typeof globalThis.fetch>()
  globalThis.fetch = fetch
  return fetch
})

vi.mock('@/shared/auth/session', () => ({
  session: { accessToken: async () => null, renewedAccessToken: async () => null },
}))

afterEach(() => theApi.mockReset())

const team = (...members: Team['members']): Team => ({
  members,
  _links: { self: { href: '/api/me/team', method: 'GET' } },
})

const CAMILLE: Team['members'][number] = {
  id: '0190-camille',
  name: { firstName: 'Camille', lastName: 'Martin' },
  email: 'prospector@solean-it.io',
  picture: null,
  roles: ['prospector', 'personalData', 'administrator'],
  _links: {},
}
const LOUIS: Team['members'][number] = {
  id: '0190-louis',
  name: { firstName: 'Louis', lastName: 'Petit' },
  email: 'assistant@solean-it.io',
  picture: null,
  roles: ['prospector'],
  _links: {},
}
const NEWCOMER: Team['members'][number] = {
  id: '0190-newcomer',
  name: { firstName: null, lastName: null },
  email: 'camille@exemple.fr',
  picture: null,
  roles: ['prospector'],
  _links: {},
}

/** Louis as an administrator reads him: his roles may be changed. */
const LOUIS_TO_CHANGE: Team['members'][number] = {
  ...LOUIS,
  _links: { changeRoles: { href: '/api/me/team/members/0190-louis/roles', method: 'PATCH' } },
}

/** Louis as an administrator reads him: he may be removed, once his removal is read. */
const LOUIS_TO_REMOVE: Team['members'][number] = {
  ...LOUIS,
  _links: {
    remove: { href: '/api/me/team/members/0190-louis', method: 'DELETE' },
    removal: { href: '/api/me/team/members/0190-louis/removal', method: 'GET' },
  },
}

/** Louis as an administrator reads him: his lost second factor may be reset. */
const LOUIS_TO_RESET: Team['members'][number] = {
  ...LOUIS,
  _links: { resetSecondFactor: { href: '/api/me/team/members/0190-louis/second-factor', method: 'DELETE' } },
}

/** Opens the reset of a member's second factor from their row. */
async function openTheResetOf(user: ReturnType<typeof userEvent.setup>, name: string) {
  await user.click(
    screen.getByRole('button', { name: `Réinitialiser la double authentification de ${name}` }),
  )

  return screen.findByRole('dialog', { name: `Réinitialiser la double authentification de ${name} ?` })
}

/** The API reading Louis's removal, with what he still has in progress, then answering his removal with this team. */
function theApiRemovingLouis(inProgress: { upcomingExchanges: number; openToDos: number }, teamAfter: Team) {
  theApi.mockImplementation(async (input) => {
    const request = input as Request
    return request.method === 'GET' ? Response.json(inProgress) : Response.json(teamAfter)
  })
}

/** Opens a member's removal from their row. */
async function openTheRemovalOf(user: ReturnType<typeof userEvent.setup>, name: string) {
  await user.click(screen.getByRole('button', { name: `Retirer ${name}` }))

  return screen.getByRole('dialog', { name: `Retirer ${name} du compte ?` })
}

/** My team as an administrator reads it: it offers to invite a member. */
const myTeamToInviteInto = (...members: Team['members']): Team => ({
  members,
  _links: {
    self: { href: '/api/me/team', method: 'GET' },
    registerMember: { href: '/api/me/team/members', method: 'POST' },
  },
})

let theCache: QueryClient

/** My team as the cache keeps it once an invitation answered. */
const myTeamKept = () => theCache.getQueryData(myTeamQuery().queryKey)

/** The command sent, as the API reads it. */
async function sent() {
  const request = theApi.mock.calls[0]?.[0] as Request

  return { path: new URL(request.url).pathname, method: request.method, body: await request.clone().json() }
}

/** My team on a cache that toasts the refusals its forms do not show, as the application's does. */
function renderTheTeam(myTeam: Team) {
  theCache = new QueryClient({ mutationCache: mutationsToastingTheirRefusals() })
  render(
    <QueryClientProvider client={theCache}>
      <TeamSection team={myTeam} />
      <Toaster />
    </QueryClientProvider>,
  )
  return userEvent.setup()
}

/** Opens the invitation from the team's button. */
async function openTheInvitation(user: ReturnType<typeof userEvent.setup>) {
  await user.click(screen.getByRole('button', { name: 'Inviter un membre' }))

  return screen.getByRole('dialog', { name: 'Inviter un membre' })
}

/** Opens the change of a member's roles from their row. */
async function openTheRolesOf(user: ReturnType<typeof userEvent.setup>, name: string) {
  await user.click(screen.getByRole('button', { name: `Modifier les rôles de ${name}` }))

  return screen.getByRole('dialog', { name: `Rôles de ${name}` })
}

/** The refusal the API answers to a demotion of the account's last administrator. */
const lastAdministratorRefusal = () =>
  Response.json(
    {
      title: 'Validation Failed',
      status: 422,
      detail: 'The account needs an administrator',
      reason: 'lastAdministrator',
      violations: [
        { propertyPath: 'roles', title: 'The account needs an administrator', reason: 'lastAdministrator' },
      ],
    },
    { status: 422, headers: { 'Content-Type': 'application/problem+json' } },
  )

const theList = () => screen.getByRole('list', { name: 'Membres de l’équipe' })

/** The member shown at this place in the list, the first one first. */
function theMemberAt(place: number) {
  const member = within(theList()).getAllByRole('listitem')[place]
  if (!member) throw new Error(`No member at place ${place}`)

  return member
}

describe('TeamSection', () => {
  it('shows each member, in the order they joined, with their name, e-mail and roles', () => {
    renderTheTeam(team(CAMILLE, LOUIS))

    const camille = theMemberAt(0)
    const louis = theMemberAt(1)
    expect(within(camille).getByText('Camille Martin')).toBeInTheDocument()
    expect(within(camille).getByText('prospector@solean-it.io')).toBeInTheDocument()
    expect(
      within(camille)
        .getAllByTestId('role')
        .map((role) => role.textContent),
    ).toEqual(['Prospecteur', 'Données personnelles', 'Administrateur'])
    expect(within(louis).getByText('Louis Petit')).toBeInTheDocument()
    expect(within(louis).getByText('assistant@solean-it.io')).toBeInTheDocument()
    expect(
      within(louis)
        .getAllByTestId('role')
        .map((role) => role.textContent),
    ).toEqual(['Prospecteur'])
  })

  it('names a member who has not completed their profile yet, with the email they sign in with', () => {
    renderTheTeam(team(NEWCOMER))

    expect(within(theMemberAt(0)).getByText('Profil à compléter')).toBeInTheDocument()
    expect(within(theMemberAt(0)).getByText('camille@exemple.fr')).toBeInTheDocument()
  })

  it('offers an administrator to invite a member', () => {
    renderTheTeam(myTeamToInviteInto(CAMILLE))

    expect(screen.getByRole('button', { name: 'Inviter un membre' })).toBeInTheDocument()
  })

  it('offers no invitation to a member whose team does not link it', () => {
    renderTheTeam(team(CAMILLE))

    expect(screen.queryByRole('button', { name: 'Inviter un membre' })).not.toBeInTheDocument()
  })

  it('invites a member with the email they sign in with and the roles chosen, then keeps the team the API answers', async () => {
    const myTeamWithCamille = myTeamToInviteInto(LOUIS, NEWCOMER)
    theApi.mockResolvedValue(Response.json(myTeamWithCamille, { status: 201 }))
    const user = renderTheTeam(myTeamToInviteInto(LOUIS))

    const invitation = await openTheInvitation(user)
    await user.type(within(invitation).getByLabelText('E-mail de connexion'), 'camille@exemple.fr')
    await user.click(within(invitation).getByRole('checkbox', { name: 'Données personnelles' }))
    await user.click(within(invitation).getByRole('button', { name: 'Inviter' }))

    expect(await sent()).toEqual({
      path: '/api/me/team/members',
      method: 'POST',
      body: { email: 'camille@exemple.fr', roles: ['prospector', 'personalData'] },
    })
    expect(myTeamKept()).toEqual(myTeamWithCamille)
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
  })

  it('shows on the email field that a member already signs in with the email, and keeps the invitation open', async () => {
    theApi.mockResolvedValue(
      Response.json(
        {
          title: 'Validation Failed',
          status: 422,
          detail: 'This e-mail address is already in use',
          reason: 'loginEmailTaken',
          violations: [
            {
              propertyPath: 'email',
              title: 'This e-mail address is already in use',
              reason: 'loginEmailTaken',
            },
          ],
        },
        { status: 422, headers: { 'Content-Type': 'application/problem+json' } },
      ),
    )
    const user = renderTheTeam(myTeamToInviteInto(LOUIS))

    const invitation = await openTheInvitation(user)
    await user.type(within(invitation).getByLabelText('E-mail de connexion'), 'assistant@solean-it.io')
    await user.click(within(invitation).getByRole('button', { name: 'Inviter' }))

    expect(
      await within(invitation).findByText('Cette adresse e-mail de connexion est déjà utilisée.'),
    ).toBeInTheDocument()
    expect(within(invitation).getByLabelText('E-mail de connexion')).toHaveAttribute('aria-invalid', 'true')
    expect(screen.getAllByText('Cette adresse e-mail de connexion est déjà utilisée.')).toHaveLength(1)
  })

  it('refuses an invitation without a role before sending it', async () => {
    const user = renderTheTeam(myTeamToInviteInto(LOUIS))

    const invitation = await openTheInvitation(user)
    await user.type(within(invitation).getByLabelText('E-mail de connexion'), 'camille@exemple.fr')
    await user.click(within(invitation).getByRole('checkbox', { name: 'Prospecteur' }))
    await user.click(within(invitation).getByRole('button', { name: 'Inviter' }))

    expect(
      await within(invitation).findByText(
        'Un membre a au moins un rôle : prospecteur, données personnelles ou administrateur.',
      ),
    ).toBeInTheDocument()
    expect(within(invitation).getByRole('group', { name: 'Rôles' })).toHaveAttribute('aria-invalid', 'true')
    expect(theApi).not.toHaveBeenCalled()
  })

  it('refuses an invalid email before sending the invitation', async () => {
    const user = renderTheTeam(myTeamToInviteInto(LOUIS))

    const invitation = await openTheInvitation(user)
    await user.type(within(invitation).getByLabelText('E-mail de connexion'), 'camille')
    await user.click(within(invitation).getByRole('button', { name: 'Inviter' }))

    expect(within(invitation).getByLabelText('E-mail de connexion')).toHaveAttribute('aria-invalid', 'true')
    expect(within(invitation).getByText(fr.validation.email)).toBeInTheDocument()
    expect(theApi).not.toHaveBeenCalled()
  })

  it('shows on the roles the API’s refusal of a member without a role', async () => {
    theApi.mockResolvedValue(
      Response.json(
        {
          title: 'Validation Failed',
          status: 422,
          detail: 'A member needs at least one role: prospector, personal data or administrator',
          reason: 'memberWithoutRole',
          violations: [
            {
              propertyPath: 'roles',
              title: 'A member needs at least one role: prospector, personal data or administrator',
              reason: 'memberWithoutRole',
            },
          ],
        },
        { status: 422, headers: { 'Content-Type': 'application/problem+json' } },
      ),
    )
    const user = renderTheTeam(myTeamToInviteInto(LOUIS))

    const invitation = await openTheInvitation(user)
    await user.type(within(invitation).getByLabelText('E-mail de connexion'), 'camille@exemple.fr')
    await user.click(within(invitation).getByRole('button', { name: 'Inviter' }))

    const roles = within(invitation).getByRole('group', { name: 'Rôles' })
    expect(
      await within(roles).findByText(
        'Un membre a au moins un rôle : prospecteur, données personnelles ou administrateur.',
      ),
    ).toBeInTheDocument()
    expect(roles).toHaveAttribute('aria-invalid', 'true')
  })

  it('tells how the invited member chooses their password', async () => {
    const user = renderTheTeam(myTeamToInviteInto(LOUIS))

    const invitation = await openTheInvitation(user)

    expect(invitation).toHaveAccessibleDescription(fr.settings.team.invitation.description)
  })

  it('closes the invitation on Escape, without sending it', async () => {
    const user = renderTheTeam(myTeamToInviteInto(LOUIS))

    await openTheInvitation(user)
    await user.keyboard('{Escape}')

    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
    expect(theApi).not.toHaveBeenCalled()
  })

  it('offers an administrator to change a member’s roles, from the member’s row', () => {
    renderTheTeam(team(CAMILLE, LOUIS_TO_CHANGE))

    expect(
      within(theMemberAt(1)).getByRole('button', { name: 'Modifier les rôles de Louis Petit' }),
    ).toBeInTheDocument()
  })

  it('offers no role change on a member whose links do not offer it', () => {
    renderTheTeam(team(CAMILLE, LOUIS))

    expect(screen.queryAllByRole('button', { name: /Modifier les rôles/ })).toHaveLength(0)
  })

  it('changes a member’s roles from those they have, then keeps the team the API answers', async () => {
    const myTeamChanged = team(CAMILLE, { ...LOUIS_TO_CHANGE, roles: ['prospector', 'personalData'] })
    theApi.mockResolvedValue(Response.json(myTeamChanged))
    const user = renderTheTeam(team(CAMILLE, LOUIS_TO_CHANGE))

    const roles = await openTheRolesOf(user, 'Louis Petit')
    expect(within(roles).getByRole('checkbox', { name: 'Prospecteur' })).toBeChecked()
    expect(within(roles).getByRole('checkbox', { name: 'Données personnelles' })).not.toBeChecked()
    await user.click(within(roles).getByRole('checkbox', { name: 'Données personnelles' }))
    await user.click(within(roles).getByRole('button', { name: 'Enregistrer' }))

    expect(await sent()).toEqual({
      path: '/api/me/team/members/0190-louis/roles',
      method: 'PATCH',
      body: { roles: ['prospector', 'personalData'] },
    })
    expect(myTeamKept()).toEqual(myTeamChanged)
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
  })

  it('shows on the roles that the account keeps an administrator, and keeps the change open', async () => {
    theApi.mockResolvedValue(lastAdministratorRefusal())
    const user = renderTheTeam(team(CAMILLE, LOUIS_TO_CHANGE))

    const dialog = await openTheRolesOf(user, 'Louis Petit')
    await user.click(within(dialog).getByRole('button', { name: 'Enregistrer' }))

    const roles = within(dialog).getByRole('group', { name: 'Rôles' })
    expect(
      await within(roles).findByText(
        'Le compte garde au moins un administrateur : donnez d’abord ce rôle à un autre membre.',
      ),
    ).toBeInTheDocument()
    expect(roles).toHaveAttribute('aria-invalid', 'true')
  })

  it('offers an administrator to remove a member, from the member’s row', () => {
    renderTheTeam(team(CAMILLE, LOUIS_TO_REMOVE))

    expect(within(theMemberAt(1)).getByRole('button', { name: 'Retirer Louis Petit' })).toHaveAttribute(
      'title',
      'Retirer Louis Petit',
    )
  })

  it('offers no removal on a member whose links do not offer it', () => {
    renderTheTeam(team(CAMILLE, LOUIS))

    expect(screen.queryAllByRole('button', { name: /Retirer/ })).toHaveLength(0)
  })

  it('warns of what the member still has in progress, and of what the removal does', async () => {
    theApiRemovingLouis({ upcomingExchanges: 2, openToDos: 1 }, team(CAMILLE))
    const user = renderTheTeam(team(CAMILLE, LOUIS_TO_REMOVE))

    const removal = await openTheRemovalOf(user, 'Louis Petit')

    expect(theApi.mock.calls.map(([request]) => new URL((request as Request).url).pathname)).toEqual([
      '/api/me/team/members/0190-louis/removal',
    ])
    expect(
      await within(removal).findByText(
        'Louis Petit a encore 2 échanges planifiés à venir et 1 action à faire : gérez-les avant de le retirer.',
      ),
    ).toBeInTheDocument()
    expect(
      within(removal).getByText(
        'Ce membre ne pourra plus se connecter. Ses contacts à rattacher vous reviennent, sa page de prise de rendez-vous est fermée et ses connexions à Google sont coupées. Ce qu’il a fait reste dans l’historique.',
      ),
    ).toBeInTheDocument()
  })

  it('names only what the member still has in progress', async () => {
    theApiRemovingLouis({ upcomingExchanges: 0, openToDos: 3 }, team(CAMILLE))
    const user = renderTheTeam(team(CAMILLE, LOUIS_TO_REMOVE))

    const removal = await openTheRemovalOf(user, 'Louis Petit')

    expect(
      await within(removal).findByText(
        'Louis Petit a encore 3 actions à faire : gérez-les avant de le retirer.',
      ),
    ).toBeInTheDocument()
  })

  it('says when the member has nothing in progress', async () => {
    theApiRemovingLouis({ upcomingExchanges: 0, openToDos: 0 }, team(CAMILLE))
    const user = renderTheTeam(team(CAMILLE, LOUIS_TO_REMOVE))

    const removal = await openTheRemovalOf(user, 'Louis Petit')

    expect(await within(removal).findByText('Louis Petit n’a plus rien en cours.')).toBeInTheDocument()
  })

  it('says it reads what the member still has in progress, until the API answers', async () => {
    theApi.mockReturnValue(new Promise<Response>(() => {}))
    const user = renderTheTeam(team(CAMILLE, LOUIS_TO_REMOVE))

    const removal = await openTheRemovalOf(user, 'Louis Petit')

    expect(within(removal).getByText('Lecture de ce qui est en cours…')).toBeInTheDocument()
  })

  it('keeps the member when the removal is cancelled', async () => {
    theApiRemovingLouis({ upcomingExchanges: 0, openToDos: 0 }, team(CAMILLE))
    const user = renderTheTeam(team(CAMILLE, LOUIS_TO_REMOVE))

    const removal = await openTheRemovalOf(user, 'Louis Petit')
    await user.click(within(removal).getByRole('button', { name: 'Annuler' }))

    await vi.waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument())
    expect(theApi.mock.calls.map(([request]) => (request as Request).method)).not.toContain('DELETE')
  })

  it('removes the member once confirmed, then keeps the team the API answers', async () => {
    theApiRemovingLouis({ upcomingExchanges: 0, openToDos: 0 }, team(CAMILLE))
    const user = renderTheTeam(team(CAMILLE, LOUIS_TO_REMOVE))

    const removal = await openTheRemovalOf(user, 'Louis Petit')
    await user.click(within(removal).getByRole('button', { name: 'Retirer' }))

    const deletion = theApi.mock.calls
      .map(([request]) => request as Request)
      .find(({ method }) => method === 'DELETE')
    expect(new URL(deletion?.url ?? '').pathname).toBe('/api/me/team/members/0190-louis')
    await vi.waitFor(() => expect(myTeamKept()).toEqual(team(CAMILLE)))
  })

  it('offers an administrator to reset a member’s second factor, from the member’s row', () => {
    renderTheTeam(team(CAMILLE, LOUIS_TO_RESET))

    expect(
      within(theMemberAt(1)).getByRole('button', {
        name: 'Réinitialiser la double authentification de Louis Petit',
      }),
    ).toHaveAttribute('title', 'Réinitialiser la double authentification de Louis Petit')
  })

  it('offers no reset on a member whose links do not offer it', () => {
    renderTheTeam(team(CAMILLE, LOUIS))

    expect(screen.queryAllByRole('button', { name: /Réinitialiser/ })).toHaveLength(0)
  })

  it('says what the reset does before it is confirmed', async () => {
    const user = renderTheTeam(team(CAMILLE, LOUIS_TO_RESET))

    const reset = await openTheResetOf(user, 'Louis Petit')

    expect(
      within(reset).getByText(
        'À sa prochaine connexion, ce membre se connecte avec son seul mot de passe, puis active une nouvelle application d’authentification.',
      ),
    ).toBeInTheDocument()
    expect(theApi).not.toHaveBeenCalled()
  })

  it('resets the member’s second factor once confirmed, then keeps the team the API answers', async () => {
    theApi.mockResolvedValue(Response.json(team(CAMILLE, LOUIS)))
    const user = renderTheTeam(team(CAMILLE, LOUIS_TO_RESET))

    const reset = await openTheResetOf(user, 'Louis Petit')
    await user.click(within(reset).getByRole('button', { name: 'Réinitialiser' }))

    const deletion = theApi.mock.calls
      .map(([request]) => request as Request)
      .find(({ method }) => method === 'DELETE')
    expect(new URL(deletion?.url ?? '').pathname).toBe('/api/me/team/members/0190-louis/second-factor')
    await vi.waitFor(() => expect(myTeamKept()).toEqual(team(CAMILLE, LOUIS)))
    expect(
      await screen.findByText('La double authentification de Louis Petit est réinitialisée.'),
    ).toBeInTheDocument()
  })
})
