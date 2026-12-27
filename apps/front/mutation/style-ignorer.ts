/**
 * The SPA's mutation leaves the class names out: the `className` attributes and the calls that build classes. Vitest
 * computes no style (jsdom, `css: false`), so no test of the SPA can tell that a class changed. The journeys and the
 * QA judge the style (`docs/architecture/tests.md`, "Mutation testing"). Stryker reports each mutant inside them as
 * ignored, with this reason.
 */
import { declareValuePlugin, PluginKind } from '@stryker-mutator/api/plugin'
import type { babel } from '@stryker-mutator/instrumenter'

export const STYLE = 'A class name: Vitest computes no style, so the journeys and the QA judge it'

/** The front's functions that build class names: `cn` (`src/shared/lib/utils.ts`) and class-variance-authority's `cva`. */
const CLASS_BUILDERS = ['cn', 'cva']

export const styleIgnorer = {
  shouldIgnore(path: babel.NodePath): string | undefined {
    return isClassNameAttribute(path) || isCallToClassBuilder(path) ? STYLE : undefined
  },
}

function isClassNameAttribute(path: babel.NodePath): boolean {
  return path.isJSXAttribute() && path.node.name.name === 'className'
}

function isCallToClassBuilder(path: babel.NodePath): boolean {
  const callee = path.isCallExpression() ? path.get('callee') : undefined
  return callee?.isIdentifier() === true && CLASS_BUILDERS.includes(callee.node.name)
}

/** The plugins Stryker loads from this file (`stryker.config.json`, `plugins`), the ignorer `style` among its `ignorers`. */
export const strykerPlugins = [declareValuePlugin(PluginKind.Ignore, 'style', styleIgnorer)]
