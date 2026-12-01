import { useEffect, useState } from 'react'
import { fetchProducts, type Product } from './api'
import { availableToAdd, grossOf, parseQuantity, type Cart } from './cart'
import { formatMoney } from './money'

type Props = {
  text: string
  cart: Cart
  // Changed by the parent to read the list again (e.g. the stock after an order).
  version: number
  onAdd: (product: Product, quantity: number) => void
}

export default function ProductList({ text, cart, version, onAdd }: Props) {
  // null until the first answer, so "Brak produktów." does not flash while the list is loading.
  const [products, setProducts] = useState<Product[] | null>(null)
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    // The request goes 300 ms after the last key, and a newer one cancels it: an older answer arriving late never
    // replaces the results of the newer text.
    const controller = new AbortController()
    const timer = setTimeout(() => {
      fetchProducts(text, controller.signal)
        .then((found) => {
          setProducts(found)
          setError(null)
        })
        .catch(() => {
          if (!controller.signal.aborted) {
            setError('Nie udało się pobrać produktów.')
          }
        })
    }, 300)

    return () => {
      clearTimeout(timer)
      controller.abort()
    }
  }, [text, version])

  return (
    <section>
      <h2>Produkty</h2>
      {error && <p className="error">{error}</p>}
      <table>
        <thead>
          <tr>
            <th>Nazwa</th>
            <th>SKU</th>
            <th className="number">
              Cena netto
              <br />
              Cena brutto
            </th>
            <th className="number">Dostępne</th>
            <th>Do koszyka</th>
          </tr>
        </thead>
        <tbody>
          {products?.map((product) => (
            <ProductRow key={product.id} product={product} available={availableToAdd(cart, product)} onAdd={onAdd} />
          ))}
        </tbody>
      </table>
      {products === null && !error && <p>Ładowanie…</p>}
      {products?.length === 0 && <p>Brak produktów.</p>}
    </section>
  )
}

type RowProps = {
  product: Product
  available: number
  onAdd: (product: Product, quantity: number) => void
}

function ProductRow({ product, available, onAdd }: RowProps) {
  const [quantity, setQuantity] = useState('1')
  const [error, setError] = useState<string | null>(null)

  function add() {
    const pieces = parseQuantity(quantity)
    if (pieces === null) {
      setError('Podaj dodatnią liczbę całkowitą.')
    } else if (pieces > available) {
      setError(`Można dodać jeszcze ${available} szt.`)
    } else {
      onAdd(product, pieces)
      setQuantity('1')
      setError(null)
    }
  }

  return (
    <tr>
      <td>{product.name}</td>
      <td>{product.sku}</td>
      <td className="number">
        <span className="net">{formatMoney(product.netPrice)}</span>
        <br />
        <span className="gross">{formatMoney(grossOf(product.netPrice))}</span>
      </td>
      <td className="number">{product.stock}</td>
      <td className="nowrap">
        <input
          className="quantity"
          inputMode="numeric"
          aria-label={`Liczba sztuk: ${product.sku}`}
          value={quantity}
          onChange={(event) => setQuantity(event.target.value)}
        />
        <button type="button" onClick={add} disabled={available <= 0}>
          Do koszyka
        </button>
        {error && <div className="error">{error}</div>}
      </td>
    </tr>
  )
}
