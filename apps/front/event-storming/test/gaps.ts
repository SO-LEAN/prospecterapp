import type { Model } from '../model.ts'

/**
 * A context's model, as if its aggregates recorded none of these events. Every intention records its event now (ADR
 * 0228, 0231), so the tests of what the wall says about a change without event make one again.
 */
export function withoutTheEvents(model: Model, ...names: string[]): Model {
  const events = new Set(
    model.stickies
      .filter((sticky) => sticky.type === 'event' && names.includes(sticky.name))
      .map((sticky) => sticky.id),
  )
  return { ...model, links: model.links.filter((link) => !events.has(link.to)) }
}

/**
 * A context's model, as if its command removed its aggregate through the repository alone, without the intention it
 * calls first.
 */
export function removedWithoutItsIntention(model: Model, command: string, intention: string): Model {
  return {
    ...model,
    links: model.links.map((link) =>
      link.from.endsWith(`\\${command}`) && link.via === intention ? { ...link, via: null } : link,
    ),
  }
}
