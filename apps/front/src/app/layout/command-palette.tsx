import { useInfiniteQuery, useQueries, useQuery } from '@tanstack/react-query'
import { useNavigate } from '@tanstack/react-router'
import type { TFunction } from 'i18next'
import { Building2, type LucideIcon, SlidersHorizontal, UserPlus, UserRound } from 'lucide-react'
import { type KeyboardEvent as KeyPressed, useEffect, useEffectEvent, useState } from 'react'
import { useTranslation } from 'react-i18next'
import {
  GestureOnTheResult,
  NOTHING_OFFERED,
  type Offered,
  type ResultGesture,
  type Started,
  useGesturesOffered,
} from '@/app/gestures/gesture-on-the-result'
import type { Account } from '@/features/account/mutations'
import { accountQuery } from '@/features/account/queries'
import {
  type Contact,
  type ContactInList,
  callerQuery,
  contactQuery,
  contactSlicesQuery,
  fullNameOf,
} from '@/features/contacts/queries'
import type { Chosen } from '@/features/exchanges/components/with-the-chosen'
import {
  nameOfTheOrganization,
  type OrganizationInList,
  type OrganizationSummary,
  organizationQuery,
  organizationSlicesQuery,
} from '@/features/organizations/queries'
import { useDebouncedValue } from '@/shared/hooks/use-debounced-value'
import { Command, CommandGroup, CommandInput, CommandItem, CommandList } from '@/shared/ui/command'
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/shared/ui/dialog'
import { Kbd } from '@/shared/ui/kbd'
import { MAIN_ENTRIES, reaches } from './navigation'
import { type CardViewed, theCardsViewed } from './recently-viewed'

type Entry = (typeof MAIN_ENTRIES)[number]

type Page = {
  to: Entry['to'] | '/settings'
  label: Entry['label'] | 'nav.settings'
  icon: LucideIcon
  /** Offered only when my account carries this link, as in the sidebar. */
  link?: keyof Account['_links']
}

/** The pages the palette leads to: the sidebar's. */
const PAGES: Page[] = [...MAIN_ENTRIES, { to: '/settings', label: 'nav.settings', icon: SlidersHorizontal }]

type Props = { open: boolean; onOpenChange: (open: boolean) => void }

/**
 * The ⌘K palette: from any page, it finds an organization, a contact or a page, and goes there. On the active
 * organization or contact, it also starts a gesture: an exchange to note or to plan, or a to-do to note.
 */
export function CommandPalette({ open, onOpenChange }: Props) {
  const { t } = useTranslation()
  usePaletteShortcut(() => onOpenChange(true))
  const [started, setStarted] = useState<Started | null>(null)

  return (
    <>
      <Dialog open={open} onOpenChange={onOpenChange}>
        <DialogContent showCloseButton={false} className="gap-0 overflow-hidden p-0 sm:max-w-xl">
          <DialogTitle className="sr-only">{t('palette.title')}</DialogTitle>
          <Search
            onChosen={() => onOpenChange(false)}
            onGesture={(gesture) => {
              onOpenChange(false)
              setStarted(gesture)
            }}
          />
          <footer className="flex flex-wrap items-center gap-x-3 gap-y-1 border-t px-4 py-2 text-muted-foreground text-xs">
            <span className="flex items-center gap-1">
              <Kbd>{t('palette.keys.up')}</Kbd>
              <Kbd>{t('palette.keys.down')}</Kbd>
              {t('palette.keys.move')}
            </span>
            <span className="flex items-center gap-1">
              <Kbd>{t('palette.keys.enter')}</Kbd>
              {t('palette.keys.open')}
            </span>
            <DialogDescription className="ml-auto text-xs">{t('palette.help')}</DialogDescription>
          </footer>
        </DialogContent>
      </Dialog>
      <GestureOnTheResult started={started} onClose={() => setStarted(null)} />
    </>
  )
}

type OnChosen = { onChosen: () => void }

