import { vi } from 'vitest'
import type { Order, Problem, Product } from '../api'

// The sample products the tests use, as GET /api/products returns them.
export const products: Product[] = [
  { id: 2, name: 'BEZPRZEWODOWY MOST WI-FI', sku: 'DS-3WF1000-EI-2N/P', netPrice: 63100, stock: 1 },
  { id: 9, name: 'KAMERA IP TC-C36XN', sku: 'TC-C36XN 2ENA-28', netPrice: 55400, stock: 10 },
  { id: 7, name: 'KĄTOMIERZ ELEKTRYCZNY', sku: 'KD3561', netPrice: 6848, stock: 0 },
  { id: 5, name: 'MIERNIK UNIWERSALNY', sku: 'KD11297', netPrice: 3551, stock: 12 },
  { id: 1, name: 'SEJF NA KLUCZE', sku: 'BOX-KEY-V2', netPrice: 4373, stock: 15 },
]

export const order: Order = {
  id: 7,
  createdAt: '2026-12-01T16:14:10+01:00',
  vatRate: 23,
  totalNet: 7102,
  totalGross: 8735,
  items: [
    { productId: 5, name: 'MIERNIK UNIWERSALNY', sku: 'KD11297', quantity: 2, unitNetPrice: 3551, lineNet: 7102 },
  ],
}

export function json(body: unknown, status = 200): Response {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': status < 400 ? 'application/json' : 'application/problem+json' },
  })
}

export function problem(fields: Partial<Problem> & Pick<Problem, 'type' | 'status'>): Response {
  return json({ title: 'Error', detail: 'English text for curl', ...fields }, fields.status)
}

type Route = (url: URL, init: RequestInit | undefined) => Response | Promise<Response> | undefined

// fetch() as the API answers it: GET /api/products filters the sample products by name or SKU like the backend
// (without the relevance), GET /api/orders gives the orders, POST /api/orders is up to the test (default: the order).
export function fakeApi(options: { orders?: Order[]; placeOrder?: Route } = {}) {
  const fetchMock = vi.fn(async (input: string | URL | Request, init?: RequestInit) => {
    const url = new URL(String(input), 'http://localhost')
    if (url.pathname === '/api/products') {
      const text = (url.searchParams.get('q') ?? '').trim().toLowerCase()
      return json(products.filter((p) => `${p.name} ${p.sku}`.toLowerCase().includes(text)))
    }
    if (url.pathname === '/api/orders' && init?.method === 'POST') {
      return (await options.placeOrder?.(url, init)) ?? json(order, 201)
    }
    if (url.pathname === '/api/orders') {
      return json(options.orders ?? [order])
    }
    throw new Error(`Unexpected request ${url}`)
  })
  vi.stubGlobal('fetch', fetchMock)

  return fetchMock
}
