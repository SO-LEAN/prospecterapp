import { useEffect } from 'react'
import { type FieldValues, type UseFormProps, useForm } from 'react-hook-form'
import { create } from 'zustand'

const useChangedForms = create<{ count: number }>(() => ({ count: 0 }))

export const holdsUnsavedChanges = () => useChangedForms.getState().count > 0

/** Keeps Backspace from leaving the page while the values differ from the default values, until the form unmounts. */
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
