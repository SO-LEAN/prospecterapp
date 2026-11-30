import { Controller, type FieldValues } from 'react-hook-form'
import { DateField } from './date-field'
import { FormField, type FormFieldProps } from './form-field'

/** "2026-11-17T16:00" -> its day "2026-11-17" and its time "16:00", as the sales date picker chooses them. */
export const dayAndTimeOf = (moment: string) => {
  const [day = '', time = ''] = moment.split('T')
  return { day, time }
}

/**
 * A form's moment that has already passed, written "2026-11-17T16:00", chosen in the sales date picker for a past
 * moment. The `Controller` wraps the field: the field gives its label and its error to its direct child, the picker.
 */
export function PastMomentField<Values extends FieldValues>({
  form,
  name,
  ...field
}: Omit<FormFieldProps<Values>, 'children'>) {
  return (
    <Controller
      control={form.control}
      name={name}
      render={({ field: moment }) => {
        const { day, time } = dayAndTimeOf(moment.value)
        return (
          <FormField form={form} name={name} {...field}>
            <DateField
              past
              day={day}
              onDayChange={(chosenDay) => moment.onChange(`${chosenDay}T${time}`)}
              time={{ value: time, onChange: (chosenTime) => moment.onChange(`${day}T${chosenTime}`) }}
            />
          </FormField>
        )
      }}
    />
  )
}
