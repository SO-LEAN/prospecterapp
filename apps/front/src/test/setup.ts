import '@testing-library/jest-dom/vitest'
import { cleanup } from '@testing-library/react'
import { toast } from 'sonner'
import { afterEach, beforeEach, vi } from 'vitest'
import '@/shared/i18n'
import { applyLanguage } from '@/shared/i18n/language'
import { THE_MOMENT_OF_THE_TESTS } from './the-moment-of-the-tests'

// jsdom has no pointer capture, which the toasts of sonner take when pressed
Element.prototype.setPointerCapture ??= () => {}

// nor does it tell whether pointer capture is held, nor scroll: the select of Radix needs both once open
Element.prototype.hasPointerCapture ??= () => false
Element.prototype.scrollIntoView ??= () => {}

// jsdom has no ResizeObserver, which Radix uses to place a tooltip next to what it explains
globalThis.ResizeObserver ??= class {
  observe() {}
  unobserve() {}
  disconnect() {}
}

// nor the Web Animations API, with which the rows of a list's next slice arrive
Element.prototype.animate ??= () => new EventTarget() as Animation

// nor media queries: a test that needs one to match stubs matchMedia itself
window.matchMedia ??= (query: string) =>
  ({
    matches: false,
    media: query,
    onchange: null,
    addEventListener() {},
    removeEventListener() {},
    addListener() {},
    removeListener() {},
    dispatchEvent: () => false,
  }) as MediaQueryList

// nor IntersectionObserver, which tells a list that the member reached its end
globalThis.IntersectionObserver ??= class {
  readonly root = null
  readonly rootMargin = ''
  readonly scrollMargin = ''
  readonly thresholds = []
  observe() {}
  unobserve() {}
  disconnect() {}
  takeRecords() {
    return []
  }
}

// the date of every test fixed: a test moves it by vi.setSystemTime; its timers stay real unless it fakes them
beforeEach(() => {
  vi.setSystemTime(THE_MOMENT_OF_THE_TESTS)
})

// the tests read the French labels, whatever the language of jsdom or a test before
beforeEach(() => {
  applyLanguage('fr')
})

// what a test leaves in the browser's storage (the last exchange logged, the reminders shown, the cards viewed) is not the next one's
// The same goes for its toasts. Sonner keeps them after their Toaster leaves, and the next test's Toaster would show
// them again, still open. Dismissed once their Toaster is gone, they close without carrying out their gesture.
afterEach(() => {
  cleanup()
  toast.dismiss()
  localStorage.clear()
  sessionStorage.clear()
  vi.useRealTimers()
})
