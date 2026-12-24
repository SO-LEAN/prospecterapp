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

const listOf = (path: string) => LISTS.find((list) => path.startsWith(`${list}/`))

const GO = 'G'

type Alone = 'new' | 'help' | 'back'

const ALONE: Record<string, Alone> = { N: 'new', '?': 'help', Backspace: 'back' }

const THE_BROWSERS_BACK: KeyShortcut = { keys: ['Alt ←'], does: 'browserBack' }

/** The palette's shortcut, which the palette reads itself, even in a field. */
const THE_PALETTE: KeyShortcut = { keys: ['⌘K'], does: 'palette' }

export const GLOBAL_SHORTCUTS: readonly KeyShortcut[] = [
  ...PAGES.map(({ letter, does }) => ({ keys: [GO, letter], does })),
  ...Object.entries(ALONE).map(([key, does]) => ({ keys: [key], does })),
  THE_BROWSERS_BACK,
  THE_PALETTE,
]

type GlobalKey = { kind: 'going' } | { kind: 'go'; to: Page['to'] } | { kind: Alone }

type Handlers = Record<'onNew' | 'onHelp', () => void>

/**
 * They read each key before the page does, so that a page's key never answers a key the shell takes. Backspace does
 * not go back while a form on the page holds unsaved changes.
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
