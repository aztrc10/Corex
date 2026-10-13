// Last build step: writes the prerendered public pages, the noindex shell and the sitemap next to
// the client build. The rendering itself lives in src/entry-server.ts, built to dist-ssr/.
import { mkdir, readFile, writeFile } from 'node:fs/promises'
import { dirname, join } from 'node:path'
import { fileURLToPath, pathToFileURL } from 'node:url'

const root = join(dirname(fileURLToPath(import.meta.url)), '..')
const dist = join(root, 'dist')
const { prerender } = await import(pathToFileURL(join(root, 'dist-ssr', 'entry-server.js')).href)

const shell = await readFile(join(dist, 'index.html'), 'utf8')
for (const { file, content } of await prerender(shell)) {
  const target = join(dist, file)
  await mkdir(dirname(target), { recursive: true })
  await writeFile(target, content)
  console.log(`prerendered dist/${file}`)
}
