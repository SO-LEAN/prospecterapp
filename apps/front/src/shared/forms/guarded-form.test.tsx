import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { holdsUnsavedChanges, useGuardedForm } from './guarded-form'

function ANameForm() {
  const form = useGuardedForm<{ name: string }>({ defaultValues: { name: 'Babbage' } })

  return (
    <form>
      <label>
        Nom
        <input {...form.register('name')} />
      </label>
    </form>
  )
}

describe('a guarded form', () => {
  it('holds no unsaved change as it opens', () => {
    render(<ANameForm />)

    expect(holdsUnsavedChanges()).toBe(false)
  })

  it('holds unsaved changes once a field changes', async () => {
    render(<ANameForm />)

    await userEvent.type(screen.getByLabelText('Nom'), ' & Co')

    expect(holdsUnsavedChanges()).toBe(true)
  })

  it('holds no unsaved change once it leaves the page', async () => {
    const { unmount } = render(<ANameForm />)
    await userEvent.type(screen.getByLabelText('Nom'), ' & Co')

    unmount()

    expect(holdsUnsavedChanges()).toBe(false)
  })
})
