import { useQuery } from '@tanstack/react-query'
import { Search } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { isProblem, messageOf } from '@/shared/api/problem'
import { Alert, AlertDescription } from '@/shared/ui/alert'
import { Badge } from '@/shared/ui/badge'
import { Button } from '@/shared/ui/button'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from '@/shared/ui/dialog'
import { type Establishment, establishmentsNamedQuery, establishmentsQuery } from '../queries'
import { spacedSiret } from '../siret'

/** Where the directory's establishments come from: those an organization may be, or those of a name typed. */
export type EstablishmentsSearched = { organizationId: string } | { name: string }

/** The public directory's establishments that the organization may be. The chosen one gives its identity. */
export function EstablishmentSearch({
  searched,
  disabled = false,
  onChoose,
}: {
  searched: EstablishmentsSearched
  disabled?: boolean
  onChoose: (establishment: Establishment) => void
}) {
  const { t } = useTranslation()
  const [open, setOpen] = useState(false)

  const choose = (establishment: Establishment) => {
    onChoose(establishment)
    setOpen(false)
  }

  return (
    <Dialog open={open} onOpenChange={setOpen}>
      <DialogTrigger asChild>
        <Button type="button" variant="outline" size="sm" disabled={disabled}>
          <Search aria-hidden /> {t('organizations.establishments.search')}
        </Button>
      </DialogTrigger>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{t('organizations.establishments.title')}</DialogTitle>
          <DialogDescription>
            {'name' in searched
              ? t('organizations.establishments.descriptionOfTheName')
              : t('organizations.establishments.description')}
          </DialogDescription>
        </DialogHeader>
        {open &&
          ('name' in searched ? (
            <EstablishmentsOfTheName name={searched.name} onChoose={choose} />
          ) : (
            <EstablishmentsOfTheOrganization organizationId={searched.organizationId} onChoose={choose} />
          ))}
      </DialogContent>
    </Dialog>
  )
}

type Choosing = { onChoose: (establishment: Establishment) => void }

function EstablishmentsOfTheName({ name, onChoose }: { name: string } & Choosing) {
  const { data, error } = useQuery(establishmentsNamedQuery(name))

  return <Establishments establishments={data?.establishments} error={error} onChoose={onChoose} />
}

/** The establishments the organization may be, for the member to choose one. */
export function EstablishmentsOfTheOrganization({
  organizationId,
  onChoose,
}: { organizationId: string } & Choosing) {
  const { data, error } = useQuery(establishmentsQuery(organizationId))

  return <Establishments establishments={data?.establishments} error={error} onChoose={onChoose} />
}

function Establishments({
  establishments,
  error,
  onChoose,
}: { establishments: Establishment[] | undefined; error: unknown } & Choosing) {
  const { t } = useTranslation()

  if (error) {
    return (
      <Alert variant="destructive">
        <AlertDescription>{isProblem(error) ? messageOf(error) : t('errors.network')}</AlertDescription>
      </Alert>
    )
  }

  if (!establishments) {
    return <p className="text-sm text-muted-foreground">{t('organizations.establishments.searching')}</p>
  }

  if (establishments.length === 0) {
    return <p className="text-sm text-muted-foreground">{t('organizations.establishments.none')}</p>
  }

  return (
    <ul aria-label={t('organizations.establishments.title')} className="max-h-96 space-y-1 overflow-y-auto">
      {establishments.map((establishment) => (
        <li key={establishment.siret}>
          <EstablishmentChoice establishment={establishment} onChoose={onChoose} />
        </li>
      ))}
    </ul>
  )
}

function EstablishmentChoice({ establishment, onChoose }: { establishment: Establishment } & Choosing) {
  const { t } = useTranslation()

  return (
    <button
      type="button"
      onClick={() => onChoose(establishment)}
      className="flex w-full items-start justify-between gap-3 rounded-md px-3 py-2 text-left hover:bg-accent focus-visible:bg-accent focus-visible:outline-none"
    >
      <span className="min-w-0">
        <span className="block font-medium">{establishment.name}</span>
        <span className="block text-sm text-muted-foreground">{establishment.address}</span>
        <span className="block text-xs text-muted-foreground">
          {establishment.activity
            ? t('organizations.establishments.siretAndActivity', {
                siret: spacedSiret(establishment.siret),
                activity: establishment.activity,
              })
            : spacedSiret(establishment.siret)}
        </span>
      </span>
      {establishment.closed && <Badge variant="secondary">{t('organizations.establishments.closed')}</Badge>}
    </button>
  )
}
