import { useInfiniteQuery, useQuery } from '@tanstack/react-query'
import { useNavigate } from '@tanstack/react-router'
import { Building2, type LucideIcon, SlidersHorizontal, UserRound } from 'lucide-react'
import { useEffect, useEffectEvent, useState } from 'react'
import { useTranslation } from 'react-i18next'
import type { Account } from '@/features/account/mutations'
import { accountQuery } from '@/features/account/queries'
import { type ContactInList, contactSlicesQuery, fullNameOf } from '@/features/contacts/queries'
import { type OrganizationSummary, organizationSlicesQuery } from '@/features/organizations/queries'
import { useDebouncedValue } from '@/shared/hooks/use-debounced-value'
import { Command, CommandGroup, CommandInput, CommandItem, CommandList } from '@/shared/ui/command'
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/shared/ui/dialog'
import { Kbd } from '@/shared/ui/kbd'
import { MAIN_ENTRIES } from './navigation'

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

/** The ⌘K palette: from any page, it finds an organization, a contact or a page, and goes there. */
export function CommandPalette({ open, onOpenChange }: Props) {
  const { t } = useTranslation()
  usePaletteShortcut(() => onOpenChange(true))

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent showCloseButton={false} className="gap-0 overflow-hidden p-0 sm:max-w-xl">
        <DialogTitle className="sr-only">{t('palette.title')}</DialogTitle>
        <Search onChosen={() => onOpenChange(false)} />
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
  )
}

type Chosen = { onChosen: () => void }

/**
 * The two searches the lists run, sent together once the member pauses their typing, then the pages whose names
 * start like the text. What is chosen opens.
 */
function Search({ onChosen }: Chosen) {
  const { t } = useTranslation()
  const [text, setText] = useState('')
  const q = useDebouncedValue(text.trim())

  return (
    <Command shouldFilter={false}>
      <CommandInput value={text} onValueChange={setText} placeholder={t('palette.placeholder')} />
      <CommandList>
        {q !== '' && (
          <>
            <OrganizationsFound q={q} onChosen={onChosen} />
            <ContactsFound q={q} onChosen={onChosen} />
          </>
        )}
        <PagesFound text={text.trim()} onChosen={onChosen} />
      </CommandList>
    </Command>
  )
}

function OrganizationsFound({ q, onChosen }: { q: string } & Chosen) {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const organizations = useInfiniteQuery(organizationSlicesQuery(q))
  const found = organizations.data?.pages[0]?.items ?? []
  if (found.length === 0) return null

  return (
    <CommandGroup heading={t('palette.organizations')}>
      {found.map((organization) => (
        <CommandItem
          key={organization.id}
          value={`organization ${organization.id}`}
          onSelect={() => {
            onChosen()
            void navigate({
              to: '/organizations/$organizationId',
              params: { organizationId: organization.id },
            })
          }}
        >
          <Building2 aria-hidden />
          <Found name={organization.name} details={[placeOf(organization)]} />
        </CommandItem>
      ))}
    </CommandGroup>
  )
}

function ContactsFound({ q, onChosen }: { q: string } & Chosen) {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const contacts = useInfiniteQuery(contactSlicesQuery(q))
  const found = contacts.data?.pages[0]?.items ?? []
  if (found.length === 0) return null

  return (
    <CommandGroup heading={t('palette.contacts')}>
      {found.map((contact) => (
        <CommandItem
          key={contact.id}
          value={`contact ${contact.id}`}
          onSelect={() => {
            onChosen()
            void navigate({ to: '/contacts/$contactId', params: { contactId: contact.id } })
          }}
        >
          <UserRound aria-hidden />
          <Found name={fullNameOf(contact) || t('palette.unnamedContact')} details={detailsOf(contact)} />
        </CommandItem>
      ))}
    </CommandGroup>
  )
}

/** The pages my account reaches, one of whose words starts with the text. */
function PagesFound({ text, onChosen }: { text: string } & Chosen) {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const account = useQuery(accountQuery())
  const typed = comparable(text)
  const found = PAGES.filter(
    (page) =>
      (!page.link || account.data?._links[page.link] !== undefined) &&
      wordsOf(t(page.label)).some((word) => word.startsWith(typed)),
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

/** What was found: its name, then each detail it has, after a middle dot. */
function Found({ name, details }: { name: string; details: (string | null | undefined)[] }) {
  return (
    <span className="min-w-0 truncate">
      <span className="font-semibold">{name}</span>
      <span className="text-muted-foreground">
        {details
          .filter(Boolean)
          .map((detail) => ` · ${detail}`)
          .join('')}
      </span>
    </span>
  )
}

function placeOf(organization: OrganizationSummary) {
  return [organization.postalCode, organization.city].filter(Boolean).join(' ')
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
