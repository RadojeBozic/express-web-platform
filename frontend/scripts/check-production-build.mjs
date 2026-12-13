import { readdir, readFile } from 'node:fs/promises'
import { resolve, join, relative, dirname } from 'node:path'
import { fileURLToPath } from 'node:url'

const root = resolve(dirname(fileURLToPath(import.meta.url)), '../dist')
async function files(dir) {
  const entries = await readdir(dir, { withFileTypes: true })
  return (await Promise.all(entries.map(e => e.isDirectory() ? files(join(dir, e.name)) : [join(dir, e.name)]))).flat()
}
const problems = []
for (const file of await files(root)) {
  const name = relative(root, file)
  if (name.endsWith('.map')) problems.push(`${name}: production sourcemap`)
  if (!/\.(js|css|html)$/.test(name)) continue
  const content = await readFile(file, 'utf8')
  // Bare localhost in Axios' URL parser is a library fallback, not an application API endpoint.
  if (/https?:\/\/(?:localhost|127\.0\.0\.1|\[::1\])(?::\d+|\/api)/i.test(content)) problems.push(`${name}: local application URL`)
  if (/tok_visa|pk_test_|sk_(?:test|live)_|rk_(?:test|live)_|stripe-test|@vite\/client/.test(content)) problems.push(`${name}: test/payment secret or development marker`)
}
if (problems.length) throw new Error(`Production build hygiene failed:\n${problems.join('\n')}`)
console.log('Production build hygiene passed: no local API URLs, Stripe test routes/tokens, secrets, HMR or sourcemaps.')
