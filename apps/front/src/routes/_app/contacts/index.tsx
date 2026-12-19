import { keepPreviousData, useInfiniteQuery } from '@tanstack/react-query'
import { createFileRoute, Link, useNavigate } from '@tanstack/react-router'
import { zodValidator } from '@tanstack/zod-adapter'
import { Plus, Search, SearchX, UsersRound, X } from 'lucide-react'
import { useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { z } from 'zod'
import { GestureButtons } from '@/app/gestures/card-gestures'
import {
  GestureOnTheResult,
  type ResultGesture,
  type Started,
  useGesturesOffered,
} from '@/app/gestures/gesture-on-the-result'
import { ContactPreview } from '@/features/contacts/components/contact-preview'
import { ContactsTable } from '@/features/contacts/components/contacts-table'
import {
  CONTACTS_ORDERS,
  type ContactInList,
  type ContactsOrder,
  type ContactsView,
  contactSlicesQuery,
  fullNameOf,
} from '@/features/contacts/queries'
import { ExchangesAtAGlance } from '@/features/exchanges/components/exchanges-at-a-glance'
import type { Chosen } from '@/features/exchanges/components/with-the-chosen'
import { TagsFilter } from '@/features/tags/components/tags-filter'
import { ensureSharedInfiniteQueryData } from '@/shared/api/ensure-shared-query-data'
import { chosenTagsIn, searchOfTags, taggedContactSlicesQuery } from '@/shared/api/tagged-contacts'
import { useChosenRow } from '@/shared/hooks/use-chosen-row'
import { holdsAllItsItems } from '@/shared/hooks/use-next-slices'
import { useReadingPane } from '@/shared/hooks/use-reading-pane'
import { useSearchAsYouType } from '@/shared/hooks/use-search-as-you-type'
import { chosenRowSearch } from '@/shared/lib/route-params'
import { cn } from '@/shared/lib/utils'
import { BesideTheList } from '@/shared/ui/beside-the-list'
import { Button } from '@/shared/ui/button'
import { Checkbox } from '@/shared/ui/checkbox'
import { ContinuousList } from '@/shared/ui/continuous-list'
import { EmptyState } from '@/shared/ui/feedback/empty-state'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { Input } from '@/shared/ui/input'
import { Label } from '@/shared/ui/label'
import { PageHeader } from '@/shared/ui/page-header'
import { PageSkeleton } from '@/shared/ui/page-skeleton'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/shared/ui/select'
import { chosenTemperaturesIn, searchOfTemperatures, TemperatureFilter } from '@/shared/ui/temperature-filter'

const searchSchema = z
  .object({
    q: z.string().catch('').default(''),
    tags: z.string().catch('').default(''),
    withOthers: z.boolean().optional().catch(undefined),
    order: z.enum(CONTACTS_ORDERS).optional().catch(undefined),
    /** The temperatures chosen, separated by commas, without a name that is no temperature. */
    temperature: z
      .string()
      .optional()
      .catch(undefined)
      .transform((temperature) => searchOfTemperatures(chosenTemperaturesIn(temperature))),
  })
  .extend(chosenRowSearch.shape)

/**
 * The persons my organization prospects, in a table that loads its next slice by itself once the member reaches its end
 * (ADR 0246). « Mes contacts », ticked by default, leaves out the contacts to attach a colleague holds (ADR 0146).
 * The text search also ranks the contacts by temperature, and keeps only some temperatures. The URL holds the search, the
 * option once unticked, the order and the temperatures, and the chosen row.
 * The search is by text or by tags, never both at once. The text search finds emails only with the right to manage
 * personal data (ADR 0129). The tag search finds the contacts that carry all the tags, and counts them. « Nouveau
 * contact » opens a form that chooses the contact's organization. The page shows it when its links offer to collect
 * a contact. A row opens its contact's preview beside the list, with their exchanges. The keys act on the active
 * row: L, P and A start a gesture on its contact.
 */
export const Route = createFileRoute('/_app/contacts/')({
  validateSearch: zodValidator(searchSchema),
  loaderDeps: ({ search: { q, tags, withOthers, order, temperature } }) => ({
    q,
    tags,
    withOthers,
    order,
    temperature,
  }),
  loader: ({ context, deps: { q, tags, withOthers, ...view } }) =>
    tags
      ? context.queryClient.ensureInfiniteQueryData(taggedContactSlicesQuery(tags))
      : ensureSharedInfiniteQueryData(context.queryClient, contactSlicesQuery(q, !withOthers, view)),
  pendingComponent: () => <PageSkeleton rows={6} />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: Contacts,
})

function Contacts() {
  const { t } = useTranslation()
  const search = Route.useSearch()
  const navigate = useNavigate({ from: Route.fullPath })
  const chosen = chosenTagsIn(search.tags)
  const view = { order: search.order, temperature: search.temperature }
  const list = useContactList(search.q, search.tags, !search.withOthers, view)
  const [query, setQuery] = useSearchAsYouType(search.q, (q) =>
    navigate({ search: { q, withOthers: search.withOthers, ...view }, replace: true }),
  )
  const pane = useReadingPane(list.items, { ...useChosenRow(), complete: list.complete })
  const { previewed } = pane
  const [started, setStarted] = useState<Started | null>(null)
  /** What had the focus when the gesture started, which gets it back once the dialog closes. */
  const startedFrom = useRef<HTMLElement | null>(null)
  /** Opens a gesture's dialog for a contact, and keeps what had the focus. */
  const start = (gesture: ResultGesture, contact: ContactInList) => {
    startedFrom.current = document.activeElement instanceof HTMLElement ? document.activeElement : null
    setStarted({ gesture, chosen: chosenOf(contact, t('contacts.unnamed')) })
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title={t('contacts.title')}
        description={t('contacts.subtitle')}
        actions={
          list.collects && (
            <Button asChild>
              <Link to="/contacts/new">
                <Plus /> {t('contacts.new')}
              </Link>
            </Button>
          )
        }
      />

      <div className="space-y-3">
        {list.searchesByText && (
          <div className="relative max-w-md">
            <Search
              className="-translate-y-1/2 pointer-events-none absolute top-1/2 left-3 size-4 text-muted-foreground"
              aria-hidden
            />
            <Input
              type="search"
              value={query}
              onChange={(event) => setQuery(event.target.value)}
              placeholder={t('contacts.searchPlaceholder')}
              aria-label={t('contacts.searchPlaceholder')}
              className="pl-9"
            />
          </div>
        )}
        {list.searchesByText && (
          <div className="flex items-center gap-2">
            <Checkbox
              id="mine"
              checked={search.withOthers !== true}
              onCheckedChange={(checked) =>
                navigate({
                  search: ({ q, order, temperature }) => ({
                    q,
                    order,
                    temperature,
                    withOthers: checked !== true || undefined,
                  }),
                })
              }
            />
            <Label htmlFor="mine" className="font-normal text-sm">
              {t('contacts.mine')}
            </Label>
          </div>
        )}
        {list.searchesByText && (
          <div className="flex flex-wrap items-center gap-2">
            <OrderChoice
              order={search.order ?? 'newest'}
              onChange={(order) =>
                navigate({
                  search: (previous) => ({ ...previous, order: withoutTheDefault(order) }),
                  replace: true,
                })
              }
            />
            <TemperatureFilter
              chosen={chosenTemperaturesIn(search.temperature)}
              onChange={(temperatures) =>
                navigate({
                  search: (previous) => ({ ...previous, temperature: searchOfTemperatures(temperatures) }),
                  replace: true,
                })
              }
            />
          </div>
        )}
        {(list.searchesByTags || chosen.length > 0) && (
          <TagsFilter
            chosen={chosen}
            onChange={(tags) => navigate({ search: tags.length > 0 ? { tags: searchOfTags(tags) } : {} })}
          />
        )}
        {list.found !== undefined && (
          <p className="text-muted-foreground text-sm">{t('contacts.found', { count: list.found })}</p>
        )}
      </div>

      {list.loaded && list.items.length === 0 ? (
        <NoContact
          query={search.q}
          tagged={chosen.length > 0}
          filtered={search.temperature !== undefined}
          onClear={() => setQuery('')}
          onRemoveFilters={() =>
            navigate({ search: (previous) => ({ ...previous, temperature: undefined }), replace: true })
          }
        />
      ) : (
        <BesideTheList
          preview={previewed && <PreviewBeside contact={previewed} onGesture={start} onClose={pane.close} />}
        >
          <div className={cn('transition-opacity', list.isPlaceholderData && 'opacity-60')}>
            <ContinuousList slices={list} loaded={list.items.length} seeks={pane.seeks}>
              <ContactsTable
                contacts={list.items}
                preview={{
                  previewed: previewed?.id ?? null,
                  landsOn: pane.landsOn,
                  onPreview: pane.preview,
                  onChoose: pane.choose,
                  onOpen: (contact) =>
                    navigate({ to: '/contacts/$contactId', params: { contactId: contact.id } }),
                  onClose: pane.close,
                }}
                onGesture={start}
              />
            </ContinuousList>
          </div>
        </BesideTheList>
      )}

      <GestureOnTheResult
        started={started}
        onClose={() => setStarted(null)}
        onCloseAutoFocus={(event) => {
          event.preventDefault()
          startedFrom.current?.focus()
        }}
      />
    </div>
  )
}

/** The contact a gesture starts on, named as the list names them. */
const chosenOf = (contact: ContactInList, unnamed: string): Chosen => ({
  kind: 'person',
  id: contact.id,
  name: fullNameOf(contact) || unnamed,
})

type PreviewBesideProps = {
  contact: ContactInList
  onGesture: (gesture: ResultGesture, contact: ContactInList) => void
  onClose: () => void
}

/**
 * A contact's preview beside the list, with the gestures their answers offer. The list keeps its search. The preview
 * reads the contact's exchanges once it opens.
 */
function PreviewBeside({ contact, onGesture, onClose }: PreviewBesideProps) {
  const { t } = useTranslation()
  const offered = useGesturesOffered(chosenOf(contact, t('contacts.unnamed')))

  return (
    <ContactPreview
      contact={contact}
      gestures={<GestureButtons offered={offered} onStart={(gesture) => onGesture(gesture, contact)} />}
      exchanges={
        <ExchangesAtAGlance contactId={contact.id} name={fullNameOf(contact) || t('contacts.unnamed')} />
      }
      onClose={onClose}
    />
  )
}

/**
 * The contacts found by text, in the order and with the temperatures chosen, or, once a tag is chosen, the contacts that
 * carry every chosen tag, with their count. The text search is offered while no tag is chosen, as the full list's links say.
 */
function useContactList(q: string, tags: string, withoutOthers: boolean, view: ContactsView) {
  const byText = useInfiniteQuery({
    ...contactSlicesQuery(q, withoutOthers, view),
    placeholderData: keepPreviousData,
    enabled: !tags,
  })
  const byTags = useInfiniteQuery({
    ...taggedContactSlicesQuery(tags),
    placeholderData: keepPreviousData,
    enabled: !!tags,
  })
  const shown = tags ? byTags : byText
  const links = byText.data?.pages[0]?._links
  const items: ContactInList[] = shown.data?.pages.flatMap((slice) => slice.items) ?? []

  return {
    items,
    loaded: shown.data !== undefined,
    found: tags ? byTags.data?.pages[0]?.found : undefined,
    searchesByText: !tags && links?.search !== undefined,
    searchesByTags: links?.searchByTags !== undefined,
    collects: links?.collect !== undefined,
    complete: holdsAllItsItems(shown),
    isPlaceholderData: shown.isPlaceholderData,
    hasNextPage: shown.hasNextPage,
    fetchNextPage: shown.fetchNextPage,
    isFetchingNextPage: shown.isFetchingNextPage,
    isFetchNextPageError: shown.isFetchNextPageError,
  }
}

/** The order the contacts are listed in. */
function OrderChoice({
  order,
  onChange,
}: {
  order: ContactsOrder
  onChange: (order: ContactsOrder) => void
}) {
  const { t } = useTranslation()

  return (
    <Select value={order} onValueChange={(next) => onChange(orderNamed(next))}>
      <SelectTrigger className="w-auto" aria-label={t('contacts.order.title')}>
        <SelectValue />
      </SelectTrigger>
      <SelectContent>
        {CONTACTS_ORDERS.map((each) => (
          <SelectItem key={each} value={each}>
            {t(`contacts.order.${each}`)}
          </SelectItem>
        ))}
      </SelectContent>
    </Select>
  )
}

const orderNamed = (value: string) => z.enum(CONTACTS_ORDERS).parse(value)

/** The address names the order only when it is not the default, so the default list's address stays as it was. */
const withoutTheDefault = (order: ContactsOrder) => (order === 'newest' ? undefined : order)

type NoContactProps = {
  query: string
  tagged: boolean
  filtered: boolean
  onClear: () => void
  onRemoveFilters: () => void
}

/**
 * Why the list is empty: no contact carries the chosen tags, none matches the text searched, none has the
 * temperatures chosen, or there is none yet.
 */
function NoContact({ query, tagged, filtered, onClear, onRemoveFilters }: NoContactProps) {
  const { t } = useTranslation()

  if (tagged) {
    return (
      <EmptyState
        icon={SearchX}
        title={t('contacts.noneTagged.title')}
        description={t('contacts.noneTagged.description')}
      />
    )
  }
  if (filtered && !query) {
    return (
      <EmptyState
        icon={SearchX}
        title={t('contacts.noneFiltered.title')}
        description={t('contacts.noneFiltered.description')}
        action={
          <Button variant="outline" onClick={onRemoveFilters}>
            <X /> {t('contacts.noneFiltered.remove')}
          </Button>
        }
      />
    )
  }
  return query ? (
    <EmptyState
      icon={SearchX}
      title={t('contacts.noResult.title')}
      description={t('contacts.noResult.description', { query })}
      action={
        <Button variant="outline" onClick={onClear}>
          <X /> {t('contacts.noResult.clear')}
        </Button>
      }
    />
  ) : (
    <EmptyState
      icon={UsersRound}
      title={t('contacts.empty.title')}
      description={t('contacts.empty.description')}
    />
  )
}
