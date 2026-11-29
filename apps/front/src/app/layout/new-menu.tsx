import { useInfiniteQuery, useQuery } from '@tanstack/react-query'
import { Link } from '@tanstack/react-router'
import { Building2, CalendarPlus, ListTodo, Megaphone, MessageSquarePlus, Plus, UserPlus } from 'lucide-react'
import { type ReactElement, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { accountQuery } from '@/features/account/queries'
import { campaignsQuery } from '@/features/campaigns/queries'
import { contactSlicesQuery } from '@/features/contacts/queries'
import { ExchangeWithSomeone, type Gesture } from '@/features/exchanges/components/exchange-with-someone'
import { InterlocutorSearch } from '@/features/organizations/components/interlocutor-search'
import { organizationSlicesQuery } from '@/features/organizations/queries'
import { Button } from '@/shared/ui/button'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/shared/ui/dropdown-menu'
import { ToDoWithSomeone } from './to-do-with-someone'

type Opened = { open: boolean; onOpenChange: (open: boolean) => void }

/** « Nouveau », at the top of every page. The shell opens it on its shortcut too. */
export function NewMenu(opened: Opened) {
  const { t } = useTranslation()

  return (
    <CreationMenu
      {...opened}
      align="end"
      trigger={(waiting) => (
        <Button size="sm" variant="gold" aria-label={t('nav.new')} disabled={waiting}>
          <Plus aria-hidden />
          <span className="hidden sm:inline">{t('nav.new')}</span>
        </Button>
      )}
    />
  )
}

type Props = Partial<Opened> & {
  /** The button that opens the menu, disabled while the member's rights are read. */
  trigger: (waiting: boolean) => ReactElement
  align: 'center' | 'end'
}

/**
 * The creation forms that exist, behind « Nouveau » and the tab bar's « + ». To note or plan an exchange, or to note
 * a to-do, the member first chooses the contact or the organization with the search. Each entry follows its list's
 * link: the contacts list's `collect`, the organizations list's `startProspecting`, the campaigns list's `prepare`. The
 * menu opens once those lists are read, so that no entry comes in after it opened.
 */
export function CreationMenu({ trigger, align, open, onOpenChange }: Props) {
  const { t } = useTranslation()
  const account = useQuery(accountQuery())
  const contacts = useInfiniteQuery(contactSlicesQuery(''))
  const organizations = useInfiniteQuery(organizationSlicesQuery(''))
  const campaigns = useQuery({ ...campaignsQuery(), enabled: account.data?._links.campaigns !== undefined })
  /** The menu waits for the lists whose links decide its entries. */
  const waiting = contacts.isPending || organizations.isPending || campaigns.isLoading
  const mayPrepareACampaign = campaigns.data?._links.prepare !== undefined
  const mayCollectAContact = contacts.data?.pages[0]?._links.collect !== undefined
  const mayStartProspecting = organizations.data?.pages[0]?._links.startProspecting !== undefined
  const [gesture, setGesture] = useState<Gesture | null>(null)
  const [notingAToDo, setNotingAToDo] = useState(false)

  return (
    <>
      <DropdownMenu open={open && !waiting} onOpenChange={onOpenChange}>
        <DropdownMenuTrigger asChild>{trigger(waiting)}</DropdownMenuTrigger>
        <DropdownMenuContent align={align} className="w-56">
          <DropdownMenuItem onSelect={() => setGesture('note')}>
            <MessageSquarePlus aria-hidden />
            {t('exchanges.note')}
          </DropdownMenuItem>
          <DropdownMenuItem onSelect={() => setGesture('plan')}>
            <CalendarPlus aria-hidden />
            {t('exchanges.planAnExchange')}
          </DropdownMenuItem>
          <DropdownMenuItem onSelect={() => setNotingAToDo(true)}>
            <ListTodo aria-hidden />
            {t('toDos.new')}
          </DropdownMenuItem>
          {mayCollectAContact && (
            <DropdownMenuItem asChild>
              <Link to="/contacts/new">
                <UserPlus aria-hidden />
                {t('contacts.new')}
              </Link>
            </DropdownMenuItem>
          )}
          {mayStartProspecting && (
            <DropdownMenuItem asChild>
              <Link to="/organizations/new">
                <Building2 aria-hidden />
                {t('organizations.start.title')}
              </Link>
            </DropdownMenuItem>
          )}
          {mayPrepareACampaign && (
            <DropdownMenuItem asChild>
              <Link to="/campaigns/new">
                <Megaphone aria-hidden />
                {t('campaigns.prepare')}
              </Link>
            </DropdownMenuItem>
          )}
        </DropdownMenuContent>
      </DropdownMenu>
      <ExchangeWithSomeone
        gesture={gesture}
        onClose={() => setGesture(null)}
        interlocutorSearch={(onChoose) => <InterlocutorSearch onChoose={onChoose} />}
      />
      <ToDoWithSomeone open={notingAToDo} onClose={() => setNotingAToDo(false)} />
    </>
  )
}
