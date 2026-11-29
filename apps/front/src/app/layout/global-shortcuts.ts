import { useNavigate } from '@tanstack/react-router'
import { useRef } from 'react'
import { inADialog, isTyping, useKeysReadBy } from '@/shared/hooks/use-shortcuts'

/** The pages that G, then their letter, lead to. */
const PAGES = [
  { letter: 'A', to: '/', does: 'goToday' },
  { letter: 'O', to: '/organizations', does: 'goOrganizations' },
  { letter: 'C', to: '/contacts', does: 'goContacts' },
  { letter: 'K', to: '/calendar', does: 'goCalendar' },
  { letter: 'M', to: '/campaigns', does: 'goCampaigns' },
  { letter: 'R', to: '/settings', does: 'goSettings' },
] as const

type Page = (typeof PAGES)[number]

/** The key that starts going to a page. */
const GO = 'G'

type GlobalKey = { kind: 'going' } | { kind: 'go'; to: Page['to'] }

/**
 * The shortcuts of every page of the shell. They read each key before the page does, so that a page's key never
 * answers a key the shell takes. They read no key while the member types or holds a modifier, or in a dialog or a
 * panel open over the page.
 */
export function useGlobalShortcuts() {
  const navigate = useNavigate()
  const read = useGlobalKeyReader()

  useKeysReadBy(
    read,
    (key) => {
      if (key.kind === 'go') void navigate({ to: key.to })
    },
    { beforeThePage: true },
  )
}

/** Reads a key, given the key before it: after G, a page's letter leads to the page. */
function useGlobalKeyReader() {
  const going = useRef(false)

  return (event: KeyboardEvent): GlobalKey | undefined => {
    const wasGoing = going.current
    going.current = false
    if (event.altKey || event.ctrlKey || event.metaKey || isTyping(event.target) || inADialog(event.target))
      return undefined
    const letter = event.key.toUpperCase()
    if (wasGoing) {
      const page = PAGES.find((candidate) => candidate.letter === letter)
      return page && { kind: 'go', to: page.to }
    }
    if (letter === GO) {
      going.current = true
      return { kind: 'going' }
    }
    return undefined
  }
}
