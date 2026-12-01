import { afterEach, describe, expect, it, vi } from 'vitest'
import { forgetTheCardsViewed, rememberTheCard, theCardsViewed } from './recently-viewed'

const STORAGE_KEY = 'prospecter.recentlyViewed'

const SAFRAN = { kind: 'organization', id: '0190a1c0-0000-7000-8000-00000000a001' } as const
const ADA = { kind: 'person', id: '0190a1c0-0000-7000-8000-00000000b001' } as const

describe('the cards viewed recently', () => {
  afterEach(() => vi.restoreAllMocks())

  it('are the cards remembered, the latest first', () => {
    rememberTheCard(SAFRAN)
    rememberTheCard(ADA)

    expect(theCardsViewed()).toEqual([ADA, SAFRAN])
  })

  it('hold a card viewed again once, first', () => {
    rememberTheCard(SAFRAN)
    rememberTheCard(ADA)
    rememberTheCard(SAFRAN)

    expect(theCardsViewed()).toEqual([SAFRAN, ADA])
  })

  it('are the five latest', () => {
    const cards = ['1', '2', '3', '4', '5', '6'].map(
      (n) => ({ kind: 'organization', id: `organization ${n}` }) as const,
    )

    for (const card of cards) rememberTheCard(card)

    expect(theCardsViewed()).toEqual(cards.slice(1).reverse())
  })

  it('are none when the tab holds text that is no list', () => {
    sessionStorage.setItem(STORAGE_KEY, 'Safran')

    expect(theCardsViewed()).toEqual([])
  })

  it('are none when the tab holds something else than a list', () => {
    sessionStorage.setItem(STORAGE_KEY, JSON.stringify({ kind: 'organization', id: SAFRAN.id }))

    expect(theCardsViewed()).toEqual([])
  })

  it.each([
    ['another kind', { kind: 'campaign', id: SAFRAN.id }],
    ['no id', { kind: 'organization' }],
    ['an id that is no text', { kind: 'organization', id: 1 }],
    ['text', 'Safran'],
    ['nothing', null],
  ])('leave out what the tab holds that is no card: %s', (_, held) => {
    sessionStorage.setItem(STORAGE_KEY, JSON.stringify([held, ADA]))

    expect(theCardsViewed()).toEqual([ADA])
  })

  it('are none once forgotten', () => {
    rememberTheCard(SAFRAN)

    forgetTheCardsViewed()

    expect(theCardsViewed()).toEqual([])
  })

  it('are none, and remembering one fails silently, when the browser keeps nothing', () => {
    vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => {
      throw new DOMException('The quota has been exceeded.', 'QuotaExceededError')
    })

    rememberTheCard(SAFRAN)

    expect(theCardsViewed()).toEqual([])
  })
})
