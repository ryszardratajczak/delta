import type { OrderItemInput, Problem, Product } from './api'

export const VAT_RATE = 23

export type CartLine = { product: Product; quantity: number }

// One line per product: adding a product again adds to its line, so the order never has a product twice.
export type Cart = Map<number, CartLine>

export function addToCart(cart: Cart, product: Product, quantity: number): Cart {
  const next = new Map(cart)
  next.set(product.id, { product, quantity: (cart.get(product.id)?.quantity ?? 0) + quantity })

  return next
}

export function setQuantity(cart: Cart, productId: number, quantity: number): Cart {
  const line = cart.get(productId)
  if (!line) {
    return cart
  }

  const next = new Map(cart)
  next.set(productId, { ...line, quantity })

  return next
}

export function removeFromCart(cart: Cart, productId: number): Cart {
  const next = new Map(cart)
  next.delete(productId)

  return next
}

// How many more pieces of the product can go to the cart, as far as the list of products knows.
export function availableToAdd(cart: Cart, product: Product): number {
  return product.stock - (cart.get(product.id)?.quantity ?? 0)
}

// The same as Order::gross() of the backend: VAT on the whole net sum, rounded half up, in integers.
export function grossOf(net: number, vatRate = VAT_RATE): number {
  return Math.floor((net * (100 + vatRate) + 50) / 100)
}

export function cartTotals(cart: Cart): { net: number; gross: number } {
  let net = 0
  for (const line of cart.values()) {
    net += line.quantity * line.product.netPrice
  }

  return { net, gross: grossOf(net) }
}

export function toOrderItems(cart: Cart): OrderItemInput[] {
  return [...cart.values()].map((line) => ({ productId: line.product.id, quantity: line.quantity }))
}

// A positive whole number of pieces, or null: "2" → 2; "0", "-1", "1.5", "2a", "" → null.
export function parseQuantity(text: string): number | null {
  const trimmed = text.trim()

  return /^[1-9]\d{0,8}$/.test(trimmed) ? Number(trimmed) : null
}

// The lines added last, for the cart preview, each with its number in the whole cart (1, 2, …).
export function lastLines(cart: Cart, count: number): { number: number; line: CartLine }[] {
  return [...cart.values()].map((line, index) => ({ number: index + 1, line })).slice(-count)
}

// After a refusal for the stock (409): each product short of pieces gets what is available, or leaves the cart.
export function fitToStock(cart: Cart, shortages: NonNullable<Problem['shortages']>): Cart {
  const next = new Map(cart)
  for (const { productId, available } of shortages) {
    const line = next.get(productId)
    if (!line) {
      continue
    }
    if (available > 0) {
      next.set(productId, { product: { ...line.product, stock: available }, quantity: available })
    } else {
      next.delete(productId)
    }
  }

  return next
}

const STORAGE_KEY = 'delta.cart'

// The cart survives a reload of the page. The prices kept here are only a preview: the backend takes its own.
export function saveCart(cart: Cart, storage: Pick<Storage, 'setItem'>): void {
  storage.setItem(STORAGE_KEY, JSON.stringify([...cart.values()]))
}

export function loadCart(storage: Pick<Storage, 'getItem'>): Cart {
  try {
    const lines = JSON.parse(storage.getItem(STORAGE_KEY) ?? '[]') as CartLine[]

    return new Map(lines.map((line) => [line.product.id, line]))
  } catch {
    return new Map()
  }
}
