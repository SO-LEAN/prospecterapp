import { z } from 'zod'
import { orNull, text } from '@/shared/forms/text'
import { i18n } from '@/shared/i18n'
import { CHANNELS, type Channel, type VenueCorrection } from './queries'
import { isAWebAddress } from './video-call-link'

const MAX_PLACE = 255
const MAX_LINK = 2048

export const venueFields = { place: text(MAX_PLACE), link: text(MAX_LINK) }

export const isTheLinkAWebAddress = (values: { channel?: Channel; link: string }) =>
  values.channel !== 'videoCall' || values.link === '' || isAWebAddress(values.link)

export const linkRefused = { path: ['link'], error: () => i18n.t('exchanges.linkIsAWebAddress') }

export const venueSchema = z
  .object({ channel: z.enum(CHANNELS), ...venueFields })
  .refine(isTheLinkAWebAddress, linkRefused)

export type VenueValues = z.input<typeof venueSchema>

export const venueFieldNames = ['place', 'link'] as const

export const venueOf = (values: { channel: Channel; place: string; link: string }): VenueCorrection => ({
  place: values.channel === 'meeting' ? orNull(values.place.trim()) : null,
  link: values.channel === 'videoCall' ? orNull(values.link.trim()) : null,
})
