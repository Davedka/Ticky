// tests/import-source.test.mjs
// A tanárok.js → adatbázis import nap-felismerése.
//
// Regresszió: a 'Hétfo' (sima o) írásmódú bejegyzések korábban kimaradtak az
// importból (üres hétfő), ezért volt eltérés a beszúrt sorok számában.

import assert from 'node:assert/strict'

import { dayToIndex, foldDayName } from '../scripts/import-source.mjs'

assert.equal(dayToIndex('Hétfő'), 1, 'pontos magyar napnév')
assert.equal(dayToIndex('Hétfo'), 1, 'ékezet nélküli ő is hétfő')
assert.equal(dayToIndex('  csütörtök '), 4, 'kisbetű és szóköz sem zavar')
assert.equal(dayToIndex('Pentek'), 5, 'ékezet nélküli péntek')
assert.equal(dayToIndex('Szombat'), null, 'hétvégi nap nem tanítási nap')
assert.equal(dayToIndex(''), null, 'üres érték')
assert.equal(foldDayName('ÚÜŰ'), 'uuu', 'hosszú és rövid ékezetek is lecserélődnek')

console.log('import-source: mind a 7 ellenőrzés sikeres.')
