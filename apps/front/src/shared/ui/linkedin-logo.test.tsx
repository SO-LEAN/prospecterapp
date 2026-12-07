import { render } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { LinkedInLogo } from './linkedin-logo'

const theFillsOfTheLogo = () =>
  [...(render(<LinkedInLogo />).container.querySelector('svg')?.children ?? [])].map((shape) =>
    shape.getAttribute('fill'),
  )

describe('LinkedInLogo', () => {
  it('paints its « in » white under the blue square that cuts it out, whatever the ground behind the logo', () => {
    expect(theFillsOfTheLogo()).toEqual(['#FFFFFF', '#0A66C2'])
  })
})
