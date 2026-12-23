import type { ComponentProps } from 'react'
import { Controller, type FieldValues, type Path, type UseFormReturn } from 'react-hook-form'
import { DateField } from './date-field'
import { FormField, type FormFieldProps } from './form-field'

/** "2026-11-17T16:00" -> "2026-11-17" and "16:00". */
export const dayAndTimeOf = (moment: string) => {
  const [day = '', time = ''] = moment.split('T')
  return { day, time }
}

type PickerProps<Values extends FieldValues> = Omit<
  ComponentProps<typeof DateField>,
  'day' | 'onDayChange' | 'time' | 'past'
> & {
  form: UseFormReturn<Values>
  name: Path<Values>
}

/**
 * Each change reads the moment the form holds at that instant: Enter on a typed moment changes its day, then its time,
 * before the picker renders again.
 */
export function PastMomentPicker<Values extends FieldValues>({ form, name, ...picker }: PickerProps<Values>) {
  const held = () => dayAndTimeOf(form.getValues(name))

  return (
    <Controller
      control={form.control}
      name={name}
      render={({ field: moment }) => {
        const { day, time } = dayAndTimeOf(moment.value)
        return (
          <DateField
            {...picker}
            past
            day={day}
            onDayChange={(chosenDay) => moment.onChange(`${chosenDay}T${held().time}`)}
            time={{ value: time, onChange: (chosenTime) => moment.onChange(`${held().day}T${chosenTime}`) }}
          />
        )
      }}
    />
  )
}

export function PastMomentField<Values extends FieldValues>({
  form,
  name,
  ...field
}: Omit<FormFieldProps<Values>, 'children'>) {
  return (
    <FormField form={form} name={name} {...field}>
      <PastMomentPicker form={form} name={name} />
    </FormField>
  )
}
