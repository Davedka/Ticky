// tests/osztaly-lyukas.test.mjs
// Az osztály oldal (pages/osztaly.php) lyukasóra- és csoportcímke-logikája.
//
// A függvényeket a valódi oldal <script> blokkjából vágjuk ki, és böngésző
// nélkül, egy elszigetelt vm környezetben futtatjuk. Így a teszt pontosan azt
// a kódot ellenőrzi, ami élesben fut.

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'
import vm from 'node:vm'

const ROOT = resolve(import.meta.dirname, '..')
const page = readFileSync(resolve(ROOT, 'ticky-backend/pages/osztaly.php'), 'utf8')

/** Egy `function név(...) { ... }` teljes forrása, kapcsos zárójelek párosításával. */
function extractFunction(source, name) {
  const start = source.search(new RegExp(`function ${name}\\s*\\(`))
  assert.ok(start >= 0, `nincs ilyen függvény az oldalon: ${name}`)
  const bodyStart = source.indexOf('{', source.indexOf(')', start))
  let depth = 0
  for (let i = bodyStart; i < source.length; i++) {
    if (source[i] === '{') depth++
    else if (source[i] === '}' && --depth === 0) return source.slice(start, i + 1)
  }
  throw new Error(`lezáratlan függvény: ${name}`)
}

/** Egy `const NÉV = ...` sor forrása. */
function extractConst(source, name) {
  const match = source.match(new RegExp(`const ${name}\\s*=.*`))
  assert.ok(match, `nincs ilyen konstans az oldalon: ${name}`)
  return match[0]
}

const FUNCTIONS = [
  'escHtml', 'csLabel', 'csBadgeHtml', 'hianyzoBadgeHtml', 'reszlegesBadgeHtml',
  'toMin', 'isAktiv', 'isMult', 'oraSzam', 'durBadgeHtml', 'sorszamLabel',
  'startPeriod', 'endPeriod', 'lyukasPeriods', 'aktLyukas', 'lyukasRowHtml',
  'withLyukasorak', 'hetOraRow',
]

const context = vm.createContext({ nowMinutes: 0 })
vm.runInContext([
  extractConst(page, 'PERIOD_STARTS'),
  extractConst(page, 'PERIOD_ENDS'),
  'function nowMin() { return nowMinutes }',
  ...FUNCTIONS.map(name => extractFunction(page, name)),
].join('\n'), context)

const run = (code) => vm.runInContext(code, context)
const call = (name, ...args) => context[name](...args)

/** Egy óra az API alakjában (ora_sorszam, kezdes, vegzes, ora_szam). */
function ora(period, extra = {}) {
  const starts = ['07:30', '08:20', '09:15', '10:15', '11:10', '12:05', '12:55', '13:40']
  const ends = ['08:10', '09:05', '10:00', '11:00', '11:55', '12:50', '13:35', '14:20']
  const length = extra.ora_szam || 1
  return {
    ora_sorszam: period,
    kezdes: starts[period - 1],
    vegzes: ends[period + length - 2],
    ora_szam: length,
    ora_sorszam_ig: length > 1 ? period + length - 1 : undefined,
    is_csoport: false,
    csoportok: [],
    tantargy: 'mt',
    terem: '102',
    tanar: 'TJB',
    ...extra,
  }
}

let passed = 0
function test(name, body) {
  body()
  passed++
  console.log('  ok   – ' + name)
}

console.log('\nLyukas órák (az Excel világos cellái)')

test('a nap eleji üres óra lyukas óra (9.c hétfő: 2. órától)', () => {
  assert.deepEqual([...call('lyukasPeriods', [ora(2), ora(3), ora(4)])], [1])
})

test('két óra közötti üres óra lyukas óra', () => {
  assert.deepEqual([...call('lyukasPeriods', [ora(1), ora(2), ora(4)])], [3])
})

test('az utolsó óra után nincs lyukas óra (vége a napnak)', () => {
  assert.deepEqual([...call('lyukasPeriods', [ora(1), ora(2), ora(3), ora(4), ora(5), ora(6)])], [])
})

