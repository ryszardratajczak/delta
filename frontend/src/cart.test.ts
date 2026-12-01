import { describe, expect, it } from 'vitest'
import type { Product } from './api'
import {
  addToCart,
  availableToAdd,
  cartTotals,
  fitToStock,
  grossOf,
  lastLines,
  loadCart,
  parseQuantity,
  removeFromCart,
  saveCart,
  setQuantity,
  toOrderItems,
  type Cart,
} from './cart'

const meter: Product = { id: 5, name: 'MIERNIK', sku: 'KD11297', netPrice: 3551, stock: 12 }
const safe: Product = { id: 1, name: 'SEJF', sku: 'BOX-KEY-V2', netPrice: 4373, stock: 15 }

describe('cart', () => {
  it('adds a product again to its line, never a second line', () => {
    const cart = addToCart(addToCart(addToCart(new Map(), meter, 1), safe, 2), meter, 1)

    expect(toOrderItems(cart)).toEqual([
      { productId: 5, quantity: 2 },
      { productId: 1, quantity: 2 },
    ])
  })

  it('does not change the cart it was given', () => {
    const cart: Cart = new Map()

    addToCart(cart, meter, 1)

    expect(cart.size).toBe(0)
  })

  it('sets the quantity of a line and removes a line', () => {
    let cart = addToCart(addToCart(new Map(), meter, 1), safe, 1)

    cart = setQuantity(cart, 5, 4)
    cart = removeFromCart(cart, 1)

    expect(toOrderItems(cart)).toEqual([{ productId: 5, quantity: 4 }])
  })

  it('ignores the quantity of a product not in the cart', () => {
    const cart = addToCart(new Map(), meter, 1)

    expect(setQuantity(cart, 1, 3)).toBe(cart)
  })

  it('knows how many more pieces can be added', () => {
    expect(availableToAdd(new Map(), meter)).toBe(12)
    expect(availableToAdd(addToCart(new Map(), meter, 10), meter)).toBe(2)
  })

  it('sums the lines and adds VAT on the whole net sum, as the backend', () => {
    const cart = addToCart(addToCart(new Map(), meter, 2), safe, 1)

    // 2 × 35,51 + 43,73 = 114,75 zł net; × 1,23 = 141,1425 → 141,14 zł gross.
    expect(cartTotals(cart)).toEqual({ net: 11475, gross: 14114 })
    expect(cartTotals(new Map())).toEqual({ net: 0, gross: 0 })
  })
})

describe('grossOf', () => {
  it.each([
    [0, 0],
    [100, 123],
    [50, 62], // 61,5 half up
    [1, 1], // 1,23 down
    [11475, 14114], // 14 114,25 down
  ])('%i net → %i gross', (net, gross) => {
    expect(grossOf(net)).toBe(gross)
  })
})

describe('parseQuantity', () => {
  it.each([
    ['1', 1],
    ['12', 12],
    [' 3 ', 3],
  ])('accepts %j', (text, quantity) => {
    expect(parseQuantity(text)).toBe(quantity)
  })

  it.each(['', '0', '-1', '1.5', '1,5', '2a', '01', '1e3', '9999999999'])('refuses %j', (text) => {
    expect(parseQuantity(text)).toBeNull()
  })
})

const camera: Product = { id: 9, name: 'KAMERA', sku: 'TC-C36XN 2ENA-28', netPrice: 55400, stock: 10 }
const bridge: Product = { id: 2, name: 'MOST', sku: 'DS-3WF1000-EI-2N/P', netPrice: 63100, stock: 1 }

describe('lastLines', () => {
  it('gives the lines added last with their numbers in the whole cart', () => {
    let cart: Cart = new Map()
    for (const product of [meter, safe, camera, bridge]) {
      cart = addToCart(cart, product, 1)
    }

    expect(lastLines(cart, 3).map(({ number, line }) => [number, line.product.sku])).toEqual([
      [2, 'BOX-KEY-V2'],
      [3, 'TC-C36XN 2ENA-28'],
      [4, 'DS-3WF1000-EI-2N/P'],
    ])
    expect(lastLines(addToCart(new Map(), meter, 1), 3)).toHaveLength(1)
  })
})

describe('fitToStock', () => {
  it('lowers a line to the pieces available and removes one with none', () => {
    const cart = addToCart(addToCart(addToCart(new Map(), meter, 5), safe, 2), bridge, 1)

    const fitted = fitToStock(cart, [
      { productId: 5, sku: 'KD11297', requested: 5, available: 3 },
      { productId: 2, sku: 'DS-3WF1000-EI-2N/P', requested: 1, available: 0 },
      { productId: 99, sku: 'GONE', requested: 1, available: 0 },
    ])

    expect(toOrderItems(fitted)).toEqual([
      { productId: 5, quantity: 3 },
      { productId: 1, quantity: 2 },
    ])
    expect(fitted.get(5)?.product.stock).toBe(3)
  })
})

describe('saveCart and loadCart', () => {
  it('keep the cart across a reload of the page', () => {
    const storage = new Map<string, string>()
    const fake = {
      setItem: (key: string, value: string) => void storage.set(key, value),
      getItem: (key: string) => storage.get(key) ?? null,
    }
    const cart = addToCart(addToCart(new Map(), meter, 2), safe, 1)

    saveCart(cart, fake)

    expect(loadCart(fake)).toEqual(cart)
  })

  it('start with an empty cart when nothing or something broken is kept', () => {
    expect(loadCart({ getItem: () => null }).size).toBe(0)
    expect(loadCart({ getItem: () => '{not json' }).size).toBe(0)
  })
})