/** Each gesture on the active result, its label and its key, pressed with Alt so that a letter typed in the field stays a letter. */
const GESTURES = [
  { gesture: 'note', label: 'palette.gestures.note', key: 'L' },
  { gesture: 'plan', label: 'palette.gestures.plan', key: 'P' },
  { gesture: 'toDo', label: 'palette.gestures.toDo', key: 'A' },
] as const satisfies { gesture: ResultGesture; label: string; key: string }[]

/** The gesture a key pressed with Alt alone starts, if any. Windows reports AltGr as Ctrl and Alt. */
function gestureOf(event: KeyPressed) {
  if (!event.altKey || event.ctrlKey || event.metaKey) return undefined
  return GESTURES.find(({ key }) => key === letterOf(event))?.gesture
}

/**
 * The characters macOS's Option composes with the gestures' letters, on the American and French layouts. The key's
 * code would not do: it names the key's position on a QWERTY keyboard, and a French Mac has its Q where QWERTY has
 * its A.
 */
const COMPOSED_BY_OPTION: Record<string, string> = { '¬': 'L', π: 'P', å: 'A', æ: 'A' }

/** The letter of a key pressed with Alt, or the one Option composed a character with. */
function letterOf(event: KeyPressed) {
  return /^[a-z]$/i.test(event.key) ? event.key.toUpperCase() : COMPOSED_BY_OPTION[event.key]
}

/** The gestures, in their order, that a result offers. */
const theOffered = (offered: Offered) => GESTURES.filter(({ gesture }) => offered[gesture])

/**
 * The two searches the lists run, sent together once the member pauses their typing, then the pages whose names
 * start like the text. What is chosen opens.
 */
function Search({ onChosen, onGesture }: OnChosen & { onGesture: (started: Started) => void }) {
  const { t } = useTranslation()
  const [text, setText] = useState('')
  const [active, setActive] = useState('')
  const q = useDebouncedValue(text.trim())
  const found = useFound(q)
  const caller = useCaller(q)
  const viewed = useViewed()
  const nothingTyped = text.trim() === ''
  const viewedOffered = nothingTyped ? viewed.cards : []
  /** The pages wait for the cards viewed, so that the latest card, listed first, is the active one. */
  const pagesWait = nothingTyped && viewed.reading
  const activeResult =
    viewedOffered.find((result) => recentValueOf(result) === active) ??
    found.find((result) => cmdkValueOf(result) === active) ??
    caller?.find((result) => callerValueOf(result) === active) ??
    null
  const offered = useGesturesOffered(activeResult)
  const gesturesOf = (result: Result) => (result === activeResult ? offered : NOTHING_OFFERED)
  /** A gesture's key does nothing else, even when the result does not offer the gesture. */
  const onKeyDown = (event: KeyPressed) => {
    const gesture = gestureOf(event)
    if (!gesture || !activeResult) return
    event.preventDefault()
    if (offered[gesture]) onGesture({ gesture, chosen: activeResult })
  }

  return (
    <Command shouldFilter={false} value={active} onValueChange={setActive} onKeyDown={onKeyDown}>
      <CommandInput value={text} onValueChange={setText} placeholder={t('palette.placeholder')} />
      <CommandList>
        <RecentlyViewed viewed={viewedOffered} gesturesOf={gesturesOf} onChosen={onChosen} />
        <CallerFound caller={caller} gesturesOf={gesturesOf} onChosen={onChosen} />
        <FoundIn
          heading={t('palette.organizations')}
          icon={Building2}
          found={found}
          kind="organization"
          gesturesOf={gesturesOf}
          onChosen={onChosen}
        />
        <FoundIn
          heading={t('palette.contacts')}
          icon={UserRound}
          found={found}
          kind="person"
          gesturesOf={gesturesOf}
          onChosen={onChosen}
        />
        {!pagesWait && <PagesFound text={text.trim()} onChosen={onChosen} />}
      </CommandList>
    </Command>
  )
}

/** A result: an organization or a contact, by its name and its details. */
type Result = Chosen & { details: (string | null | undefined)[] }

