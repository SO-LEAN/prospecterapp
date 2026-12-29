import { execFileSync } from 'node:child_process'
import { chmodSync, existsSync, mkdirSync, mkdtempSync, readFileSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { dirname, join, resolve } from 'node:path'
import { describe, expect, it } from 'vitest'

const DOCUMENTS = resolve('script/documents')

interface StoredObject {
  body: string
  cacheControl?: string
}

/**
 * The AWS CLI as the script calls it: an instance's bucket parameter, named after it, and a bucket kept in the JSON
 * file $BUCKET, each object by its key. A sync puts every file, and with --delete removes what the folder lacks.
 */
const AWS_CLI = `#!/usr/bin/env node
const { existsSync, readFileSync, readdirSync, statSync, writeFileSync } = require('node:fs')
const { join, relative } = require('node:path')
const args = process.argv.slice(2)
const option = (name) => { const at = args.indexOf(name); return at === -1 ? undefined : args[at + 1] }
const bucket = existsSync(process.env.BUCKET) ? JSON.parse(readFileSync(process.env.BUCKET, 'utf8')) : {}
const filesOf = (folder) => readdirSync(folder).flatMap((name) => statSync(join(folder, name)).isDirectory() ? filesOf(join(folder, name)) : [join(folder, name)])
const fail = (message) => { process.stderr.write(message + '\\n'); process.exit(1) }
const [service, command] = args
if (service === 'ssm') {
  if (process.env.NO_BUCKET) fail('ParameterNotFound')
  console.log('prospecter-' + option('--name').split('/')[2] + '-front')
} else if (service === 's3' && command === 'sync') {
  const [folder, to] = [args[2], args[3]]
  const prefix = to.replace(/^s3:\\/\\/[^/]+\\//, '') + '/'
  const keys = filesOf(folder).map((file) => {
    const key = prefix + relative(folder, file)
    bucket[key] = { body: readFileSync(file, 'utf8'), cacheControl: option('--cache-control') }
    return key
  })
  if (args.includes('--delete')) for (const key of Object.keys(bucket)) if (key.startsWith(prefix) && !keys.includes(key)) delete bucket[key]
  writeFileSync(process.env.BUCKET, JSON.stringify(bucket))
} else fail('Unknown command: ' + args.join(' '))
`

/** A folder holding the AWS CLI's double, and the documents the given files make in apps/front/public/docs. */
function aMachine(documents: string[]): string {
  const machine = mkdtempSync(join(tmpdir(), 'documents-'))
  mkdirSync(join(machine, 'bin'))
  writeFileSync(join(machine, 'bin/aws'), AWS_CLI)
  chmodSync(join(machine, 'bin/aws'), 0o755)
  writtenDocuments(machine, documents)
  return machine
}

function writtenDocuments(machine: string, documents: string[]): void {
  const folder = join(machine, 'apps/front/public/docs')
  execFileSync('rm', ['-rf', folder])
  mkdirSync(folder, { recursive: true })
  for (const document of documents) {
    mkdirSync(dirname(join(folder, document)), { recursive: true })
    writeFileSync(join(folder, document), `the content of ${document}`)
  }
}

function put(machine: string, env: Record<string, string> = {}): string {
  return execFileSync('sh', [DOCUMENTS, 'dev'], {
    cwd: machine,
    env: {
      ...process.env,
      PATH: `${join(machine, 'bin')}:${process.env.PATH}`,
      BUCKET: join(machine, 'bucket.json'),
      ...env,
    },
    encoding: 'utf8',
  })
}

function bucketOf(machine: string): Record<string, StoredObject> {
  const file = join(machine, 'bucket.json')
  return existsSync(file) ? (JSON.parse(readFileSync(file, 'utf8')) as Record<string, StoredObject>) : {}
}

describe("the documents generated from the code go under the bucket's docs/", () => {
  it('puts each document there, revalidated at each visit', () => {
    const machine = aMachine(['event-storming/booking/index.html'])

    put(machine)

    expect(bucketOf(machine)['docs/event-storming/booking/index.html']).toEqual({
      body: 'the content of event-storming/booking/index.html',
      cacheControl: 'no-cache',
    })
  })

  it('removes a document the code no longer generates', () => {
    const machine = aMachine(['event-storming/booking/index.html', 'event-storming/billing/index.html'])
    put(machine)
    writtenDocuments(machine, ['event-storming/booking/index.html'])

    put(machine)

    expect(Object.keys(bucketOf(machine))).toEqual(['docs/event-storming/booking/index.html'])
  })

  it('waits for the apply that creates the bucket of a new instance', () => {
    const machine = aMachine(['event-storming/booking/index.html'])

    const output = put(machine, { NO_BUCKET: '1' })

    expect(output).toBe(
      'The front of dev has no bucket yet: the documents are put after the apply that creates it\n',
    )
  })
})
