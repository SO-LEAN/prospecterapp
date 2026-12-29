import { execFileSync } from 'node:child_process'
import { chmodSync, copyFileSync, mkdirSync, mkdtempSync, readFileSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { dirname, join, resolve } from 'node:path'
import { describe, expect, it } from 'vitest'

const RELEASE = resolve('script/release')

/** An object of the bucket as the double keeps it: its content and what S3 keeps beside it. */
interface StoredObject {
  body: string
  contentType?: string
  cacheControl?: string
  metadata?: Record<string, string>
  tags?: Record<string, string>
}

type Bucket = Record<string, StoredObject>

/**
 * The AWS CLI as the release calls it: an instance's parameters, named after it, and a bucket kept in the JSON file
 * $BUCKET, each object by its key. A recursive copy puts every file; a sync skips a file the bucket holds unchanged.
 */
const AWS_CLI = `#!/usr/bin/env node
const { existsSync, readFileSync, readdirSync, statSync, writeFileSync } = require('node:fs')
const { join, relative } = require('node:path')
const args = process.argv.slice(2)
const option = (name) => { const at = args.indexOf(name); return at === -1 ? undefined : args[at + 1] }
const options = (name) => args.flatMap((arg, at) => (arg === name ? [args[at + 1]] : []))
const bucket = existsSync(process.env.BUCKET) ? JSON.parse(readFileSync(process.env.BUCKET, 'utf8')) : {}
const save = () => writeFileSync(process.env.BUCKET, JSON.stringify(bucket))
const keyOf = (uri) => uri.replace(/^s3:\\/\\/[^/]+\\/?/, '')
const typeOf = (file) => ({ js: 'text/javascript', css: 'text/css', svg: 'image/svg+xml', html: 'text/html' })[file.split('.').pop()] ?? 'binary/octet-stream'
const filesOf = (folder) => readdirSync(folder).flatMap((name) => statSync(join(folder, name)).isDirectory() ? filesOf(join(folder, name)) : [join(folder, name)])
const excluded = (key) => options('--exclude').some((pattern) => pattern.endsWith('/*') ? key.startsWith(pattern.slice(0, -1)) : key === pattern)
const put = (key, file) => { bucket[key] = { body: readFileSync(file, 'utf8'), contentType: typeOf(file), cacheControl: option('--cache-control') } }
const fail = (message) => { process.stderr.write(message + '\\n'); process.exit(1) }
const [service, command] = args
if (service === 'ssm') {
  const name = option('--name'), instance = name.split('/')[2]
  if (process.env.NO_BUCKET === instance) fail('ParameterNotFound')
  if (name.endsWith('/front/bucket')) console.log('prospecter-' + instance + '-front')
  if (name.endsWith('/front/url')) console.log('https://' + instance + '.prospecter.test')
} else if (service === 's3' && (command === 'sync' || (command === 'cp' && args.includes('--recursive')))) {
  const [folder, to] = [args[2], args[3]]
  const prefix = keyOf(to) === '' ? '' : keyOf(to) + '/'
  for (const file of filesOf(folder)) {
    const key = prefix + relative(folder, file)
    const unchanged = command === 'sync' && bucket[key]?.body === readFileSync(file, 'utf8')
    if (!excluded(relative(folder, file)) && !unchanged) put(key, file)
  }
  save()
} else if (service === 's3' && command === 'cp') {
  const [from, to] = [args[2], args[3]]
  if (from.startsWith('s3://')) {
    if (process.env.READ_FAILS) fail('fatal error: An error occurred (403) when calling the HeadObject operation: Forbidden')
    const object = bucket[keyOf(from)]
    if (object === undefined) fail('fatal error: An error occurred (404) when calling the HeadObject operation: Not Found')
    writeFileSync(to, object.body)
  } else { put(keyOf(to), from); save() }
} else if (service === 's3api' && command === 'head-object') {
  if (process.env.HEAD_FAILS) fail('An error occurred (403) when calling the HeadObject operation: Forbidden')
  const object = bucket[option('--key')]
  if (object === undefined) fail('An error occurred (404) when calling the HeadObject operation: Not Found')
  console.log(object.contentType + '\\t' + object.cacheControl)
} else if (service === 's3api' && command === 'copy-object') {
  if (process.env.COPY_FAILS) fail('An error occurred (500) when calling the CopyObject operation: Internal Error')
  const key = option('--key'), source = bucket[option('--copy-source').replace(/^[^/]+\\//, '')]
  const pairs = (value) => Object.fromEntries((value ?? '').split(/[,&]/).filter(Boolean).map((pair) => pair.split('=')))
  bucket[key] = {
    body: source.body,
    contentType: option('--metadata-directive') === 'REPLACE' ? option('--content-type') : source.contentType,
    cacheControl: option('--metadata-directive') === 'REPLACE' ? option('--cache-control') : source.cacheControl,
    metadata: option('--metadata-directive') === 'REPLACE' ? pairs(option('--metadata')) : source.metadata,
    tags: option('--tagging-directive') === 'REPLACE' ? pairs(option('--tagging')) : source.tags,
  }
  save()
} else fail('Unknown command: ' + args.join(' '))
`

/** A folder holding the AWS CLI's double and the buckets it keeps, one JSON file per instance. */
function aMachine(): string {
  const folder = mkdtempSync(join(tmpdir(), 'release-'))
  mkdirSync(join(folder, 'bin'))
  writeFileSync(join(folder, 'bin/aws'), AWS_CLI)
  chmodSync(join(folder, 'bin/aws'), 0o755)
  return folder
}

/**
 * A build of the front in build/front: its index.html as written in the repository, its assets/ folder, which Vite
 * always writes, and the given files.
 */
function aBuild(machine: string, files: string[]): void {
  const build = join(machine, 'build/front')
  execFileSync('rm', ['-rf', build])
  mkdirSync(join(build, 'assets'), { recursive: true })
  copyFileSync('index.html', join(build, 'index.html'))
  for (const file of files) {
    mkdirSync(dirname(join(build, file)), { recursive: true })
    writeFileSync(join(build, file), `the content of ${file}`)
  }
}

function bucketFileOf(machine: string, instance: string): string {
  return join(machine, `bucket-${instance}.json`)
}

/** Releases the build of the machine on the instance, with the given environment for the double. */
function released(machine: string, instance = 'dev', env: Record<string, string> = {}): string {
  return execFileSync('sh', [RELEASE, instance], {
    cwd: machine,
    env: {
      ...process.env,
      PATH: `${join(machine, 'bin')}:${process.env.PATH}`,
      BUCKET: bucketFileOf(machine, instance),
      ...env,
    },
    encoding: 'utf8',
  })
}

function bucketOf(machine: string, instance = 'dev'): Bucket {
  return JSON.parse(readFileSync(bucketFileOf(machine, instance), 'utf8')) as Bucket
}

function indexReleasedOn(machine: string, instance: string): Document {
  return new DOMParser().parseFromString(bucketOf(machine, instance)['index.html']?.body ?? '', 'text/html')
}

function contentOf(page: Document, property: string): string | null | undefined {
  return page.querySelector(`meta[property="${property}"]`)?.getAttribute('content')
}

describe("the release of the front writes its instance's address in the site card's tags", () => {
  it('gives each instance its own address, from the same build', () => {
    const machine = aMachine()
    aBuild(machine, [])

    released(machine, 'dev')
    released(machine, 'prod')
    const onDev = indexReleasedOn(machine, 'dev')
    const onProd = indexReleasedOn(machine, 'prod')

    expect(contentOf(onDev, 'og:url')).toBe('https://dev.prospecter.test/')
    expect(contentOf(onDev, 'og:image')).toBe('https://dev.prospecter.test/site-card.png')
    expect(contentOf(onProd, 'og:url')).toBe('https://prod.prospecter.test/')
    expect(contentOf(onProd, 'og:image')).toBe('https://prod.prospecter.test/site-card.png')
  })
})

describe('the release of the front on a new instance', () => {
  it('waits for the apply that creates the bucket', () => {
    const machine = aMachine()
    aBuild(machine, [])

    const output = released(machine, 'dev', { NO_BUCKET: 'dev' })

    expect(output).toBe(
      'The front of dev has no bucket yet: the release is put after the apply that creates it\n',
    )
  })
})

describe("the release of the front puts the build's files at the bucket's root", () => {
  it('caches a hashed file for a year', () => {
    const machine = aMachine()
    aBuild(machine, ['assets/index-B1x9QzPk.js'])

    released(machine)

    expect(bucketOf(machine)['assets/index-B1x9QzPk.js']).toEqual({
      body: 'the content of assets/index-B1x9QzPk.js',
      contentType: 'text/javascript',
      cacheControl: 'public, max-age=31536000, immutable',
    })
  })
})

describe('the release of the front has the browser revalidate its index.html at each visit', () => {
  it('puts the index.html at the root, never cached without asking', () => {
    const machine = aMachine()
    aBuild(machine, [])

    released(machine)

    expect(bucketOf(machine)['index.html']).toMatchObject({
      contentType: 'text/html',
      cacheControl: 'no-cache',
    })
  })
})

describe('the release of the front caches for a day the files that keep their name from one build to the next', () => {
  it('caches a public file for a day, then serves it for a week while it revalidates it', () => {
    const machine = aMachine()
    aBuild(machine, ['favicon.svg'])

    released(machine)

    expect(bucketOf(machine)['favicon.svg']).toEqual({
      body: 'the content of favicon.svg',
      contentType: 'image/svg+xml',
      cacheControl: 'public, max-age=86400, stale-while-revalidate=604800',
    })
  })
})

describe('the release of the front leaves out what the build holds for the local stack only', () => {
  it.each(['config.js', 'docs/event-storming/index.html'])(
    'does not put %s, which comes from elsewhere on an instance',
    (file) => {
      const machine = aMachine()
      aBuild(machine, [file])

      released(machine)

      expect(Object.keys(bucketOf(machine))).not.toContain(file)
    },
  )
})

describe('the release of the front keeps the list of the files in use', () => {
  it("lists the build's files except its index.html and what it does not put", () => {
    const machine = aMachine()
    aBuild(machine, [
      'favicon.svg',
      'assets/index-B1x9QzPk.js',
      'config.js',
      'docs/event-storming/index.html',
    ])

    released(machine)

    expect(bucketOf(machine)['deployed-files']?.body).toBe('assets/index-B1x9QzPk.js\nfavicon.svg\n')
  })
})

/** The bucket once a first build was released, then a second one that replaced it. */
function replacedBy(first: string[], second: string[], env: Record<string, string> = {}): Bucket {
  const machine = aMachine()
  aBuild(machine, first)
  released(machine)
  aBuild(machine, second)
  released(machine, 'dev', env)
  return bucketOf(machine)
}

describe('the release of the front tags the files the previous build used and the new one does not', () => {
  it('tags a file the new build does not hold, for the bucket to remove it 30 days later', () => {
    const bucket = replacedBy(['assets/index-B1x9QzPk.js'], ['assets/index-C7mW2rTe.js'])

    expect(bucket['assets/index-B1x9QzPk.js']?.tags).toEqual({ superseded: 'true' })
  })

  it('keeps a superseded file as it was served, for a page opened on the previous build to load it', () => {
    const bucket = replacedBy(['assets/index-B1x9QzPk.js'], ['assets/index-C7mW2rTe.js'])

    expect(bucket['assets/index-B1x9QzPk.js']).toMatchObject({
      body: 'the content of assets/index-B1x9QzPk.js',
      contentType: 'text/javascript',
      cacheControl: 'public, max-age=31536000, immutable',
    })
  })

  it('dates its supersession in its metadata, the change that lets S3 copy it onto itself', () => {
    const bucket = replacedBy(['assets/index-B1x9QzPk.js'], ['assets/index-C7mW2rTe.js'])

    expect(bucket['assets/index-B1x9QzPk.js']?.metadata?.superseded).toMatch(
      /^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/,
    )
  })

  it('puts a superseded file again, untagged, when a later build holds it again (a rollback)', () => {
    const machine = aMachine()
    aBuild(machine, ['assets/index-B1x9QzPk.js'])
    released(machine)
    aBuild(machine, ['assets/index-C7mW2rTe.js'])
    released(machine)
    aBuild(machine, ['assets/index-B1x9QzPk.js'])

    released(machine)

    expect(bucketOf(machine)['assets/index-B1x9QzPk.js']?.tags).toBeUndefined()
  })

  it('lists only the new build as in use after tagging the files of the previous one', () => {
    const bucket = replacedBy(['assets/index-B1x9QzPk.js'], ['assets/index-C7mW2rTe.js'])

    expect(bucket['deployed-files']?.body).toBe('assets/index-C7mW2rTe.js\n')
  })

  it('tags the files of a build whose release was cut after it went live', () => {
    const machine = aMachine()
    aBuild(machine, ['assets/index-B1x9QzPk.js'])
    released(machine)
    aBuild(machine, ['assets/index-C7mW2rTe.js'])
    expect(() => released(machine, 'dev', { COPY_FAILS: '1' })).toThrow()
    aBuild(machine, ['assets/index-D4nV8sLq.js'])

    released(machine)

    expect(bucketOf(machine)['assets/index-C7mW2rTe.js']?.tags).toEqual({ superseded: 'true' })
  })

  it('goes on past a listed file the bucket does not hold', () => {
    const machine = aMachine()
    aBuild(machine, ['assets/index-B1x9QzPk.js', 'assets/chunk-Q8vR3mXa.js'])
    released(machine)
    const bucket = bucketOf(machine)
    delete bucket['assets/chunk-Q8vR3mXa.js']
    writeFileSync(bucketFileOf(machine, 'dev'), JSON.stringify(bucket))
    aBuild(machine, ['assets/index-C7mW2rTe.js'])

    released(machine)

    expect(bucketOf(machine)['assets/index-B1x9QzPk.js']?.tags).toEqual({ superseded: 'true' })
  })

  it('fails when it cannot read a file to tag', () => {
    expect(() =>
      replacedBy(['assets/index-B1x9QzPk.js'], ['assets/index-C7mW2rTe.js'], { HEAD_FAILS: '1' }),
    ).toThrow(/HeadObject operation: Forbidden/)
  })

  it('puts nothing when it cannot read the list of the files in use', () => {
    const machine = aMachine()
    aBuild(machine, ['assets/index-B1x9QzPk.js'])
    released(machine)
    aBuild(machine, ['assets/index-C7mW2rTe.js'])

    expect(() => released(machine, 'dev', { READ_FAILS: '1' })).toThrow(/HeadObject operation: Forbidden/)
    expect(bucketOf(machine)['assets/index-C7mW2rTe.js']).toBeUndefined()
    expect(bucketOf(machine)['deployed-files']?.body).toBe('assets/index-B1x9QzPk.js\n')
  })

  it('leaves alone a file both builds hold', () => {
    const bucket = replacedBy(['favicon.svg', 'assets/index-B1x9QzPk.js'], ['favicon.svg'])

    expect(bucket['favicon.svg']?.tags).toBeUndefined()
  })
})