/** The organizations, then the contacts, found once the member typed something. */
function useFound(q: string): Result[] {
  const { t } = useTranslation()
  const organizations = useInfiniteQuery({ ...organizationSlicesQuery(q), enabled: q !== '' })
  const contacts = useInfiniteQuery({ ...contactSlicesQuery(q), enabled: q !== '' })
  if (q === '') return []

  return [
    ...(organizations.data?.pages[0]?.items ?? []).map(
      (organization): Result => ({
        kind: 'organization',
        id: organization.id,
        name: organization.name,
        details: [contactsFoundIn(organization, t), placeOf(organization)],
      }),
    ),
    ...(contacts.data?.pages[0]?.items ?? []).map((contact) =>
      contactFound(contact, t('palette.unnamedContact')),
    ),
  ]
}

/** The contacts whose names the search found the organization by, if any. */
function contactsFoundIn({ contactsFound }: OrganizationInList, t: TFunction) {
  if (contactsFound.length === 0) return undefined
  const names = contactsFound.map(({ firstName, lastName }) =>
    [firstName, lastName].filter(Boolean).join(' '),
  )
  return t('palette.foundByContacts', { count: names.length, names: names.join(', ') })
}

/** A contact as a result, named `unnamed` when they have no name. */
function contactFound(contact: ContactInList, unnamed: string): Result {
  return { kind: 'person', id: contact.id, name: fullNameOf(contact) || unnamed, details: detailsOf(contact) }
}

/**
 * The organizations, then the contacts, that have the number the text looks like, once the API answered. The palette
 * asks only when the contacts list links `recognizeCaller`, which it reads on the list's first slice.
 */
function useCaller(q: string): Result[] | undefined {
  const { t } = useTranslation()
  const contacts = useInfiniteQuery(contactSlicesQuery(''))
  const recognizes = contacts.data?.pages[0]?._links.recognizeCaller !== undefined && looksLikeAPhoneNumber(q)
  const caller = useQuery({ ...callerQuery(q), enabled: recognizes })
  if (!recognizes || !caller.data) return undefined

  return [
    ...caller.data.organizations.map(
      (organization): Result => ({
        kind: 'organization',
        id: organization.id,
        name: organization.name,
        details: [placeOf({ ...organization.address })],
      }),
    ),
    ...caller.data.contacts.map((contact) => callerFound(contact, t('palette.unnamedContact'))),
  ]
}

/**
 * A contact who has the number. Their organization comes right after their name: it tells who calls, and the active
 * result's gestures would cut it off after a long job.
 */
function callerFound(contact: ContactInList, unnamed: string): Result {
  return { ...contactFound(contact, unnamed), details: [contact.organizations[0]?.name, contact.jobTitle] }
}

/** The fewest digits a text holds for the palette to look for who has it as a phone number. */
const DIGITS_OF_A_PHONE_NUMBER = 6

function looksLikeAPhoneNumber(text: string) {
  return (text.match(/\d/g) ?? []).length >= DIGITS_OF_A_PHONE_NUMBER
}

/** The value cmdk knows a result by. */
const cmdkValueOf = ({ kind, id }: Chosen) => `${kind} ${id}`

/** The value cmdk knows a caller by. It differs from the value of the same result found by its name. */
const callerValueOf = (result: Chosen) => `caller ${cmdkValueOf(result)}`

/** The icon of each kind of result. */
const ICONS = { organization: Building2, person: UserRound } as const satisfies Record<
  Chosen['kind'],
  LucideIcon
>

type CallerFoundProps = OnChosen & { caller: Result[] | undefined; gesturesOf: (result: Result) => Offered }

