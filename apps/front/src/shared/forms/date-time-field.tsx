import { Controller, type FieldValues, type Path } from 'react-hook-form'
import { DateField } from './date-field'
import { FormField, type FormFieldProps } from './form-field'

type Props<Values extends FieldValues> = Omit<FormFieldProps<Values>, 'children' | 'name'> & {
  /** The form's day, written "2026-12-21". */
  dayName: Path<Values>
  /** The form's time, written "10:00". Its errors show under the field. */
  timeName: Path<Values>
  /** How long the exchange being placed lasts, to strike the slots it would overlap. */
  durationInMinutes?: number
  /** Whether the day may go without a time. */
  timeOptional?: boolean
  /** Whether « Aujourd'hui » comes first among the picker's shortcuts. */
  offersToday?: boolean
}

/**
 * A form's day and time, chosen together in the sales date picker. The `Controller`s wrap the field rather than sit
 * inside it: the field gives its label and its error to its direct child, the picker itself.
 */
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
