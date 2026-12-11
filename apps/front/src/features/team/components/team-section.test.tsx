import { render, screen, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import type { Team } from '../queries'
import { TeamSection } from './team-section'

const team = (...members: Team['members']): Team => ({
  members,
  _links: { self: { href: '/api/me/team', method: 'GET' } },
})

const CAMILLE: Team['members'][number] = {
  name: { firstName: 'Camille', lastName: 'Martin' },
  email: 'prospector@solean-it.io',
  picture: null,
  roles: ['prospector', 'personalData', 'administrator'],
}
const LOUIS: Team['members'][number] = {
  name: { firstName: 'Louis', lastName: 'Petit' },
  email: 'assistant@solean-it.io',
  picture: null,
  roles: ['prospector'],
}
const NEWCOMER: Team['members'][number] = {
  name: { firstName: null, lastName: null },
  email: null,
  picture: null,
  roles: ['prospector'],
}

const theList = () => screen.getByRole('list', { name: 'Membres de l’équipe' })

/** The member shown at this place in the list, the first one first. */
function theMemberAt(place: number) {
  const member = within(theList()).getAllByRole('listitem')[place]
  if (!member) throw new Error(`No member at place ${place}`)

  return member
}

describe('TeamSection', () => {
  it('shows each member, in the order they joined, with their name, e-mail and roles', () => {
    render(<TeamSection team={team(CAMILLE, LOUIS)} />)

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

  it('names a member who has not completed their profile yet', () => {
    render(<TeamSection team={team(NEWCOMER)} />)

    expect(within(theMemberAt(0)).getByText('Profil à compléter')).toBeInTheDocument()
  })
})
