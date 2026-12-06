import { useTranslation } from 'react-i18next'
import { fileBody } from '@/shared/api/upload'
import { ContactAvatar } from '@/shared/ui/contact-avatar'
import { ImageUpload } from '@/shared/ui/form/image-upload'
import { Popover, PopoverContent, PopoverTrigger } from '@/shared/ui/popover'
import { useChangeContactPicture } from '../mutations'
import type { Contact } from '../queries'

const IN_THE_HEADER = 'size-14 text-lg'

/**
 * The contact's picture, or their initials on their tile, left of their name in their card's header. A click on it
 * changes the picture, for a member the contact offers it to. The picture is personal data: a member without the right
 * reads none, and changes none.
 */
export function ContactPicture({ contact, name }: { contact: Contact; name: string }) {
  const { t } = useTranslation()
  const change = useChangeContactPicture()
  const avatar = (
    <ContactAvatar
      id={contact.id}
      name={name}
      pictureUrl={contact.picture?.mediumUrl}
      className={IN_THE_HEADER}
    />
  )
  const label = contact.picture ? t('contacts.picture.change') : t('contacts.picture.add')

  if (!contact._links.changePicture) {
    return avatar
  }

  return (
    <Popover>
      <PopoverTrigger
        aria-label={label}
        className="shrink-0 rounded-full transition hover:opacity-85 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
      >
        {avatar}
      </PopoverTrigger>
      <PopoverContent align="start" className="w-auto">
        <ImageUpload
          imageUrl={contact.picture?.mediumUrl}
          alt={name}
          label={label}
          pending={change.isPending}
          onUpload={(file) => change.mutate({ link: contact._links.changePicture, ...fileBody(file) })}
          fallback={<ContactAvatar id={contact.id} name={name} className="size-full rounded-none" />}
        />
      </PopoverContent>
    </Popover>
  )
}
