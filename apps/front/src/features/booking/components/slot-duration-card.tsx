import { useTranslation } from 'react-i18next'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/shared/ui/card'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/shared/ui/select'
import { type BookingPage, useChooseSlotDuration } from '../mutations'

const DURATIONS = { quarterHour: 15, halfHour: 30, hour: 60 } as const
type Duration = (typeof DURATIONS)[keyof typeof DURATIONS]

type Props = { page: BookingPage }

/** How long each slot of my page lasts. The duration is saved as soon as it is chosen. */
export function SlotDurationCard({ page }: Props) {
  const { t } = useTranslation()
  const chooseSlotDuration = useChooseSlotDuration()

  const choose = (minutes: string) =>
    chooseSlotDuration.mutate({
      link: page._links.chooseSlotDuration,
      body: { minutes: Number(minutes) as Duration },
    })

  return (
    <Card>
      <CardHeader>
        <CardTitle>{t('booking.slotDuration.title')}</CardTitle>
        <CardDescription>{t('booking.slotDuration.description')}</CardDescription>
      </CardHeader>
      <CardContent className="text-sm">
        <Select
          value={String(page.slotMinutes)}
          disabled={!page._links.chooseSlotDuration || chooseSlotDuration.isPending}
          onValueChange={choose}
        >
          <SelectTrigger className="w-40" aria-label={t('booking.slotDuration.title')}>
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            {Object.entries(DURATIONS).map(([duration, minutes]) => (
              <SelectItem key={minutes} value={String(minutes)}>
                {t(`booking.slotDuration.durations.${duration as keyof typeof DURATIONS}`)}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
      </CardContent>
    </Card>
  )
}
