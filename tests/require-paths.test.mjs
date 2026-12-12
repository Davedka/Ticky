// tests/require-paths.test.mjs
// Minden PHP `require`/`include` __DIR__-hez viszonyított útvonala létező
// fájlra mutat-e.
//
// Regresszió: a webes (kézi) feltöltéskor a utils/lyukas_ora.php
// „lyukasora.php” néven került fel, és minden rá hivatkozó végpont (tanár,
// osztály, helyettesítés) fatális hibával leállt – a CI ezt nem jelezte.
// A Linux (Render, CI) kis-/nagybetű-érzékeny, ezért az egyezés is az.
//
// Opcionális argumentum: a vizsgált tároló gyökere (alapból ez a tároló).

import assert from 'node:assert/strict'
import { existsSync, readdirSync, readFileSync, statSync } from 'node:fs'
import { dirname, join, relative, resolve } from 'node:path'

const ROOT = resolve(process.argv[2] ?? resolve(import.meta.dirname, '..'))
const BACKEND = join(ROOT, 'ticky-backend')
const KIHAGYOTT_MAPPAK = new Set(['.git', 'node_modules', 'vendor'])
// require_once __DIR__ . '/x.php'  |  require __DIR__.'/x.php'  |  include(__DIR__ . "/x.php")
const REQUIRE_MINTA = /\b(?:require|include)(?:_once)?\s*\(?\s*__DIR__\s*\.\s*(['"])([^'"]+)\1/g

function phpFajlok(mappa) {
  const fajlok = []
  for (const nev of readdirSync(mappa)) {
    if (KIHAGYOTT_MAPPAK.has(nev)) continue
    const utvonal = join(mappa, nev)
    if (statSync(utvonal).isDirectory()) fajlok.push(...phpFajlok(utvonal))
    else if (nev.endsWith('.php')) fajlok.push(utvonal)
  }
  return fajlok
}

assert.ok(existsSync(BACKEND), `nincs ticky-backend mappa itt: ${ROOT}`)

const fajlok = phpFajlok(BACKEND)
assert.ok(fajlok.length > 0, 'egyetlen PHP fájl sem található – rossz a gyökérkönyvtár?')

let hivatkozasok = 0
const hianyzok = []
for (const fajl of fajlok) {
  const forras = readFileSync(fajl, 'utf8')
  for (const talalat of forras.matchAll(REQUIRE_MINTA)) {
    hivatkozasok++
    const cel = resolve(dirname(fajl), '.' + talalat[2])
    if (!existsSync(cel)) {
      hianyzok.push(`${relative(ROOT, fajl)} → ${relative(ROOT, cel)}`)
    }
  }
}

assert.ok(hivatkozasok > 0, 'egyetlen __DIR__-es require sem található – megváltozott a kódalak?')
assert.deepEqual(
  hianyzok,
  [],
  'Nem létező fájlra hivatkozó require (rossz néven feltöltött fájl?):\n  ' + hianyzok.join('\n  ')
)

console.log(`require-paths: mind a(z) ${hivatkozasok} hivatkozás létező fájlra mutat (${fajlok.length} PHP fájl).`)
