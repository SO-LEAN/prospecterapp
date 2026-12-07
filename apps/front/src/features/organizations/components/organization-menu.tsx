import { BookOpenCheck, Ellipsis, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/shared/ui/button'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/shared/ui/dropdown-menu'
import type { Organization } from '../queries'
import { DirectoryRevision } from './directory-revision'
import { StopProspecting } from './stop-prospecting'

type Props = { organization: Organization; onStopped: () => void }

/**
 * The « … » menu in the organization card's header. It holds the secondary gestures: « Mettre à jour depuis
 * l'annuaire » and « Arrêter de prospecter ». It shows only while the card offers one of them.
 */
export function OrganizationMenu({ organization, onStopped }: Props) {
  const { t } = useTranslation()
  const [stopping, setStopping] = useState(false)
  const [revising, setRevising] = useState(false)
  const { stopProspecting, reviseFromDirectory } = organization._links

  if (!stopProspecting && !reviseFromDirectory) return null
  return (
    <>
      <DropdownMenu>
        <DropdownMenuTrigger asChild>
          <Button variant="outline" size="icon" aria-label={t('organizations.menu')}>
            <Ellipsis aria-hidden />
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end">
          {reviseFromDirectory && (
            <DropdownMenuItem onSelect={() => setRevising(true)}>
              <BookOpenCheck aria-hidden /> {t('organizations.directory.action')}
            </DropdownMenuItem>
          )}
          {stopProspecting && (
            <DropdownMenuItem variant="destructive" onSelect={() => setStopping(true)}>
              <Trash2 aria-hidden /> {t('organizations.stop.action')}
            </DropdownMenuItem>
          )}
        </DropdownMenuContent>
      </DropdownMenu>
      <DirectoryRevision organization={organization} open={revising} onOpenChange={setRevising} />
      <StopProspecting
        organization={organization}
        open={stopping}
        onOpenChange={setStopping}
        onStopped={onStopped}
      />
    </>
  )
}
