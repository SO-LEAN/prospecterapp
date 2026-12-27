import { execFileSync } from 'node:child_process'
import { chmodSync, copyFileSync, mkdirSync, mkdtempSync, readFileSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join, resolve } from 'node:path'
import { describe, expect, it } from 'vitest'

const RELEASE = resolve('script/release')

/**
 * The AWS CLI as the release calls it: an instance's parameters, named after it, and a bucket that keeps a copy of each
 * file put in it under the folder $BUCKET, by its key.
 */
const AWS_CLI = `#!/bin/sh
case "$1 $2" in
  'ssm get-parameter')
    instance=$(echo "$4" | cut -d / -f 3)
    case "$4" in
      */front/bucket) echo "prospecter-$instance-front" ;;
      */front/url) echo "https://$instance.prospecter.test" ;;
    esac ;;
  's3 cp')
    key=\${4#s3://*/}
    mkdir -p "$BUCKET/$(dirname "$key")"
    cp "$3" "$BUCKET/$key" ;;
esac
`

/** A folder holding a build of the front (its index.html as written in the repository) and the AWS CLI's double. */
function aBuild(): string {
  const folder = mkdtempSync(join(tmpdir(), 'release-'))
  mkdirSync(join(folder, 'build/front'), { recursive: true })
  copyFileSync('index.html', join(folder, 'build/front/index.html'))
  mkdirSync(join(folder, 'bin'))
  writeFileSync(join(folder, 'bin/aws'), AWS_CLI)
  chmodSync(join(folder, 'bin/aws'), 0o755)
  return folder
}

/** The index.html the instance's bucket holds once the build is released there. */
function releasedOn(build: string, instance: string): Document {
  const bucket = join(build, 'bucket', instance)
  execFileSync('sh', [RELEASE, instance, '0123456789ab'], {
    cwd: build,
    env: { ...process.env, PATH: `${join(build, 'bin')}:${process.env.PATH}`, BUCKET: bucket },
  })
  const html = readFileSync(join(bucket, 'releases/0123456789ab/index.html'), 'utf8')
  return new DOMParser().parseFromString(html, 'text/html')
}

function contentOf(page: Document, property: string): string | null | undefined {
  return page.querySelector(`meta[property="${property}"]`)?.getAttribute('content')
}

describe("the release of the front writes its instance's address in the site card's tags", () => {
  it('gives each instance its own address, from the same build', () => {
    const build = aBuild()

    const onDev = releasedOn(build, 'dev')
    const onProd = releasedOn(build, 'prod')

    expect(contentOf(onDev, 'og:url')).toBe('https://dev.prospecter.test/')
    expect(contentOf(onDev, 'og:image')).toBe('https://dev.prospecter.test/site-card.png')
    expect(contentOf(onProd, 'og:url')).toBe('https://prod.prospecter.test/')
    expect(contentOf(onProd, 'og:image')).toBe('https://prod.prospecter.test/site-card.png')
  })
})
