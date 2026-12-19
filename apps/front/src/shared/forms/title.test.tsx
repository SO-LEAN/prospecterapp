import { render, screen, waitFor } from '@testing-library/react'
import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { describe, expect, it } from 'vitest'
import { type Title, TitleField, UNKNOWN_TITLE } from './title'

function ATitleWithTheCursor() {
  const form = useForm<{ title: Title }>({ defaultValues: { title: UNKNOWN_TITLE } })
  useEffect(() => {
    form.setFocus('title')
  }, [form])
  return <TitleField form={form} name="title" />
}

describe('the title list', () => {
  it('takes the cursor when its form puts it in the field', async () => {
    render(<ATitleWithTheCursor />)

    await waitFor(() => expect(screen.getByRole('combobox', { name: /^Civilité/ })).toHaveFocus())
  })
})
