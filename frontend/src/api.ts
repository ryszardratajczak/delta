// The backend API (/api, passed on to nginx by Vite). Amounts are integers in grosze.

export type Product = {
  id: number
  name: string
  sku: string
  netPrice: number
  stock: number
}

export type OrderItem = {
  productId: number
  name: string
  sku: string
  quantity: number
  unitNetPrice: number
  lineNet: number
}

export type Order = {
  id: number
  createdAt: string
  vatRate: number
  totalNet: number
  totalGross: number
  items: OrderItem[]
}

export type OrderItemInput = { productId: number; quantity: number }

// Every error of the API: RFC 9457 Problem Details (see the README).
export type Problem = {
  type: string
  title: string
  status: number
  detail: string
  errors?: { pointer?: string; parameter?: string; detail: string; code: string }[]
  shortages?: { productId: number; sku: string; requested: number; available: number }[]
}

export const INSUFFICIENT_STOCK = 'urn:delta:problem:order.insufficient_stock'

export class ApiError extends Error {
  readonly problem: Problem

  constructor(problem: Problem) {
    super(problem.detail)
    this.problem = problem
  }
}

async function request<T>(url: string, init?: RequestInit): Promise<T> {
  const response = await fetch(url, { ...init, headers: { Accept: 'application/json', ...init?.headers } })
  const body: unknown = await response.json()
  if (!response.ok) {
    throw new ApiError(body as Problem)
  }

  return body as T
}

export function fetchProducts(text: string, signal: AbortSignal): Promise<Product[]> {
  return request<Product[]>(`/api/products?q=${encodeURIComponent(text)}`, { signal })
}

export function fetchOrders(): Promise<Order[]> {
  return request<Order[]>('/api/orders')
}

export function placeOrder(items: OrderItemInput[]): Promise<Order> {
  return request<Order>('/api/orders', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ items }),
  })
}
