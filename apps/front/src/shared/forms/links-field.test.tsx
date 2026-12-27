import { render, screen, waitFor } from '@testing-library/react'
import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { describe, expect, it } from 'vitest'
import { LinksField } from './links-field'

function LinksWithTheCursor() {
  const form = useForm<{ links: string[] }>({ defaultValues: { links: [] } })
  useEffect(() => {
    form.setFocus('links')
  }, [form])
  return <LinksField form={form} name="links" />
}

describe('the links field', () => {
  it('takes the cursor in the field for a new link when its form puts it there', async () => {
    render(<LinksWithTheCursor />)

    await waitFor(() => expect(screen.getByLabelText(/^Ajouter un lien/)).toHaveFocus())
  })
})
