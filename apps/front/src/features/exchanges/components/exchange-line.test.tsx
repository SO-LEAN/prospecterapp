import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { TooltipProvider } from '@/shared/ui/tooltip'
import { renderInARouter } from '@/test/render-in-a-router'
import type { Exchange, Interlocutor } from '../queries'
import { ExchangeLine } from './exchange-line'

const EXCHANGE = '0190a1c0-0000-7000-8000-000000000010'
const CAMPAIGN = '0190a1c0-0000-7000-8000-00000000ca00'
const self = { href: `/api/exchanges/${EXCHANGE}`, method: 'GET' }

const anExchange = (exchange: Partial<Exchange>): Exchange => ({
  id: EXCHANGE,
  channel: 'email',
  direction: 'outbound',
  canceller: null,
  occurredAt: '2026-10-15T12:30:00+00:00',
  status: 'done',
  durationInMinutes: null,
  text: null,
  textFlagged: false,
  textToRedact: false,
  toRedact: false,
  organizationIds: [],
  attachmentCount: 0,
  contactToAttach: false,
  bookedByLink: false,
  createdByAnAI: false,
  _links: { self },
  ...exchange,
})

const PAULINE = '0190a1c0-0000-7000-8000-00000000a000'
const pauline: Interlocutor = { kind: 'person', id: PAULINE, name: 'Pauline Martin', presence: 'present' }

const theTitle = () => document.querySelector('[data-slot="line-title"]')
const theDetails = () => document.querySelector('[data-slot="line-details"]')

