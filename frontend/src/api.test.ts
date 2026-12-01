import { describe, expect, it } from 'vitest'
import { ApiError, fetchOrders, fetchProducts, INSUFFICIENT_STOCK, placeOrder } from './api'
import { fakeApi, order, problem, products } from './test/fakeApi'

describe('api', () => {
  it('asks for the products with the search text in the address', async () => {
    const fetchMock = fakeApi()

    const found = await fetchProducts('kd 11', new AbortController().signal)

    expect(fetchMock.mock.calls[0]?.[0]).toBe('/api/products?q=kd%2011')
    expect(found).toEqual([])
    expect(await fetchProducts('', new AbortController().signal)).toEqual(products)
  })

  it('reads the orders', async () => {
    fakeApi()

    expect(await fetchOrders()).toEqual([order])
  })

  it('sends an order as JSON and gives back the saved one', async () => {
    const fetchMock = fakeApi()

    const saved = await placeOrder([{ productId: 5, quantity: 2 }])

    const init = fetchMock.mock.calls[0]?.[1]
    expect(init?.method).toBe('POST')
    expect(init?.body).toBe('{"items":[{"productId":5,"quantity":2}]}')
    expect(init?.headers).toEqual({ Accept: 'application/json', 'Content-Type': 'application/json' })
    expect(saved).toEqual(order)
  })

  it('throws a refusal as ApiError with its Problem Details', async () => {
    const shortages = [{ productId: 2, sku: 'DS-3WF1000-EI-2N/P', requested: 2, available: 1 }]
    fakeApi({ placeOrder: () => problem({ type: INSUFFICIENT_STOCK, status: 409, shortages }) })

    const error = await placeOrder([{ productId: 2, quantity: 2 }]).catch((caught: unknown) => caught)

    expect(error).toBeInstanceOf(ApiError)
    expect((error as ApiError).problem.shortages).toEqual(shortages)
    expect((error as ApiError).message).toBe('English text for curl')
  })
})
