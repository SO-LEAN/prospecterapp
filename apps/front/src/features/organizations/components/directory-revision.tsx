import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { isProblem, messageOf } from '@/shared/api/problem'
import type { components } from '@/shared/api/schema'
import { Alert, AlertDescription } from '@/shared/ui/alert'
import { Button } from '@/shared/ui/button'
import { Checkbox } from '@/shared/ui/checkbox'
import {
  Dialog,
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/shared/ui/dialog'
import { useReviseFromDirectory } from '../mutations'
import {
  type ComparedField,
  type DirectoryComparison,
  directoryComparisonQuery,
  type Establishment,
  type Organization,
} from '../queries'
import { EstablishmentsOfTheOrganization } from './establishment-search'

type Props = { organization: Organization; open: boolean; onOpenChange: (open: boolean) => void }
type Revision = components['schemas']['DirectoryRevisionInput']
type Field = ComparedField['field']

/** A field to add or to replace is offered checked. One that differs only by case, accents or spaces is not. */
const isOfferedChecked = ({ difference }: ComparedField) =>
  difference === 'toAdd' || difference === 'toReplace'

const LIST = new Intl.ListFormat('fr', { type: 'conjunction' })

/**
 * Updates an organization from the company directory, field by field. Without a SIRET, the member first chooses its
 * establishment. The comparison then shows each field that differs, and the member checks what the directory replaces.
 */
export function DirectoryRevision({ organization, open, onOpenChange }: Props) {
  const { t } = useTranslation()
  const [chosen, setChosen] = useState<Establishment>()
  const comparing = chosen !== undefined || Boolean(organization.legalIdentity.siret)

  const changeOpen = (opened: boolean) => {
    if (!opened) setChosen(undefined)
    onOpenChange(opened)
  }

  return (
    <Dialog open={open} onOpenChange={changeOpen}>
      <DialogContent className="sm:max-w-2xl">
        <DialogHeader>
          <DialogTitle>{t('organizations.directory.title', { name: organization.name })}</DialogTitle>
          <DialogDescription>
            {comparing ? t('organizations.directory.description') : t('organizations.directory.choose')}
          </DialogDescription>
        </DialogHeader>
        {open &&
          (comparing ? (
            <Comparison
              organization={organization}
              siret={chosen?.siret}
              onApplied={() => changeOpen(false)}
            />
          ) : (
            <EstablishmentsOfTheOrganization organizationId={organization.id} onChoose={setChosen} />
          ))}
      </DialogContent>
    </Dialog>
  )
}

type Applying = { organization: Organization; onApplied: () => void }

function Comparison({ organization, siret, onApplied }: Applying & { siret: string | undefined }) {
  const { t } = useTranslation()
  const { data, error } = useQuery(directoryComparisonQuery(organization.id, siret))

  if (error) {
    return (
      <Alert variant="destructive">
        <AlertDescription>{isProblem(error) ? messageOf(error) : t('errors.network')}</AlertDescription>
      </Alert>
    )
  }
  if (!data) {
    return <p className="text-sm text-muted-foreground">{t('organizations.directory.comparing')}</p>
  }
  return <ComparedFields organization={organization} comparison={data} onApplied={onApplied} />
}

function ComparedFields({
  organization,
  comparison,
  onApplied,
}: Applying & { comparison: DirectoryComparison }) {
  const { t } = useTranslation()
  const differing = comparison.fields.filter(({ difference }) => difference !== 'none')
  const upToDate = comparison.fields.length - differing.length
  const [checked, setChecked] = useState(
    () => new Set(differing.filter(isOfferedChecked).map(({ field }) => field)),
  )
  const chosen = differing.filter(({ field }) => checked.has(field))
  const revise = useReviseFromDirectory(() =>
    t('organizations.directory.applied', {
      fields: LIST.format(chosen.map(({ field }) => t(`organizations.directory.inTheSummary.${field}`))),
    }),
  )

  const toggle = (field: Field, on: boolean) =>
    setChecked((before) => {
      const after = new Set(before)
      if (on) after.add(field)
      else after.delete(field)
      return after
    })

  const apply = async () => {
    await revise.mutateAsync({
      link: organization._links.reviseFromDirectory,
      params: { query: { revision: organization.revision } },
      body: revisionOf(chosen, comparison.establishment),
    })
    onApplied()
  }

  return (
    <>
      {comparison.establishment.closed && (
        <Alert variant="destructive">
          <AlertDescription>{t('organizations.directory.closed')}</AlertDescription>
        </Alert>
      )}
      <table className="w-full text-sm">
        <thead>
          <tr className="text-left text-muted-foreground">
            <td />
            <td />
            <th scope="col" className="py-1 font-normal">
              {t('organizations.directory.inProspecter')}
            </th>
            <th scope="col" className="py-1 font-normal">
              {t('organizations.directory.inDirectory')}
            </th>
          </tr>
        </thead>
        <tbody>
          {differing.map((compared) => (
            <ComparedRow
              key={compared.field}
              compared={compared}
              checked={checked.has(compared.field)}
              onCheckedChange={(on) => toggle(compared.field, on)}
            />
          ))}
        </tbody>
      </table>
      {upToDate > 0 && (
        <p className="text-sm text-muted-foreground">
          {t('organizations.directory.upToDate', { count: upToDate })}
        </p>
      )}
      <DialogFooter>
        <DialogClose asChild>
          <Button variant="ghost">{t('common.cancel')}</Button>
        </DialogClose>
        <Button disabled={chosen.length === 0 || revise.isPending} onClick={() => void apply()}>
          {t('organizations.directory.apply', { count: chosen.length })}
        </Button>
      </DialogFooter>
    </>
  )
}

function ComparedRow({
  compared: { field, inProspecter, inDirectory, difference },
  checked,
  onCheckedChange,
}: {
  compared: ComparedField
  checked: boolean
  onCheckedChange: (checked: boolean) => void
}) {
  const { t } = useTranslation()
  const id = `directory-${field}`
  const struck = checked && difference === 'toReplace'

  return (
    <tr className="border-t align-top">
      <td className="py-2 pr-2">
        <Checkbox id={id} checked={checked} onCheckedChange={(state) => onCheckedChange(state === true)} />
      </td>
      <td className="py-2 pr-3">
        <label htmlFor={id} className="font-medium">
          {t(`organizations.directory.fields.${field}`)}
        </label>
        <span className="block text-xs text-muted-foreground">
          {t(`organizations.directory.differences.${difference}`)}
        </span>
      </td>
      <td className="py-2 pr-3">
        {struck ? <del className="text-muted-foreground">{inProspecter}</del> : inProspecter}
      </td>
      <td className="py-2">{inDirectory}</td>
    </tr>
  )
}

/** The checked fields with the directory's values, null for the others. The address is the establishment's, in its parts. */
function revisionOf(chosen: ComparedField[], establishment: Establishment): Revision {
  const takenFor = (field: Field) => chosen.find((compared) => compared.field === field)?.inDirectory ?? null
  const { street = null, postalCode = null, city = null, country = null } = establishment

  return {
    corporateName: takenFor('corporateName'),
    form: takenFor('legalForm'),
    siret: takenFor('siret'),
    address: takenFor('address') === null ? null : { street, postalCode, city, country },
  }
}
