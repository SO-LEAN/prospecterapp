import { render } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import linkedInLogo from '@/assets/platforms/linkedin.svg'
import theLogoFile from '@/assets/platforms/linkedin.svg?raw'
import { LinkedInLogo } from './linkedin-logo'

const theShapesOfTheLogo = () => [
  ...new DOMParser()
    .parseFromString(theLogoFile, 'image/svg+xml')
    .documentElement.querySelectorAll('rect, path'),
]

describe('LinkedInLogo', () => {
  it('shows the file of LinkedIn’s platform mark', () => {
    expect(render(<LinkedInLogo />).container.querySelector('img')).toHaveAttribute('src', linkedInLogo)
  })

  it('rounds the square’s corners as LinkedIn does, at any size', () => {
    expect(render(<LinkedInLogo className="size-4" />).container.querySelector('img')).toHaveClass(
      'rounded-[7%]',
      'size-4',
    )
  })

  it('paints its « in » white on a blue square that fills the whole logo, so that no ground shows through it', () => {
    expect(
      theShapesOfTheLogo().map((shape) => [
        shape.tagName,
        shape.getAttribute('fill'),
        shape.getAttribute('width'),
        shape.getAttribute('height'),
      ]),
    ).toEqual([
      ['rect', '#0A66C2', '24', '24'],
      ['path', '#FFFFFF', null, null],
    ])
  })
})
