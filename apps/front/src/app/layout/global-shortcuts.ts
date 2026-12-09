import { useLocation, useNavigate } from '@tanstack/react-router'
import { useRef } from 'react'
import { holdsUnsavedChanges } from '@/shared/forms/guarded-form'
import { useGoBack } from '@/shared/hooks/use-go-back'
import {
  isTyping,
  type KeyShortcut,
  keyNamed,
  overThePage,
  useKeysReadBy,
} from '@/shared/hooks/use-shortcuts'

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

/** The lists that Backspace leads to from a card or a creation page when the tab opened on it. */
const LISTS = ['/organizations', '/contacts', '/campaigns'] as const

/** The list a card or a creation page belongs to, as its breadcrumb leads to it. */
const listOf = (path: string) => LISTS.find((list) => path.startsWith(`${list}/`))

/** The key that starts going to a page. */
const GO = 'G'

/** What a key does alone. */
type Alone = 'new' | 'help' | 'back'

/** The keys that act alone, with no G before them. */
const ALONE: Record<string, Alone> = { N: 'new', '?': 'help', Backspace: 'back' }

/** The browser's own key to go back, which the help recalls beside Backspace. */
const THE_BROWSERS_BACK: KeyShortcut = { keys: ['Alt ←'], does: 'browserBack' }

/** The palette's shortcut, which the palette reads itself, even in a field. */
const THE_PALETTE: KeyShortcut = { keys: ['⌘K'], does: 'palette' }

/** The shell's shortcuts on every page, as the help lists them. */
export const GLOBAL_SHORTCUTS: readonly KeyShortcut[] = [
  ...PAGES.map(({ letter, does }) => ({ keys: [GO, letter], does })),
  ...Object.entries(ALONE).map(([key, does]) => ({ keys: [key], does })),
  THE_BROWSERS_BACK,
  THE_PALETTE,
]

type GlobalKey = { kind: 'going' } | { kind: 'go'; to: Page['to'] } | { kind: Alone }

type Handlers = Record<'onNew' | 'onHelp', () => void>

/**
 * The shell's shortcuts, on every page. They read each key before the page does, so that a page's key never
 * answers a key the shell takes. They read no key while the member types or holds a modifier, or in a dialog or a
 * panel open over the page. Backspace does not go back while a form on the page holds unsaved changes.
 */
export function useGlobalShortcuts({ onNew, onHelp }: Handlers) {
  const navigate = useNavigate()
  const { pathname } = useLocation()
  const list = listOf(pathname)
  const goBack = useGoBack(() => {
    if (list) void navigate({ to: list })
  })
  const read = useGlobalKeyReader()

  useKeysReadBy(
    read,
    (key) => {
      if (key.kind === 'go') void navigate({ to: key.to })
      if (key.kind === 'new') onNew()
      if (key.kind === 'help') onHelp()
      if (key.kind === 'back' && !holdsUnsavedChanges()) goBack()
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
    if (event.altKey || event.ctrlKey || event.metaKey || isTyping(event.target) || overThePage(event.target))
      return undefined
    const key = keyNamed(event.key)
    if (wasGoing) {
      const page = PAGES.find(({ letter }) => letter === key)
      return page && { kind: 'go', to: page.to }
    }
    if (key === GO) {
      going.current = true
      return { kind: 'going' }
    }
    const alone = ALONE[key]
    return alone && { kind: alone }
  }
}
