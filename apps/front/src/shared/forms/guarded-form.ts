import { useEffect } from 'react'
import { type FieldValues, type UseFormProps, useForm } from 'react-hook-form'
import { create } from 'zustand'

/** How many forms on the page hold changes not saved yet. */
const useChangedForms = create<{ count: number }>(() => ({ count: 0 }))

/** Whether a form on the page holds changes not saved yet. */
export const holdsUnsavedChanges = () => useChangedForms.getState().count > 0

/**
 * React Hook Form's form, whose changes not saved yet keep the member on the page: Backspace does not go back while
 * it holds them. It holds them while its values differ from those it opened with, and until it leaves the page.
 */
export function useGuardedForm<Values extends FieldValues>(options: UseFormProps<Values>) {
  const form = useForm<Values>(options)
  useCounted(form.formState.isDirty)
  return form
}

function useCounted(changed: boolean) {
  useEffect(() => {
    if (!changed) return
    useChangedForms.setState(({ count }) => ({ count: count + 1 }))
    return () => useChangedForms.setState(({ count }) => ({ count: count - 1 }))
  }, [changed])
}
