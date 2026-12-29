// Stops a deploy when the build came out broken. Sometimes the bundler puts extra library code into the React file
// (about 330 kB instead of about 290 kB), and the site then crashes with "Cannot read properties of null (reading 'useState')".
// Building again from a clean checkout fixes it.
import { readdirSync, statSync } from 'node:fs'
import path from 'node:path'

const dir = path.resolve(import.meta.dirname, '../dist/assets')
const react = readdirSync(dir).find((name) => /^react-.*\.js$/.test(name))
const size = react ? statSync(path.join(dir, react)).size : 0
const LIMIT = 310 * 1024

if (!react || size > LIMIT) {
  console.error(`\n✗ Broken build: ${react ?? 'no react-*.js'} is ${Math.round(size / 1024)} kB (limit ${LIMIT / 1024} kB). Do not deploy it.`)
  console.error('  Fix: git checkout -- frontend/src  (or git stash && git stash pop), then npm run build again.\n')
  process.exit(1)
}
console.log(`✓ Build check passed: ${react} ${Math.round(size / 1024)} kB`)
