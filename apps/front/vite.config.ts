/// <reference types="vitest/config" />
import { fileURLToPath, URL } from 'node:url'
import babel from '@rolldown/plugin-babel'
import tailwindcss from '@tailwindcss/vite'
import { tanstackRouter } from '@tanstack/router-plugin/vite'
import react, { reactCompilerPreset } from '@vitejs/plugin-react'
import { defineConfig, type Rolldown } from 'vite'
import type { TestProjectConfiguration } from 'vitest/config'
import { siteAddressOfTheStack } from './vite/site-address.ts'

const PUBLIC_HOST = 'prospecter.localhost'
/** The port of the host the stack is published on: 443 for the main checkout, its own for a worktree (ADR 0116). */
const PUBLIC_PORT = Number(process.env.PUBLIC_PORT ?? 443)

const typedRoutesSplitByRoute = tanstackRouter({
  target: 'react',
  autoCodeSplitting: true,
  routesDirectory: './src/routes',
  generatedRouteTree: './src/app/routeTree.gen.ts',
})

const reactCompiler = babel({ presets: [reactCompilerPreset()] })

/**
 * A form typed key by key takes seconds when `make ci` runs the other checks beside the tests (ADR 0109). So does a hook
 * that runs Prospecting's wall, the largest, in a page.
 */
const TIMEOUT_OF_A_TEST_SHARING_THE_MACHINE = 20_000

/**
 * One jsdom per worker instead of one per file, which took 30 % of the run. Each file still gets its own window and its
 * own modules, in a VM context of its own (ADR 0207).
 */
const ONE_DOM_PER_WORKER = 'vmThreads'

/**
 * A worker in a VM context frees its memory less reliably: it is started again once it holds half of the container's
 * memory. A worktree's worker reached 1.25 GB of its 2 GB, beside a test that runs TypeScript on a copy of the front.
 */
const MEMORY_A_WORKER_HOLDS_BEFORE_ITS_RESTART = '50%'

/**
 * The code beside the SPA: the CloudFront function, the mutation summary, the list of the checks a change needs, the
 * lint rules, the release script and the dev server's plugin, then the event storming's generator, a project of its own
 * that make check-event-storming runs alone. Their tests once held hundreds of megabytes, which a VM worker beside the
 * SPA's tests kept until it outgrew the container. So each of their files runs in a process of its own, which gives its
 * memory back when it ends (ADR 0210, 0227). None covers a line of the SPA, so the SPA's mutation runs none of them
 * (ADR 0233).
 */
const TOOLS_TESTED_APART = [
  'infra/**/*.test.ts',
  'mutation/**/*.test.ts',
  'checks/**/*.test.ts',
  'lint/**/*.test.ts',
  'script/**/*.test.ts',
  'vite/**/*.test.ts',
]
const THE_GENERATOR_TESTS = ['event-storming/**/*.test.ts']
const A_PROCESS_PER_FILE = 'forks'

/** The walls the tests of the event storming's page script open, built before those tests (docs/architecture/tests.md). */
const WALLS_THE_SCRIPT_OPENS = './event-storming/test/scripted-walls.ts'

/** The tests of the SPA, the project the SPA's mutation runs alone (`mutation/vitest-spa.config.ts`). */
export const THE_SPA_TESTS = {
  extends: true,
  test: {
    name: 'spa',
    include: ['src/**/*.test.{ts,tsx}'],
    pool: ONE_DOM_PER_WORKER,
    vmMemoryLimit: MEMORY_A_WORKER_HOLDS_BEFORE_ITS_RESTART,
  },
} satisfies TestProjectConfiguration

/** The chunk of the map, MapLibre itself, loaded with the map only (`geo-map.tsx`): beyond it, a chunk is warned. */
const SIZE_OF_THE_MAP_LOADED_ON_DEMAND_KB = 1_200

/**
 * The modules of the SPA transformed as the dev server starts, the components the routes load on demand among them:
 * the first page a stack serves, after a deployment, renders in a second instead of waiting for each of them.
 */
const MODULES_OF_THE_SPA = [
  './src/main.tsx',
  './src/{app,features,routes,shared}/**/*.tsx',
  '!./src/**/*.test.tsx',
]

/** Tailwind generates the stylesheet without a sourcemap, by design: the warning of any other plugin is kept. */
const keepAllButTheMissingSourcemapOfTailwind: NonNullable<Rolldown.InputOptions['onLog']> = (
  level,
  log,
  handler,
) => {
  const missingSourcemapOfTailwind =
    log.code === 'SOURCEMAP_BROKEN' && log.plugin?.startsWith('@tailwindcss/vite')
  if (!missingSourcemapOfTailwind) handler(level, log)
}

export default defineConfig({
  plugins: [
    typedRoutesSplitByRoute,
    react(),
    reactCompiler,
    tailwindcss(),
    siteAddressOfTheStack(PUBLIC_PORT),
  ],
  resolve: {
    alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) },
  },
  server: {
    host: '0.0.0.0',
    port: 5173,
    strictPort: true,
    allowedHosts: [PUBLIC_HOST],
    hmr: { host: PUBLIC_HOST, protocol: 'wss', clientPort: PUBLIC_PORT },
    warmup: { clientFiles: MODULES_OF_THE_SPA },
  },
  build: {
    target: 'es2024',
    sourcemap: true,
    chunkSizeWarningLimit: SIZE_OF_THE_MAP_LOADED_ON_DEMAND_KB,
    rolldownOptions: {
      checks: { bundlerTimings: false },
      onLog: keepAllButTheMissingSourcemapOfTailwind,
    },
  },
  test: {
    environment: 'jsdom',
    setupFiles: ['./src/test/setup.ts'],
    css: false,
    testTimeout: TIMEOUT_OF_A_TEST_SHARING_THE_MACHINE,
    hookTimeout: TIMEOUT_OF_A_TEST_SHARING_THE_MACHINE,
    projects: [
      THE_SPA_TESTS,
      { extends: true, test: { name: 'tools', include: TOOLS_TESTED_APART, pool: A_PROCESS_PER_FILE } },
      {
        extends: true,
        test: {
          name: 'event-storming',
          include: THE_GENERATOR_TESTS,
          pool: A_PROCESS_PER_FILE,
          globalSetup: [WALLS_THE_SCRIPT_OPENS],
        },
      },
    ],
  },
})