/** « Appelant »: who has the number the text looks like. When nobody has it, it offers to note a new contact. */
function CallerFound({ caller, gesturesOf, onChosen }: CallerFoundProps) {
  const { t } = useTranslation()
  const navigate = useNavigate()
  if (caller === undefined) return null

  return (
    <CommandGroup heading={t('palette.caller')}>
      {caller.length === 0 && (
        <>
          <p className="px-2 py-1.5 text-muted-foreground text-sm">{t('palette.nobodyHasTheNumber')}</p>
          <CommandItem
            value="caller new contact"
            onSelect={() => {
              onChosen()
              void navigate({ to: '/contacts/new' })
            }}
          >
            <UserPlus aria-hidden />
            {t('contacts.new')}
          </CommandItem>
        </>
      )}
      {caller.map((result) => (
        <ResultItem
          key={callerValueOf(result)}
          result={result}
          value={callerValueOf(result)}
          icon={ICONS[result.kind]}
          offered={gesturesOf(result)}
          onChosen={onChosen}
        />
      ))}
    </CommandGroup>
  )
}

/** Where the card of each kind of result is. */
const CARDS = {
  organization: (id: string) => ({ to: '/organizations/$organizationId', params: { organizationId: id } }),
  person: (id: string) => ({ to: '/contacts/$contactId', params: { contactId: id } }),
} as const

type FoundInProps = OnChosen & {
  heading: string
  icon: LucideIcon
  found: Result[]
  kind: Chosen['kind']
  /** The gestures a result shows: those the active result offers, none for the others. */
  gesturesOf: (result: Result) => Offered
}

/** The section of the results of one kind, if any. Each one opens its card. */
function FoundIn({ heading, icon, found, kind, gesturesOf, onChosen }: FoundInProps) {
  const ofItsKind = found.filter((result) => result.kind === kind)
  if (ofItsKind.length === 0) return null

  return (
    <CommandGroup heading={heading}>
      {ofItsKind.map((result) => (
        <ResultItem
          key={result.id}
          result={result}
          value={cmdkValueOf(result)}
          icon={icon}
          offered={gesturesOf(result)}
          onChosen={onChosen}
        />
      ))}
    </CommandGroup>
  )
}

type ResultItemProps = OnChosen & { result: Result; value: string; icon: LucideIcon; offered: Offered }

/** A result, with the gestures it offers. It opens its card. */
function ResultItem({ result, value, icon: Icon, offered, onChosen }: ResultItemProps) {
  const navigate = useNavigate()

  return (
    <CommandItem
      value={value}
      aria-keyshortcuts={keyShortcutsOf(offered)}
      onSelect={() => {
        onChosen()
        void navigate(CARDS[result.kind](result.id))
      }}
    >
      <Icon aria-hidden />
      <Found name={result.name} details={result.details} />
      <Gestures offered={offered} />
    </CommandItem>
  )
}

type RecentlyViewedProps = OnChosen & { viewed: Result[]; gesturesOf: (result: Result) => Offered }

/** The cards this tab viewed recently, the latest first, each by the name its card shows. */
function RecentlyViewed({ viewed, gesturesOf, onChosen }: RecentlyViewedProps) {
  const { t } = useTranslation()
  if (viewed.length === 0) return null

  return (
    <CommandGroup heading={t('palette.recent')}>
      {viewed.map((result) => (
        <ResultItem
          key={result.id}
          result={result}
          value={recentValueOf(result)}
          icon={ICONS[result.kind]}
          offered={gesturesOf(result)}
          onChosen={onChosen}
        />
      ))}
    </CommandGroup>
  )
}

/**
 * The cards viewed when the palette opened, each listed once its read returns its name, and whether a read is still
 * pending.
 */
function useViewed() {
  const { t } = useTranslation()
  const [viewed] = useState(theCardsViewed)

  return useQueries({
    queries: viewed.map((card) => nameRead(card, t('palette.unnamedContact'))),
    combine: (reads) => ({
      reading: reads.some((read) => read.isPending),
      cards: viewed.flatMap((card, index): Result[] => {
        const name = reads[index]?.data
        return name === undefined ? [] : [{ ...card, name, details: [] }]
      }),
    }),
  })
}

