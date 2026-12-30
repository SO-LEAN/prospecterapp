import { beforeAll, describe, expect, inject, it, vi } from 'vitest'
import { runTheWall } from './wall-script.ts'

/** Accounts' wall, whose published Account opened a policy of the same wall hears (test/scripted-walls.ts). */
const { page: html, data } = inject('accounts')

beforeAll(() => {
  const page = new DOMParser().parseFromString(html, 'text/html')
  for (const script of page.body.querySelectorAll('script')) script.remove()
  document.body.innerHTML = page.body.innerHTML
  vi.stubGlobal('matchMedia', () => ({ matches: true }))
  runTheWall(data)
})

/** The copy of Account opened that carries the pictogram to the policy of this wall that hears it. */
const OPENED = data.notes.findIndex(
  (note) => note.slug === 'published:AccountOpened' && note.jumps.some((jump) => jump.to !== null),
)
const OPENED_SLUG = encodeURIComponent('published:AccountOpened')

/** The post-it the link points at, whatever lanes it says are folded: a wall of many use cases opens folded. */
function pointedAt(): string | null {
  return new URLSearchParams(location.hash.slice(1)).get('at')
}

function go(hash: string): void {
  history.pushState(null, '', hash)
  dispatchEvent(new PopStateEvent('popstate', { state: { depth: 1 } }))
}

describe('a jump on the wall', () => {
  it('jumps from an event to the policy that hears it', () => {
    document.querySelector<HTMLElement>(`[data-node="${OPENED}"] button.jump`)?.click()

    expect(pointedAt()).toBe('policy:RegisterTheFounderPolicy')
  })

  it('follows a pictogram that a « +n » lists', () => {
    const jump = data.notes[OPENED]?.jumps.findIndex((candidate) => candidate.to !== null) ?? -1
    go(`#at=${OPENED_SLUG}`)
    const listed = document.createElement('span')
    listed.className = 'more-jumps'
    listed.innerHTML = `<button data-jump="${jump}" tabindex="-1"><span>Hears</span></button>`
    document.querySelector(`[data-node="${OPENED}"]`)?.append(listed)
    listed.querySelector<HTMLElement>('span')?.click()
    listed.remove()

    expect(pointedAt()).toBe('policy:RegisterTheFounderPolicy')
  })

  it('comes back from a jump with Back', async () => {
    go(`#at=${OPENED_SLUG}`)
    document.querySelector<HTMLElement>(`[data-node="${OPENED}"] button.jump`)?.click()
    const back = new Promise((resolve) => addEventListener('popstate', resolve, { once: true }))
    history.back()
    await back

    expect([
      location.hash,
      document.querySelector(`[data-node="${OPENED}"]`)?.classList.contains('pinned'),
    ]).toEqual([`#at=${OPENED_SLUG}`, true])
  })
})
