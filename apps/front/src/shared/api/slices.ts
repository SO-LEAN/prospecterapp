/** ADR 0049. */
export function nextSliceOf(links: { next?: { href: string } }): string | undefined {
  const href = links.next?.href
  return href === undefined
    ? undefined
    : (new URL(href, window.location.origin).searchParams.get('after') ?? undefined)
}

/** Throws its problem, as the query bindings do. */
export function dataOf<Data>({ data, error }: { data?: Data; error?: unknown }): Data {
  if (data === undefined) {
    throw error ?? new Error('The API answered no data')
  }
  return data
}
