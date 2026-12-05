import { useEffect } from 'react'
import { type FieldValues, type UseFormProps, useForm } from 'react-hook-form'
import { create } from 'zustand'

/** How many forms on the page hold unsaved changes. */
const useChangedForms = create<{ count: number }>(() => ({ count: 0 }))

/** Whether a form on the page holds unsaved changes. */
export const holdsUnsavedChanges = () => useChangedForms.getState().count > 0

/**
 * React Hook Form's `useForm`, which keeps Backspace from leaving the page while the form holds unsaved changes. The
 * form holds them while its values differ from its default values, until it unmounts.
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
