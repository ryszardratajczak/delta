import { expect, it } from 'vitest'
import { formatMoney } from './money'

it.each([
  [0, '0,00 zł'],
  [5, '0,05 zł'],
  [1299, '12,99 zł'],
  [123456, '1234,56 zł'],
  [181200, '1812,00 zł'],
  [1234567, '12 345,67 zł'],
])('%i grosze → %s', (grosze, text) => {
  expect(formatMoney(grosze)).toBe(text)
})