test('a többórás blokk minden óráját lefedi', () => {
  assert.deepEqual([...call('lyukasPeriods', [ora(3, { ora_szam: 2 }), ora(6)])], [1, 2, 5])
})

test('ora_sorszam nélkül a kezdési időből számol', () => {
  const lesson = { ...ora(3), ora_sorszam: null }
  assert.deepEqual([...call('lyukasPeriods', [lesson])], [1, 2])
})

test('ismeretlen időpontú óra nem talál ki lyukas órát', () => {
  const lesson = { ...ora(3), ora_sorszam: null, kezdes: '15:00', vegzes: '15:45' }
  assert.deepEqual([...call('lyukasPeriods', [lesson])], [])
  assert.deepEqual([...call('lyukasPeriods', [])], [])
})

test('a lyukas óra sora fehér "Lyukas óra" felirat az időponttal', () => {
  const html = call('lyukasRowHtml', 1)
  assert.match(html, /Lyukas óra/)
  assert.match(html, /07:30 – 08:10/)
  assert.match(html, /class="ora-row lyukas/)
})

test('a lista sorrendben fűzi össze az órákat és a lyukas órákat', () => {
  const html = call('withLyukasorak', [ora(2), ora(4)], (o) => `[ora ${o.ora_sorszam}]`)
  const order = [...html.matchAll(/\[ora (\d)\]|<span[^>]*>(\d)<\/span>/g)].map(m => m[1] ? `ora${m[1]}` : `lyukas${m[2]}`)
  assert.deepEqual(order, ['lyukas1', 'ora2', 'lyukas3', 'ora4'])
})

test('most lyukas óra van-e: csak a lyukas óra idősávjában', () => {
  const day = [ora(2), ora(4)]
  assert.equal(call('aktLyukas', day, 7 * 60 + 45), 1, '07:45 – az 1. óra lyukas')
  assert.equal(call('aktLyukas', day, 9 * 60 + 30), 3, '09:30 – a 3. óra lyukas')
  assert.equal(call('aktLyukas', day, 8 * 60 + 30), null, '08:30 – épp órája van')
  assert.equal(call('aktLyukas', day, 8 * 60 + 15), null, '08:15 – szünet')
  assert.equal(call('aktLyukas', day, 13 * 60), null, '13:00 – vége a napnak')
  assert.equal(call('aktLyukas', [], 7 * 60 + 45), null, 'üres nap')
})

console.log('\nCsoportcímkék')

test('csak a backend által megadott csoportszám jelenik meg', () => {
  assert.equal(call('csLabel', { csoport_szam: 2 }), '2. csoport')
  assert.equal(call('csLabel', { csoport_szam: [1, 2] }), '1. és 2. csoport')
  // Felsorolás (géai, Szm): nincs szám → nincs kitalált "3. csoport".
  assert.equal(call('csLabel', {}), '')
  assert.equal(call('csBadgeHtml', {}, 'cs-mini'), '')
  assert.match(call('csBadgeHtml', { csoport_szam: 4 }, 'cs-mini'), /class="csoport-badge cs-mini">4\. csoport</)
})

test('heti nézet: a részleges órán a lyukas csoport is látszik', () => {
  const lesson = ora(7, {
    reszleges_csoport: true,
    reszleges_szoveg: 'csak az 1. csoport',
    hianyzo_szoveg: '2. csoport: lyukas óra',
  })
  const html = call('hetOraRow', lesson, 0, false)
  assert.match(html, /csak az 1\. csoport/)
  assert.match(html, /class="hianyzo-badge">2\. csoport: lyukas óra</)
})

console.log('\nStílus')

test('a lyukas óra felirata fehér, nem halványított', () => {
  const css = (selector) => {
    const match = page.match(new RegExp(`\\.${selector}\\{([^}]*)\\}`))
    assert.ok(match, `nincs CSS szabály: .${selector}`)
    return match[1]
  }
  assert.match(css('lyukas-badge'), /color:#fff\b/)
  assert.match(css('hianyzo-badge'), /color:#fff\b/)
  assert.doesNotMatch(css('ora-row\\.lyukas'), /opacity/)
})

run('void 0')
console.log(`\nMind a(z) ${passed} teszt sikeres.`)
