import { render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { INSUFFICIENT_STOCK } from './api'
import { saveCart, type Cart } from './cart'
import Shop from './Shop'
import { fakeApi, json, order, problem, products } from './test/fakeApi'

const [bridge, camera, , meter, safe] = products

// The row of a product (or of a cart line) by its SKU.
function row(sku: string): HTMLElement {
  const cell = screen.getByRole('cell', { name: sku })
  const tableRow = cell.closest('tr')
  if (!tableRow) throw new Error(`No row of ${sku}`)

  return tableRow
}

async function addToCart(user: ReturnType<typeof userEvent.setup>, sku: string, quantity: number) {
  const productRow = row(sku)
  const input = within(productRow).getByRole('textbox')
  await user.clear(input)
  await user.type(input, String(quantity))
  await user.click(within(productRow).getByRole('button', { name: 'Do koszyka' }))
}

function preview(): HTMLElement {
  const button = screen.getByRole('button', { name: /^Koszyk/ })

  return button.closest('.preview') as HTMLElement
}

async function renderShop() {
  const user = userEvent.setup()
  render(<Shop />)
  expect(screen.getByText('Ładowanie…')).toBeInTheDocument()
  await screen.findByRole('cell', { name: 'KD11297' })

  return user
}

describe('the product list', () => {
  it('shows the products with net and gross prices and their stock', async () => {
    fakeApi()
    await renderShop()

    const meterRow = row('KD11297')
    expect(meterRow).toHaveTextContent('MIERNIK UNIWERSALNY')
    expect(meterRow).toHaveTextContent('35,51 zł')
    expect(meterRow).toHaveTextContent('43,68 zł')
    expect(meterRow).toHaveTextContent('12')
    expect(within(row('KD3561')).getByRole('button', { name: 'Do koszyka' })).toBeDisabled()
  })

  it('searches by the text typed', async () => {
    const fetchMock = fakeApi()
    const user = await renderShop()

    await user.type(screen.getByRole('searchbox', { name: 'Szukaj produktu' }), 'sejf')

    await waitFor(() => expect(screen.queryByRole('cell', { name: 'KD11297' })).not.toBeInTheDocument())
    expect(row('BOX-KEY-V2')).toBeInTheDocument()
    expect(fetchMock).toHaveBeenLastCalledWith('/api/products?q=sejf', expect.anything())
  })

  it('cancels the request of an older text, without an error', async () => {
    const fetchMock = fakeApi()
    const answer = fetchMock.getMockImplementation()
    let olderCancelled = false
    // The request for "s" answers only when it is cancelled: by the next key.
    fetchMock.mockImplementation(async (input, init) => {
      if (String(input).endsWith('q=s')) {
        return new Promise<Response>((_resolve, reject) =>
          init?.signal?.addEventListener('abort', () => {
            olderCancelled = true
            reject(new DOMException('Aborted', 'AbortError'))
          }),
        )
      }
      return answer!(input, init)
    })
    const user = await renderShop()

    await user.type(screen.getByRole('searchbox'), 's')
    await waitFor(() => expect(fetchMock).toHaveBeenLastCalledWith('/api/products?q=s', expect.anything()))
    await user.type(screen.getByRole('searchbox'), 'ejf')

    await waitFor(() => expect(screen.queryByRole('cell', { name: 'KD11297' })).not.toBeInTheDocument())
    expect(olderCancelled).toBe(true)
    expect(row('BOX-KEY-V2')).toBeInTheDocument()
    expect(screen.queryByText('Nie udało się pobrać produktów.')).not.toBeInTheDocument()
  })

  it('says when nothing is found', async () => {
    fakeApi()
    const user = await renderShop()

    await user.type(screen.getByRole('searchbox'), 'xyz')

    expect(await screen.findByText('Brak produktów.')).toBeInTheDocument()
  })

  it('says when the products cannot be read', async () => {
    vi.stubGlobal('fetch', async () => json({ type: 'urn:delta:problem:http.500', status: 500 }, 500))
    render(<Shop />)

    expect(await screen.findByText('Nie udało się pobrać produktów.')).toBeInTheDocument()
  })

  it('refuses a quantity that is not a positive whole number or above the stock', async () => {
    fakeApi()
    const user = await renderShop()

    await addToCart(user, 'KD11297', 0)
    expect(within(row('KD11297')).getByText('Podaj dodatnią liczbę całkowitą.')).toBeInTheDocument()

    await addToCart(user, 'KD11297', 13)
    expect(within(row('KD11297')).getByText('Można dodać jeszcze 12 szt.')).toBeInTheDocument()

    await addToCart(user, 'KD11297', 12)
    expect(within(row('KD11297')).queryByText(/Można dodać/)).not.toBeInTheDocument()
    expect(within(row('KD11297')).getByRole('button', { name: 'Do koszyka' })).toBeDisabled()
  })
})

describe('the cart preview', () => {
  it('shows the three lines added last, the count and the totals', async () => {
    fakeApi()
    const user = await renderShop()

    await addToCart(user, 'KD11297', 2)
    await addToCart(user, 'BOX-KEY-V2', 1)
    await addToCart(user, 'TC-C36XN 2ENA-28', 1)
    await addToCart(user, 'DS-3WF1000-EI-2N/P', 1)
    await addToCart(user, 'KD11297', 1)

    const box = preview()
    expect(within(box).getByRole('button')).toHaveTextContent('Koszyk (4)')
    expect(box).toHaveTextContent('…')
    expect(within(box).getAllByRole('listitem').map((item) => item.textContent)).toEqual([
      'BOX-KEY-V21',
      'TC-C36XN 2ENA-281',
      'DS-3WF1000-EI-2N/P1',
    ])
    // 3 × 35,51 + 43,73 + 554,00 + 631,00 = 1335,26 zł; × 1,23 = 1642,3698 → 1642,37 zł.
    expect(box).toHaveTextContent('Netto1335,26 zł')
    expect(box).toHaveTextContent('Brutto1642,37 zł')
  })

  it('keeps the cart across a reload of the page', async () => {
    fakeApi()
    const kept: Cart = new Map([[meter.id, { product: meter, quantity: 2 }]])
    saveCart(kept, localStorage)

    await renderShop()

    expect(within(preview()).getByRole('button')).toHaveTextContent('Koszyk (1)')
    const item = within(preview()).getByRole('listitem')
    expect(item.firstChild).toHaveTextContent('KD11297')
    expect(item.lastChild).toHaveTextContent('2')
  })
})

describe('the cart', () => {
  async function openCartWith(lines: [string, number][]) {
    const user = await renderShop()
    for (const [sku, quantity] of lines) {
      await addToCart(user, sku, quantity)
    }
    await user.click(within(preview()).getByRole('button'))
    expect(screen.getByRole('heading', { name: 'Zawartość koszyka' })).toBeInTheDocument()

    return user
  }

  it('says when it is empty', async () => {
    fakeApi()
    const user = await renderShop()

    await user.click(within(preview()).getByRole('button'))

    expect(screen.getByText('Koszyk jest pusty.')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Zapisz zamówienie' })).toBeDisabled()
  })

  it('changes a quantity by one piece, removes a line and updates the totals at once', async () => {
    fakeApi()
    const user = await openCartWith([
      ['KD11297', 2],
      ['BOX-KEY-V2', 1],
      ['DS-3WF1000-EI-2N/P', 1],
    ])

    expect(within(row('BOX-KEY-V2')).getByRole('button', { name: 'Mniej: BOX-KEY-V2' })).toBeDisabled()
    expect(within(row('DS-3WF1000-EI-2N/P')).getByRole('button', { name: /^Więcej/ })).toBeDisabled()

    await user.click(within(row('KD11297')).getByRole('button', { name: 'Więcej: KD11297' }))
    await user.click(within(row('BOX-KEY-V2')).getByRole('button', { name: 'Więcej: BOX-KEY-V2' }))
    await user.click(within(row('BOX-KEY-V2')).getByRole('button', { name: 'Mniej: BOX-KEY-V2' }))
    await user.click(within(row('DS-3WF1000-EI-2N/P')).getByRole('button', { name: 'Usuń' }))

    expect(row('KD11297')).toHaveTextContent('3')
    expect(screen.queryByRole('cell', { name: 'DS-3WF1000-EI-2N/P' })).not.toBeInTheDocument()
    // 3 × 35,51 + 43,73 = 150,26 zł; VAT 34,56 zł; 184,82 zł gross.
    const footer = screen.getAllByRole('rowgroup')[2] as HTMLElement
    expect(footer).toHaveTextContent('Razem netto:150,26 zł')
    expect(footer).toHaveTextContent('Razem VAT (23%):34,56 zł')
    expect(footer).toHaveTextContent('Razem brutto:184,82 zł')
  })

  it('goes back to the products with the link and with the search box', async () => {
    fakeApi()
    const user = await openCartWith([['KD11297', 1]])

    await user.click(screen.getByRole('button', { name: '← Wróć do produktów' }))
    expect(await screen.findByRole('heading', { name: 'Produkty' })).toBeInTheDocument()

    await user.click(within(preview()).getByRole('button'))
    await user.type(screen.getByRole('searchbox'), 'kd')
    expect(screen.getByRole('heading', { name: 'Produkty' })).toBeInTheDocument()
  })

  it('places the order, empties the cart and reads the stock again', async () => {
    let sent: unknown
    const fetchMock = fakeApi({
      placeOrder: (_url, init) => {
        sent = JSON.parse(String(init?.body))
        return undefined
      },
    })
    const user = await openCartWith([
      ['KD11297', 2],
      ['BOX-KEY-V2', 1],
    ])
    const productReads = fetchMock.mock.calls.filter(([url]) => String(url).startsWith('/api/products')).length

    await user.click(screen.getByRole('button', { name: 'Zapisz zamówienie' }))

    expect(await screen.findByText(`Zapisano zamówienie nr ${order.id}.`)).toBeInTheDocument()
    expect(sent).toEqual({ items: [{ productId: meter.id, quantity: 2 }, { productId: safe.id, quantity: 1 }] })
    expect(within(preview()).getByRole('button')).toHaveTextContent('Koszyk (0)')
    expect(screen.getByRole('heading', { name: 'Produkty' })).toBeInTheDocument()
    await waitFor(() =>
      expect(fetchMock.mock.calls.filter(([url]) => String(url).startsWith('/api/products')).length).toBeGreaterThan(
        productReads,
      ),
    )
  })

  it('shows what is short and fits the cart to the stock', async () => {
    fakeApi({
      placeOrder: () =>
        problem({
          type: INSUFFICIENT_STOCK,
          status: 409,
          shortages: [
            { productId: camera.id, sku: camera.sku, requested: 3, available: 2 },
            { productId: bridge.id, sku: bridge.sku, requested: 1, available: 0 },
          ],
        }),
    })
    const user = await openCartWith([
      ['TC-C36XN 2ENA-28', 3],
      ['DS-3WF1000-EI-2N/P', 1],
    ])

    await user.click(screen.getByRole('button', { name: 'Zapisz zamówienie' }))

    expect(await screen.findByText('Za mało sztuk TC-C36XN 2ENA-28: zamówiono 3, dostępne 2.')).toBeInTheDocument()
    expect(screen.getByText('Za mało sztuk DS-3WF1000-EI-2N/P: zamówiono 1, dostępne 0.')).toBeInTheDocument()

    await user.click(screen.getByRole('button', { name: 'Dopasuj koszyk do dostępnych' }))

    expect(row('TC-C36XN 2ENA-28')).toHaveTextContent('2')
    expect(screen.queryByRole('cell', { name: 'DS-3WF1000-EI-2N/P' })).not.toBeInTheDocument()
    expect(screen.queryByText(/Za mało sztuk/)).not.toBeInTheDocument()
  })

  it('says the order was refused, in Polish, for any other refusal', async () => {
    fakeApi({ placeOrder: () => problem({ type: 'urn:delta:problem:validation_failed', status: 422 }) })
    const user = await openCartWith([['KD11297', 1]])

    await user.click(screen.getByRole('button', { name: 'Zapisz zamówienie' }))

    expect(
      await screen.findByText('Zamówienie zostało odrzucone. Sprawdź pozycje i spróbuj ponownie.'),
    ).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Dopasuj koszyk do dostępnych' })).not.toBeInTheDocument()
  })

  it('says the order was not saved when the API cannot be reached', async () => {
    fakeApi({
      placeOrder: () => {
        throw new TypeError('Failed to fetch')
      },
    })
    const user = await openCartWith([['KD11297', 1]])

    await user.click(screen.getByRole('button', { name: 'Zapisz zamówienie' }))

    expect(await screen.findByText('Nie udało się zapisać zamówienia. Spróbuj ponownie.')).toBeInTheDocument()
  })

  it('blocks the save button while the order is being saved', async () => {
    let answer: (response: Response) => void = () => {}
    fakeApi({ placeOrder: () => new Promise<Response>((resolve) => (answer = resolve)) })
    const user = await openCartWith([['KD11297', 1]])

    await user.click(screen.getByRole('button', { name: 'Zapisz zamówienie' }))

    expect(screen.getByRole('button', { name: 'Zapisywanie…' })).toBeDisabled()
    answer(json(order, 201))
    expect(await screen.findByText(`Zapisano zamówienie nr ${order.id}.`)).toBeInTheDocument()
  })
})
