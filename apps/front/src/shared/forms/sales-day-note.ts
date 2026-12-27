import type { TFunction } from 'i18next'
import type { SalesDay } from '@/shared/lib/sales-calendar'
import { nameOfSchoolHolidays } from '@/shared/lib/zones-on-holiday-names'

/** An ordinary working day gets no note. */
export function noteOf(salesDay: SalesDay, t: TFunction): string | null {
  switch (salesDay.nature) {
    case 'weekend':
      return salesDay.holiday ? t(`dates.publicHolidays.${salesDay.holiday}`) : t('dates.salesDay.weekend')
    case 'publicHoliday':
      return t(`dates.publicHolidays.${salesDay.holiday}`)
    case 'bridge':
      return t('dates.salesDay.bridge')
    case 'schoolHolidays':
      return nameOfSchoolHolidays(salesDay.zonesOnHoliday, t)
    case 'workday':
      return null
  }
}
