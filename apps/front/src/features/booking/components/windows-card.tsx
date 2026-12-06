import { Plus, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { formatClockTime } from '@/shared/lib/format'
import { readerTimeZone } from '@/shared/lib/time-zone'
import { Button } from '@/shared/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/shared/ui/card'
import { Label } from '@/shared/ui/label'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/shared/ui/select'
import { Switch } from '@/shared/ui/switch'
import { type BookingPage, useSetWindows } from '../mutations'
import {
  canTakeAnotherWindow,
  copiedToWorkingDays,
  type DayWindows,
  type Hours,
  QUARTER_HOURS,
  WEEKDAYS,
  type Weekday,
  weekOf,
  windowsOf,
  withAddedWindow,
  withChangedWindow,
  withoutWindow,
} from '../weekly-windows'

type Props = { page: BookingPage }

/** The seven days, each on or off, with its windows on the quarter hour. They are saved all at once in the browser's time zone. */
export function WindowsCard({ page }: Props) {
  const { t } = useTranslation()
  const [week, setWeek] = useState(() => weekOf(page.windows))
  const setWindows = useSetWindows()
  const timeZone = readerTimeZone()

  const change = (day: Weekday, changed: DayWindows) => setWeek((current) => ({ ...current, [day]: changed }))

  const save = () =>
    setWindows.mutate(
      { link: page._links.setWindows, body: { timeZone, windows: windowsOf(week) } },
      {
        onSuccess: (saved) => {
          setWeek(weekOf(saved.windows))
          toast.success(t('common.saved'))
        },
      },
    )

  return (
    <Card>
      <CardHeader>
        <CardTitle>{t('booking.windows.title')}</CardTitle>
        <CardDescription>{t('booking.windows.description', { timeZone })}</CardDescription>
      </CardHeader>
      <CardContent className="space-y-4 text-sm">
        <ul className="space-y-3">
          {WEEKDAYS.map((day) => (
            <DayRow key={day} day={day} windows={week[day]} onChange={(changed) => change(day, changed)} />
          ))}
        </ul>
        <div className="flex flex-wrap gap-2">
          <Button variant="outline" onClick={() => setWeek(copiedToWorkingDays)}>
            {t('booking.windows.copyToWorkingDays')}
          </Button>
          <Button disabled={!page._links.setWindows || setWindows.isPending} onClick={save}>
            {t('booking.windows.save')}
          </Button>
        </div>
      </CardContent>
    </Card>
  )
}

type DayProps = { day: Weekday; windows: DayWindows; onChange: (changed: DayWindows) => void }

function DayRow({ day, windows, onChange }: DayProps) {
  const { t } = useTranslation()
  const dayName = t(`booking.windows.weekdays.${day}`)
  const switchId = `window-${day}`

  const removable = windows.windows.length > 1

  return (
    <li className="flex flex-wrap items-start gap-3">
      <Switch
        id={switchId}
        checked={windows.on}
        aria-label={t('booking.windows.day', { day: dayName })}
        onCheckedChange={(on) => onChange({ ...windows, on })}
      />
      <Label htmlFor={switchId} className="w-24">
        {dayName}
      </Label>
      <ol className="space-y-2">
        {windows.windows.map((hours, index) => (
          <WindowRow
            // biome-ignore lint/suspicious/noArrayIndexKey: a day's windows have no identity but their place
            key={index}
            which={{ day: dayName, number: index + 1 }}
            hours={hours}
            disabled={!windows.on}
            onChange={(changed) => onChange(withChangedWindow(windows, index, changed))}
            onRemove={removable ? () => onChange(withoutWindow(windows, index)) : undefined}
          />
        ))}
      </ol>
      {canTakeAnotherWindow(windows) && (
        <Button
          variant="ghost"
          size="sm"
          aria-label={t('booking.windows.addTo', { day: dayName })}
          onClick={() => onChange(withAddedWindow(windows))}
        >
          <Plus aria-hidden />
          {t('booking.windows.add')}
        </Button>
      )}
    </li>
  )
}

type WindowProps = {
  which: { day: string; number: number }
  hours: Hours
  disabled: boolean
  onChange: (changed: Partial<Hours>) => void
  onRemove?: () => void
}

function WindowRow({ which, hours, disabled, onChange, onRemove }: WindowProps) {
  const { t } = useTranslation()

  return (
    <li className="flex items-center gap-3">
      <TimeSelect
        label={t('booking.windows.fromOf', which)}
        value={hours.from}
        disabled={disabled}
        onChange={(from) => onChange({ from })}
      />
      <span aria-hidden className="text-muted-foreground">
        –
      </span>
      <TimeSelect
        label={t('booking.windows.toOf', which)}
        value={hours.to}
        disabled={disabled}
        onChange={(to) => onChange({ to })}
      />
      {onRemove && (
        <Button
          variant="ghost"
          size="icon"
          aria-label={t('booking.windows.remove', which)}
          onClick={onRemove}
        >
          <Trash2 aria-hidden />
        </Button>
      )}
    </li>
  )
}

type TimeProps = { label: string; value: string; disabled: boolean; onChange: (time: string) => void }

function TimeSelect({ label, value, disabled, onChange }: TimeProps) {
  return (
    <Select value={value} disabled={disabled} onValueChange={onChange}>
      <SelectTrigger className="w-24" aria-label={label}>
        <SelectValue />
      </SelectTrigger>
      <SelectContent>
        {QUARTER_HOURS.map((time) => (
          <SelectItem key={time} value={time}>
            {formatClockTime(time)}
          </SelectItem>
        ))}
      </SelectContent>
    </Select>
  )
}
