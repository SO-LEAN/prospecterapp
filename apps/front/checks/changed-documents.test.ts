import { execFileSync } from 'node:child_process'
import { describe, expect, it } from 'vitest'

/** The script the dev apply asks whether the documents generated from the code must be written again (ADR 0238). */
const CHANGED_DOCUMENTS = '../../make/changed-documents.sh'

function documentsChangedBy(changedFile: string): string {
  return execFileSync('sh', [CHANGED_DOCUMENTS], { input: `${changedFile}\n`, encoding: 'utf8' }).trim()
}

describe('the documents generated from the code are written again when what they read changed', () => {
  it.each([
    'packages/core/src/Booking/Application/OpenBooking.php',
    'packages/core/features/booking/open-booking.feature',
    'apps/api/src/Booking/Controller/OpenBookingController.php',
    'packages/phpstan-rules/EventStorming/Collector.php',
  ])('writes them again for a source of the walls, %s', (source) => {
    expect(documentsChangedBy(source)).toBe('true')
  })

  it.each([
    'apps/front/event-storming/story.ts',
    'apps/front/package.json',
    'apps/front/pnpm-lock.yaml',
    'apps/front/Makefile',
  ])('writes them again for their generator, %s', (generator) => {
    expect(documentsChangedBy(generator)).toBe('true')
  })

  it.each([
    'Makefile',
    'make/aws.mk',
    '.github/workflows/terraform-apply-dev.yml',
    '.github/actions/infra-instance/action.yml',
  ])('writes them again for a file every deployment reads, %s', (shared) => {
    expect(documentsChangedBy(shared)).toBe('true')
  })
})

describe('the documents generated from the code stay as they are when nothing they read changed', () => {
  it.each([
    'apps/front/src/app/contact-page.tsx',
    'apps/front/infra/bucket.tf',
    'apps/storage/src/Kernel.php',
    'docs/architecture/infra.md',
  ])('leaves them for %s', (unread) => {
    expect(documentsChangedBy(unread)).toBe('false')
  })
})
