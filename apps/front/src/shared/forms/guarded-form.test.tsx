import { readdirSync, readFileSync } from 'node:fs'
import { join, relative } from 'node:path'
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

const SRC = join(import.meta.dirname, '../..')
/** The forms outside the shell, where Backspace never goes back: the sign-in, the sign-up and the public booking page. */
const OUTSIDE_THE_SHELL = [
  'features/sign-in/',
  'features/sign-up/',
  'features/booking/',
  'shared/forms/guarded-form.ts',
]
const IMPORTS_USE_FORM = /import\s*\{[^}]*\buseForm\b[^}]*\}\s*from\s*'react-hook-form'/

/** The front's source files that build a form with React Hook Form's own `useForm`. */
function filesUsingUseForm(): string[] {
  return readdirSync(SRC, { recursive: true, encoding: 'utf8' })
    .filter((file) => /\.tsx?$/.test(file) && !/\.test\.tsx?$/.test(file))
    .filter((file) => IMPORTS_USE_FORM.test(readFileSync(join(SRC, file), 'utf8')))
    .map((file) => relative(SRC, join(SRC, file)))
}

describe('the forms of the shell', () => {
  it('are all guarded forms', () => {
    const unguarded = filesUsingUseForm().filter(
      (file) => !OUTSIDE_THE_SHELL.some((outside) => file.startsWith(outside)),
    )

    expect(unguarded).toEqual([])
  })
})