/** One exchange in a timeline, the same in every one. */
describe('ExchangeLine', () => {
  it('starts with its type tile, in its status material, without an arrow', async () => {
    await renderInARouter(<ExchangeLine exchange={anExchange({ channel: 'videoCall', status: 'planned' })} />)

    const tile = screen.getByRole('img', { name: 'Visio, À venir' })
    expect(tile).toHaveClass('bg-event-video', 'text-primary-foreground')
    expect(tile.querySelector('[class*="lucide-arrow"]')).toBeNull()
    expect(tile.closest('.rounded-row')?.firstElementChild).toContainElement(tile)
  })

  it('leaves an empty space before its tile where its neighbours show their box, when asked', async () => {
    await renderInARouter(<ExchangeLine exchange={anExchange({ channel: 'call' })} keepsTheBoxColumn />)

    const line = screen.getByRole('img', { name: 'Appel, Fait' }).closest('.rounded-row')
    const box = line?.firstElementChild
    expect(box).toHaveAttribute('aria-hidden')
    expect(box).toBeEmptyDOMElement()
    expect(box).toHaveClass('size-4', 'shrink-0')
    expect(box?.nextElementSibling).toBe(screen.getByRole('img', { name: 'Appel, Fait' }))
  })

  it('says when it happens in the column the lines share', async () => {
    await renderInARouter(<ExchangeLine exchange={anExchange({})} />)

    expect(document.querySelector('time')).toHaveClass('w-24', 'shrink-0')
  })

  it('outside a feed’s timeline, sets a cancelled tile on the line itself, without a card-coloured base', async () => {
    await renderInARouter(<ExchangeLine exchange={anExchange({ channel: 'call', status: 'cancelled' })} />)

    const tile = screen.getByRole('img', { name: 'Appel, Annulé' })
    expect(tile.parentElement).toHaveClass('rounded-row')
  })

  it('on a feed’s timeline, sets its tile on a card-coloured base that hides the rule', async () => {
    await renderInARouter(
      <ExchangeLine exchange={anExchange({ channel: 'call', status: 'cancelled' })} onTheTimeline />,
    )

    expect(screen.getByRole('img', { name: 'Appel, Annulé' }).parentElement).toHaveClass(
      'relative',
      'bg-card',
    )
  })

  describe('its moment', () => {
    it('writes its day in bold, and its hour below it', async () => {
      await renderInARouter(
        <ExchangeLine
          exchange={anExchange({ channel: 'call', occurredAt: new Date(2026, 10, 16, 15, 0).toISOString() })}
        />,
      )

      expect(screen.getByText('lun. 16 nov.')).toHaveClass('font-semibold')
      expect(screen.getByText('15h00')).toHaveClass('text-xs', 'text-muted-foreground')
    })

    it('writes when an exchange to come starts and when it ends', async () => {
      await renderInARouter(
        <ExchangeLine
          exchange={anExchange({
            channel: 'meeting',
            status: 'planned',
            durationInMinutes: 30,
            occurredAt: new Date(2026, 10, 29, 18, 45).toISOString(),
          })}
        />,
      )

      expect(screen.getByText('dim. 29 nov.')).toBeInTheDocument()
      expect(screen.getByText('18h45 à 19h15')).toBeInTheDocument()
    })

    it('writes only when a cancelled exchange was to start', async () => {
      await renderInARouter(
        <ExchangeLine
          exchange={anExchange({
            channel: 'meeting',
            status: 'cancelled',
            durationInMinutes: 30,
            occurredAt: new Date(2026, 10, 29, 18, 45).toISOString(),
          })}
        />,
      )

      expect(screen.getByText('18h45')).toBeInTheDocument()
    })
  })

  describe('its title, a sentence', () => {
    it('says a call made, with whom', async () => {
      await renderInARouter(
        <ExchangeLine exchange={anExchange({ channel: 'call' })} interlocutor={pauline} />,
      )

      expect(theTitle()).toHaveTextContent(/^Appel émis avec Pauline Martin$/)
    })

    it('says a message received, from whom', async () => {
      await renderInARouter(
        <ExchangeLine
          exchange={anExchange({ channel: 'email', direction: 'inbound' })}
          interlocutor={{ ...pauline, name: 'Anaïs Andre' }}
        />,
      )

      expect(theTitle()).toHaveTextContent(/^E-mail reçu d’Anaïs Andre$/)
    })

    it('says a message sent, to whom', async () => {
      await renderInARouter(
        <ExchangeLine exchange={anExchange({ channel: 'linkedIn' })} interlocutor={pauline} />,
      )

      expect(theTitle()).toHaveTextContent(/^LinkedIn envoyé à Pauline Martin$/)
    })

    it.each<[Exchange['status'], Exchange['direction']]>([
      ['done', 'inbound'],
      ['planned', 'outbound'],
    ])('says a meeting %s, with whom, whoever took the initiative', async (status, direction) => {
      await renderInARouter(
        <ExchangeLine
          exchange={anExchange({ channel: 'meeting', status, direction })}
          interlocutor={pauline}
        />,
      )

      expect(theTitle()).toHaveTextContent(/^Rendez-vous avec Pauline Martin$/)
    })

    it('says a missed exchange was missed, and leaves whom to the line below', async () => {
      await renderInARouter(
        <ExchangeLine exchange={anExchange({ channel: 'call', status: 'missed' })} interlocutor={pauline} />,
      )

      expect(theTitle()).toHaveTextContent(/^Appel émis, manqué$/)
    })

    it.each<Exchange['status']>(['planned', 'cancelled'])(
      'says only the channel of a call that did not happen yet, %s',
      async (status) => {
        await renderInARouter(
          <ExchangeLine exchange={anExchange({ channel: 'call', status })} interlocutor={pauline} />,
        )

        expect(theTitle()).toHaveTextContent(/^Appel avec Pauline Martin$/)
      },
    )

    it('names a forgotten contact « Contact effacé »', async () => {
      await renderInARouter(
        <ExchangeLine
          exchange={anExchange({ channel: 'call' })}
          interlocutor={{ ...pauline, presence: 'forgotten' }}
        />,
      )

      expect(theTitle()).toHaveTextContent(/^Appel émis avec Contact effacé$/)
    })

    it('strikes through the name of a contact who left the organization', async () => {
      await renderInARouter(
        <ExchangeLine
          exchange={anExchange({ channel: 'call' })}
          interlocutor={{ ...pauline, presence: 'removed' }}
          organization="ACME"
        />,
      )

      expect(within(theTitle() as HTMLElement).getByText('Pauline Martin')).toHaveClass('line-through')
      expect(
        within(theTitle() as HTMLElement).getByText('(ne fait plus partie de l’organisation)'),
      ).toHaveClass('sr-only')
    })
  })

  it('shows the text of an exchange done in a tinted box, on two lines at most off a record’s timeline', async () => {
    await renderInARouter(
      <ExchangeLine
        exchange={anExchange({
          channel: 'call',
          text: 'Besoin d’un renfort TypeScript en janvier, budget à confirmer.',
        })}
      />,
    )

    expect(screen.getByText('Besoin d’un renfort TypeScript en janvier, budget à confirmer.')).toHaveClass(
      'rounded-md',
      'bg-muted',
      'line-clamp-2',
    )
  })

  it('shows the whole text of an exchange done on a record’s timeline, its line breaks kept', async () => {
    const text = 'Besoin d’un renfort TypeScript en janvier.\nBudget à confirmer avec la DSI.'
    await renderInARouter(<ExchangeLine exchange={anExchange({ channel: 'call', text })} onTheTimeline />)

    const shown = screen.getByText((_, element) => element?.tagName === 'P' && element.textContent === text)
    expect(shown).toHaveClass('rounded-md', 'bg-muted', 'whitespace-pre-wrap', 'break-words')
    expect(shown).not.toHaveClass('line-clamp-2')
  })

  it('keeps the yellow ground of a text done that may hold personal data, without the tinted box', async () => {
    await renderInARouter(
      <ExchangeLine exchange={anExchange({ channel: 'call', text: 'Rappeler Paul', textFlagged: true })} />,
    )

    expect(screen.getByText('Rappeler Paul')).not.toHaveClass('bg-muted')
    expect(screen.getByText('Rappeler Paul').parentElement).toHaveClass('bg-warning/15')
  })

  describe('one grey line for the rest', () => {
    it('is left out when there is nothing more to say', async () => {
      await renderInARouter(<ExchangeLine exchange={anExchange({})} interlocutor={pauline} />)

      expect(theDetails()).toBeNull()
    })

    it('says who did not answer a missed call', async () => {
      await renderInARouter(
        <ExchangeLine exchange={anExchange({ channel: 'call', status: 'missed' })} interlocutor={pauline} />,
      )

      expect(theDetails()).toHaveTextContent(/^Pauline Martin n’a pas répondu$/)
    })

    it.each<Exchange['channel']>(['meeting', 'videoCall'])(
      'says who did not come to a missed %s',
      async (channel) => {
        await renderInARouter(
          <ExchangeLine exchange={anExchange({ channel, status: 'missed' })} interlocutor={pauline} />,
        )

        expect(theDetails()).toHaveTextContent(/^Pauline Martin n’est pas venu$/)
      },
    )

    it('says the contact did not answer, on the card of the contact, which names no one', async () => {
      await renderInARouter(<ExchangeLine exchange={anExchange({ channel: 'call', status: 'missed' })} />)

      expect(theDetails()).toHaveTextContent(/^Le contact n’a pas répondu$/)
    })

    it.each([
      ['https://meet.google.com/abc-defg-hij', 'Lien Meet'],
      ['https://teams.microsoft.com/l/meetup-join/19%3a', 'Lien Teams'],
      ['https://us02web.zoom.us/j/123', 'Lien Zoom'],
      ['https://visio.example.com/salle', 'Lien de visio'],
    ])('says a video call has its link, %s, by its service', async (link, said) => {
      await renderInARouter(
        <ExchangeLine exchange={anExchange({ channel: 'videoCall', status: 'planned', link })} />,
      )

      expect(theDetails()).toHaveTextContent(new RegExp(`^${said}$`))
    })

    it('starts with the organization of whom it is with, when the timeline knows it', async () => {
      await renderInARouter(
        <ExchangeLine
          exchange={anExchange({ channel: 'call', attachmentCount: 2 })}
          interlocutor={pauline}
          organization="Renault Group"
        />,
      )

      expect(theDetails()).toHaveTextContent(/^Renault Group · 2 pièces jointes$/)
      expect(screen.getAllByText(/Pauline Martin/)).toHaveLength(1)
    })

    it('says it was imported from Gmail, and how many files are attached to it', async () => {
      await renderInARouter(
        <ExchangeLine
          exchange={anExchange({ direction: 'inbound', importedFrom: 'google', attachmentCount: 1 })}
          interlocutor={pauline}
        />,
      )

      expect(theDetails()).toHaveTextContent(/^Importé de Gmail · 1 pièce jointe$/)
      expect(theDetails()).toHaveClass('truncate', 'text-muted-foreground')
    })

    it('says Gmail there only, without its logo beside the title', async () => {
      await renderInARouter(<ExchangeLine exchange={anExchange({ importedFrom: 'google' })} />)

      expect(screen.queryByRole('img', { name: 'Importé de Gmail' })).not.toBeInTheDocument()
    })

    it('says where an exchange to come is held, then its agenda', async () => {
      await renderInARouter(
        <ExchangeLine
          exchange={anExchange({
            channel: 'meeting',
            status: 'planned',
            place: 'Paris 15e',
            text: 'ordre du jour : périmètre de la mission',
          })}
        />,
      )

      expect(theDetails()).toHaveTextContent(/^Paris 15e · ordre du jour : périmètre de la mission$/)
      expect(screen.getAllByText(/ordre du jour/)).toHaveLength(1)
    })

    it.each<[string, Partial<Exchange>, string]>([
      ['may hold personal data', { textFlagged: true }, 'Peut contenir des données personnelles'],
      [
        'is to make conform',
        { textToRedact: true, toRedact: true },
        'Ce contact a été effacé (RGPD) : retouchez ce contenu pour le rendre conforme.',
      ],
    ])('keeps the yellow ground of an agenda that %s, out of the grey line', async (_, flags, warning) => {
      await renderInARouter(
        <ExchangeLine
          exchange={anExchange({ channel: 'call', status: 'planned', text: 'Rappeler Paul', ...flags })}
        />,
      )

      expect(screen.getByText(warning)).toBeInTheDocument()
      expect(screen.getByText('Rappeler Paul')).not.toHaveAttribute('data-slot', 'line-details')
    })
  })

  it('leads to the campaign of the exchange when the api links it', async () => {
    await renderInARouter(
      <ExchangeLine
        exchange={anExchange({
          campaign: { id: CAMPAIGN, name: 'Relance' },
          _links: { self, campaign: { href: `/api/campaigns/${CAMPAIGN}`, method: 'GET' } },
        })}
      />,
    )

    expect(theDetails()).toHaveTextContent(/^Campagne « Relance »$/)
    expect(
      within(theDetails() as HTMLElement).getByRole('link', { name: /^Campagne\s«\sRelance\s»$/ }),
    ).toHaveAttribute('href', `/campaigns/${CAMPAIGN}`)
  })

  it('names its campaign in the grey line only, without a badge that a phone cannot fit', async () => {
    await renderInARouter(
      <ExchangeLine exchange={anExchange({ campaign: { id: CAMPAIGN, name: 'QA #218 plafond' } })} />,
    )

    expect(screen.getAllByText(/QA #218 plafond/)).toEqual([
      within(theDetails() as HTMLElement).getByText(/QA #218 plafond/),
    ])
  })

  it('shows its whole grey line on hover when a phone cuts off its campaign', async () => {
    await renderInARouter(
      <ExchangeLine
        exchange={anExchange({
          importedFrom: 'google',
          attachmentCount: 2,
          campaign: { id: CAMPAIGN, name: 'QA #218 plafond' },
          _links: { self, campaign: { href: `/api/campaigns/${CAMPAIGN}`, method: 'GET' } },
        })}
        organization="Babbage & Co SAS"
      />,
    )

    expect(theDetails()).toHaveAttribute(
      'title',
      expect.stringMatching(
        /^Babbage & Co SAS · Importé de Gmail · 2 pièces jointes · Campagne\s«\sQA #218 plafond\s»$/,
      ),
    )
  })

  it('carries the markers its fields give', async () => {
    await renderInARouter(
      <ExchangeLine
        exchange={anExchange({
          createdByAnAI: true,
          importedFrom: 'google',
          bookedByLink: true,
          contactToAttach: true,
          toRedact: true,
        })}
      />,
    )

    expect(screen.getByTitle('Créé par une IA')).toHaveTextContent('IA')
    expect(screen.getByRole('img', { name: 'Réservé par lien' })).toBeInTheDocument()
    expect(screen.getByText('À rattacher')).toBeInTheDocument()
    expect(screen.getByText('À mettre en conformité')).toBeInTheDocument()
  })

  it('carries no marker its fields do not give', async () => {
    await renderInARouter(<ExchangeLine exchange={anExchange({})} />)

    expect(screen.queryByTitle('Créé par une IA')).not.toBeInTheDocument()
    expect(screen.queryByRole('img', { name: 'Importé de Gmail' })).not.toBeInTheDocument()
    expect(screen.queryByRole('img', { name: 'Réservé par lien' })).not.toBeInTheDocument()
    expect(screen.queryByText('À rattacher')).not.toBeInTheDocument()
    expect(screen.queryByText('À mettre en conformité')).not.toBeInTheDocument()
  })

  it('opens its detail by a click on the line, named by its moment and its title', async () => {
    const onOpen = vi.fn()
    await renderInARouter(
      <ExchangeLine
        exchange={anExchange({
          channel: 'call',
          status: 'planned',
          occurredAt: new Date(2026, 10, 16, 14, 30).toISOString(),
        })}
        interlocutor={pauline}
        organization="Renault Group"
        onOpen={onOpen}
      />,
    )

    await userEvent.click(
      screen.getByRole('button', { name: 'lun. 16 nov. 14h30 Appel avec Pauline Martin' }),
    )

    expect(onOpen).toHaveBeenCalledOnce()
  })

  it('keeps its actions apart from what opens its detail', async () => {
    const onOpen = vi.fn()
    const act = vi.fn()
    await renderInARouter(
      <ExchangeLine
        exchange={anExchange({})}
        onOpen={onOpen}
        actions={
          <button type="button" onClick={act}>
            Agir
          </button>
        }
      />,
    )

    await userEvent.click(screen.getByRole('button', { name: 'Agir' }))

    expect(act).toHaveBeenCalledOnce()
    expect(onOpen).not.toHaveBeenCalled()
  })

  it('keeps its text legible beside its gestures, which go below it when the line is too narrow for both', async () => {
    await renderInARouter(
      <ExchangeLine
        exchange={anExchange({ channel: 'call' })}
        interlocutor={pauline}
        actions={<button type="button">Agir</button>}
      />,
    )
    const line = theTitle()?.closest('.rounded-row')
    const text = theTitle()?.closest('p')?.parentElement

    expect(line).toHaveClass('@container', 'flex-wrap')
    expect(text).toHaveClass('flex-1', '@md:basis-56')
  })

  it('shows its gestures on hover and on keyboard focus, and always on a touch screen, when asked to', async () => {
    await renderInARouter(
      <ExchangeLine
        exchange={anExchange({})}
        actions={<button type="button">Agir</button>}
        gesturesOnHover
      />,
    )

    const gestures = screen.getByRole('button', { name: 'Agir' }).parentElement
    expect(gestures).toHaveClass(
      'opacity-0',
      'group-hover/line:opacity-100',
      'group-focus-within/line:opacity-100',
      'pointer-coarse:opacity-100',
    )
    expect(gestures?.closest('.rounded-row')).toHaveClass('group/line')
  })

  it('keeps its gestures in sight otherwise', async () => {
    await renderInARouter(
      <ExchangeLine exchange={anExchange({})} actions={<button type="button">Agir</button>} />,
    )

    expect(screen.getByRole('button', { name: 'Agir' }).parentElement).not.toHaveClass('opacity-0')
  })

  it('puts its gestures on their own line, to the right, on a narrow line', async () => {
    await renderInARouter(
      <ExchangeLine exchange={anExchange({})} actions={<button type="button">Agir</button>} />,
    )

    expect(screen.getByRole('button', { name: 'Agir' }).parentElement).toHaveClass(
      'basis-full',
      'justify-end',
      '@md:basis-auto',
      '@md:ml-auto',
    )
  })

  it('strikes through a cancelled exchange, and says who cancelled it', async () => {
    await renderInARouter(
      <ExchangeLine
        exchange={anExchange({
          channel: 'call',
          status: 'cancelled',
          canceller: 'contact',
          occurredAt: new Date(2026, 10, 16, 14, 30).toISOString(),
        })}
      />,
    )

    expect(screen.getByText('lun. 16 nov.').closest('time')).toHaveClass('line-through')
    expect(theTitle()).toHaveClass('line-through')
    expect(theDetails()).toHaveTextContent(/^Annulé par le contact$/)
    expect(screen.getAllByText(/Annulé par le contact/)).toHaveLength(1)
  })

  it('strikes through nothing on an exchange done, and names no one who cancelled it', async () => {
    await renderInARouter(
      <ExchangeLine
        exchange={anExchange({ channel: 'call', occurredAt: new Date(2026, 10, 16, 14, 30).toISOString() })}
      />,
    )

    expect(screen.getByText('lun. 16 nov.').closest('time')).not.toHaveClass('line-through')
    expect(theTitle()).not.toHaveClass('line-through')
    expect(screen.queryByText(/Annulé par/)).not.toBeInTheDocument()
  })

  it('hatches only the tile of a missed exchange in red', async () => {
    await renderInARouter(<ExchangeLine exchange={anExchange({ channel: 'call', status: 'missed' })} />)

    expect(screen.getByRole('img', { name: 'Appel, Manqué' })).toHaveClass('missed-hatching')
    expect(theTitle()?.closest('.rounded-row')).not.toHaveClass('missed-hatching')
  })

  it('warns that its files are still to make conform once its contact is forgotten', async () => {
    await renderInARouter(<ExchangeLine exchange={anExchange({ toRedact: true, attachmentCount: 1 })} />)

    expect(
      screen.getByText('Ce contact a été effacé (RGPD) : retouchez ce contenu pour le rendre conforme.'),
    ).toBeInTheDocument()
  })

  it('warns once only when its text is the one to make conform', async () => {
    await renderInARouter(
      <ExchangeLine exchange={anExchange({ toRedact: true, textToRedact: true, text: 'Rappeler Paul' })} />,
    )

    expect(
      screen.getAllByText('Ce contact a été effacé (RGPD) : retouchez ce contenu pour le rendre conforme.'),
    ).toHaveLength(1)
  })

  it('says the campaign of the exchange was erased', async () => {
    await renderInARouter(<ExchangeLine exchange={anExchange({ campaign: { id: CAMPAIGN, name: null } })} />)

    expect(screen.getByText('Campagne effacée')).toBeInTheDocument()
  })

  it('leads nowhere from an erased campaign, even with its link', async () => {
    await renderInARouter(
      <ExchangeLine
        exchange={anExchange({
          campaign: { id: CAMPAIGN, name: null },
          _links: { self, campaign: { href: `/api/campaigns/${CAMPAIGN}`, method: 'GET' } },
        })}
      />,
    )

    expect(theDetails()).toHaveTextContent(/^Campagne effacée$/)
    expect(screen.queryByRole('link', { name: 'Campagne effacée' })).not.toBeInTheDocument()
  })

  describe('at a glance', () => {
    const SAID = 'Besoin d’un renfort TypeScript en janvier, budget à confirmer.'

    const renderAtAGlance = (exchange: Exchange) =>
      renderInARouter(
        <TooltipProvider>
          <ExchangeLine exchange={exchange} atAGlance />
        </TooltipProvider>,
      )

    it('keeps the text of an exchange done out of the line', async () => {
      await renderAtAGlance(anExchange({ channel: 'call', text: SAID }))

      expect(screen.queryByText(SAID)).not.toBeInTheDocument()
    })

    it('says nothing more on a grey line, not even the agenda of an exchange called off', async () => {
      await renderAtAGlance(
        anExchange({ status: 'cancelled', canceller: 'contact', place: 'Lyon', text: SAID }),
      )

      expect(theDetails()).toBeNull()
    })

    it('carries no marker', async () => {
      await renderAtAGlance(anExchange({ createdByAnAI: true, contactToAttach: true }))

      expect(screen.queryByTitle('Créé par une IA')).not.toBeInTheDocument()
      expect(screen.queryByText('À rattacher')).not.toBeInTheDocument()
    })
    it('shows the text of an exchange in a tooltip, once the pointer is over its icon', async () => {
      await renderAtAGlance(anExchange({ channel: 'call', text: SAID }))

      await userEvent.hover(screen.getByRole('button', { name: 'Texte de l’échange' }))

      expect((await screen.findByRole('tooltip')).textContent).toBe(SAID)
    })
    it('shows the text of an exchange in a tooltip, once its icon takes the focus', async () => {
      await renderAtAGlance(anExchange({ channel: 'call', text: SAID }))

      await userEvent.tab()

      expect(screen.getByRole('button', { name: 'Texte de l’échange' })).toHaveFocus()
      expect(await screen.findByRole('tooltip')).toHaveTextContent(SAID)
    })

    it('shows no text icon for an exchange without a text', async () => {
      await renderAtAGlance(anExchange({ channel: 'call', text: null }))

      expect(screen.queryByRole('button', { name: 'Texte de l’échange' })).not.toBeInTheDocument()
    })
    it('names the warning of a text that may hold personal data before the text, in its tooltip', async () => {
      await renderAtAGlance(anExchange({ channel: 'call', text: 'Rappeler Paul', textFlagged: true }))

      await userEvent.hover(screen.getByRole('button', { name: 'Texte de l’échange' }))

      expect(await screen.findByRole('tooltip')).toHaveTextContent(
        /^Peut contenir des données personnelles.*Rappeler Paul$/,
      )
    })
    it('names the warning of a text still to redact before the text, in its tooltip', async () => {
      await renderAtAGlance(anExchange({ channel: 'call', text: 'Rappeler Paul', textToRedact: true }))

      await userEvent.hover(screen.getByRole('button', { name: 'Texte de l’échange' }))

      expect(await screen.findByRole('tooltip')).toHaveTextContent(
        /^Ce contact a été effacé \(RGPD\) : retouchez ce contenu pour le rendre conforme\.Rappeler Paul$/,
      )
    })
  })
})
