import { render, screen } from '@testing-library/react'
import { describe, expect, it, vi } from 'vitest'
import AdminOrders from './AdminOrders'
import App from './App'
import { fakeApi, json } from './test/fakeApi'

describe('the staff page', () => {
  it('lists the orders with their items, prices and totals', async () => {
    fakeApi()
    render(<AdminOrders />)

    const heading = await screen.findByRole('heading', { name: /^Zamówienie nr 7, / })
    const article = heading.closest('article') as HTMLElement
    expect(article).toHaveTextContent('MIERNIK UNIWERSALNYKD11297235,51 zł71,02 zł')
    expect(article).toHaveTextContent('Razem netto71,02 zł')
    expect(article).toHaveTextContent('Razem brutto (VAT 23%)87,35 zł')
  })

  it('says when there are no orders', async () => {
    fakeApi({ orders: [] })
    render(<AdminOrders />)

    expect(await screen.findByText('Brak zamówień.')).toBeInTheDocument()
  })

  it('says when the orders cannot be read', async () => {
    vi.stubGlobal('fetch', async () => json({ type: 'urn:delta:problem:http.500', status: 500 }, 500))
    render(<AdminOrders />)

    expect(await screen.findByText('Nie udało się pobrać zamówień.')).toBeInTheDocument()
  })
})

describe('the address', () => {
  it('opens the staff page at /admin/zamowienia', async () => {
    fakeApi()
    window.history.pushState({}, '', '/admin/zamowienia')
    render(<App />)

    expect(screen.getByRole('heading', { name: 'Delta: zamówienia (obsługa)' })).toBeInTheDocument()
    await screen.findByRole('heading', { name: /^Zamówienie nr 7/ })
  })

  it('opens the shop anywhere else', async () => {
    fakeApi()
    window.history.pushState({}, '', '/')
    render(<App />)

    expect(screen.getByRole('searchbox', { name: 'Szukaj produktu' })).toBeInTheDocument()
    await screen.findByRole('cell', { name: 'KD11297' })
  })
})
