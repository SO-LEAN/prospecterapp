import { Controller, type FieldValues, type Path } from 'react-hook-form'
import { DateField } from './date-field'
import { FormField, type FormFieldProps } from './form-field'

type Props<Values extends FieldValues> = Omit<FormFieldProps<Values>, 'children' | 'name'> & {
  /** "2026-12-21" */
  dayName: Path<Values>
  /** "10:00" */
  timeName: Path<Values>
  /** The duration strikes the slots that the exchange would overlap. */
  durationInMinutes?: number
  timeOptional?: boolean
  offersToday?: boolean
}

/** The field gives its label and its error to its direct child, so the `Controller`s wrap the field. */
export function DateTimeField<Values extends FieldValues>({
  form,
  dayName,
  timeName,
  durationInMinutes,
  timeOptional,
  offersToday,
  ...field
}: Props<Values>) {
  return (
    <Controller
      control={form.control}
      name={dayName}
      render={({ field: day }) => (
        <Controller
          control={form.control}
          name={timeName}
          render={({ field: time }) => (
            <FormField form={form} name={timeName} {...field}>
              <DateField
                day={day.value}
                onDayChange={day.onChange}
                offersToday={offersToday}
                time={{
                  value: time.value,
                  onChange: time.onChange,
                  durationInMinutes,
                  optional: timeOptional,
                }}
              />
            </FormField>
          )}
        />
      )}
    />
  )
}