/** A viewed card's read, the one its page makes, narrowed to the name its header shows. */
function nameRead({ kind, id }: CardViewed, unnamed: string) {
  return kind === 'organization'
    ? { ...organizationQuery(id), select: nameOfTheOrganization }
    : { ...contactQuery(id), select: (contact: Contact) => fullNameOf(contact) || unnamed }
}

/** The value cmdk knows a card viewed by. It differs from the value of the same result found by its name. */
const recentValueOf = (result: Chosen) => `recent ${cmdkValueOf(result)}`

/** The pages my account reaches whose name has a word starting with the text. */
function PagesFound({ text, onChosen }: { text: string } & OnChosen) {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const account = useQuery(accountQuery())
  const typed = comparable(text)
  const found = PAGES.filter(
    (page) => reaches(account.data, page) && wordsOf(t(page.label)).some((word) => word.startsWith(typed)),
  )
  if (found.length === 0) return null

  return (
    <CommandGroup heading={t('palette.pages')}>
      {found.map(({ to, label, icon: Icon }) => (
        <CommandItem
          key={to}
          value={`page ${to}`}
          onSelect={() => {
            onChosen()
            void navigate({ to })
          }}
        >
          <Icon aria-hidden />
          {t(label)}
        </CommandItem>
      ))}
    </CommandGroup>
  )
}

/**
 * The gestures of the active result, each with its key. A phone hides them: its keyboard has no Alt key, and they
 * would leave no room for the result.
 */
function Gestures({ offered }: { offered: Offered }) {
  const { t } = useTranslation()

  return (
    <span className="ml-auto flex shrink-0 gap-2 text-muted-foreground text-xs empty:hidden max-sm:hidden">
      {theOffered(offered).map(({ gesture, label, key }) => (
        <span key={gesture} className="flex items-center gap-1">
          {t(label)}
          <Kbd>
            {t('palette.keys.alt')} {key}
          </Kbd>
        </span>
      ))}
    </span>
  )
}

/** The shortcuts of the offered gestures, as `aria-keyshortcuts` names them, or none. */
function keyShortcutsOf(offered: Offered) {
  const shortcuts = theOffered(offered).map(({ key }) => `Alt+${key}`)
  return shortcuts.length > 0 ? shortcuts.join(' ') : undefined
}

/** What was found: its name, then each detail it has, after a middle dot. Its tooltip shows what the line cuts off. */
function Found({ name, details }: { name: string; details: (string | null | undefined)[] }) {
  const dotted = details
    .filter(Boolean)
    .map((detail) => ` · ${detail}`)
    .join('')
  const whole = name + dotted

  return (
    <span className="min-w-0 truncate" title={whole}>
      <span className="font-semibold">{name}</span>
      <span className="text-muted-foreground">{dotted}</span>
    </span>
  )
}

/** The organization's postal code and city, leaving out whichever it lacks. */
function placeOf({ postalCode, city }: Partial<Pick<OrganizationSummary, 'postalCode' | 'city'>>) {
  return [postalCode, city].filter(Boolean).join(' ')
}

/** A contact's job, then the first organization they work for. */
function detailsOf(contact: ContactInList) {
  return [contact.jobTitle, contact.organizations[0]?.name]
}

/** A name's words, ready to compare with what the member typed. */
function wordsOf(name: string) {
  return comparable(name).split(' ')
}

/** Lower case, without its accents. */
function comparable(text: string) {
  return text
    .normalize('NFD')
    .replace(/\p{Diacritic}/gu, '')
    .toLowerCase()
}

/** ⌘K, or Ctrl K, opens the palette from anywhere. Listens once and calls the latest `onOpen`. */
function usePaletteShortcut(onOpen: () => void) {
  const onOpenNow = useEffectEvent(onOpen)

  useEffect(() => {
    const listener = (event: KeyboardEvent) => {
      if ((event.metaKey || event.ctrlKey) && event.key === 'k') {
        event.preventDefault()
        onOpenNow()
      }
    }
    window.addEventListener('keydown', listener)
    return () => window.removeEventListener('keydown', listener)
  }, [])
}
