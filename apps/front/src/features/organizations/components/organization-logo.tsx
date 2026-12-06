import { useTranslation } from 'react-i18next'
import { fileBody } from '@/shared/api/upload'
import { ImageUpload } from '@/shared/ui/form/image-upload'
import { OrganizationAvatar } from '@/shared/ui/organization-avatar'
import { Popover, PopoverContent, PopoverTrigger } from '@/shared/ui/popover'
import { useChangeLogo, useRemoveLogo } from '../mutations'
import type { Organization } from '../queries'

const IN_THE_HEADER = 'size-14 rounded-card text-lg'

/**
 * The organization's logo, or its initials on its tile, left of its name in its card's header. A click on it changes
 * or removes the logo, for a member the organization offers it to.
 */
export function OrganizationLogo({ organization }: { organization: Organization }) {
  const { t } = useTranslation()
  const change = useChangeLogo()
  const remove = useRemoveLogo()
  const { changeLogo, removeLogo } = organization._links
  const avatar = (
    <OrganizationAvatar
      id={organization.id}
      name={organization.name}
      logoUrl={organization.logo?.mediumUrl}
      className={IN_THE_HEADER}
    />
  )
  const label = organization.logo ? t('organizations.logo.change') : t('organizations.logo.add')

  if (!changeLogo) {
    return avatar
  }

  return (
    <Popover>
      <PopoverTrigger
        aria-label={label}
        className="shrink-0 rounded-card transition hover:opacity-85 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
      >
        {avatar}
      </PopoverTrigger>
      <PopoverContent align="start" className="w-auto">
        <ImageUpload
          imageUrl={organization.logo?.mediumUrl}
          alt={organization.name}
          label={label}
          pending={change.isPending || remove.isPending}
          onUpload={(file) => change.mutate({ link: changeLogo, ...fileBody(file) })}
          onRemove={removeLogo ? () => remove.mutate({ link: removeLogo }) : undefined}
          fallback={
            <OrganizationAvatar
              id={organization.id}
              name={organization.name}
              className="size-full rounded-none border-0"
            />
          }
        />
      </PopoverContent>
    </Popover>
  )
}
