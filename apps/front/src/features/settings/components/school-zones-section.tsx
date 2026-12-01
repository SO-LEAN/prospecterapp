import { useId } from 'react'
import { useTranslation } from 'react-i18next'
import { SCHOOL_ZONES, type SchoolZone } from '@/shared/lib/school-holidays'
import { usePreferences } from '@/shared/stores/preferences'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/shared/ui/card'
import { Checkbox } from '@/shared/ui/checkbox'
import { Label } from '@/shared/ui/label'

/** The zones whose school holidays the calendar and the sales climate show, kept on this device. */
export function SchoolZonesSection() {
  const { t } = useTranslation()
  const schoolZones = usePreferences((state) => state.schoolZones)
  const setSchoolZones = usePreferences((state) => state.setSchoolZones)
  const choose = (zone: SchoolZone, chosen: boolean) =>
    setSchoolZones(SCHOOL_ZONES.filter((each) => (each === zone ? chosen : schoolZones.includes(each))))

  return (
    <Card>
      <CardHeader>
        <CardTitle>{t('settings.schoolZones.title')}</CardTitle>
        <CardDescription>{t('settings.schoolZones.description')}</CardDescription>
      </CardHeader>
      <CardContent className="space-y-4 text-sm">
        {SCHOOL_ZONES.map((zone) => (
          <ZoneChoice
            key={zone}
            zone={zone}
            chosen={schoolZones.includes(zone)}
            onCheck={(chosen) => choose(zone, chosen)}
          />
        ))}
      </CardContent>
    </Card>
  )
}

type ZoneChoiceProps = { zone: SchoolZone; chosen: boolean; onCheck: (chosen: boolean) => void }

function ZoneChoice({ zone, chosen, onCheck }: ZoneChoiceProps) {
  const { t } = useTranslation()
  const id = useId()
  const academies = `${id}-academies`

  return (
    <div className="flex items-start gap-3">
      <Checkbox
        id={id}
        checked={chosen}
        onCheckedChange={(checked) => onCheck(checked === true)}
        aria-describedby={academies}
        className="mt-0.5"
      />
      <div className="space-y-0.5">
        <Label htmlFor={id}>{t('settings.schoolZones.zone', { zone })}</Label>
        <p id={academies} className="text-muted-foreground">
          {t(`settings.schoolZones.academies.${zone}`)}
        </p>
      </div>
    </div>
  )
}
