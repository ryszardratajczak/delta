import { useState } from 'react'
import { ApiError, INSUFFICIENT_STOCK, placeOrder, type Order, type Problem } from './api'
import { cartTotals, fitToStock, grossOf, removeFromCart, setQuantity, toOrderItems, VAT_RATE, type Cart } from './cart'
import { formatMoney } from './money'

type Props = {
  cart: Cart
  onChange: (cart: Cart) => void
  onSaved: (order: Order) => void
  // After a refusal for the stock: the list of products shows the stock again.
  onStockChanged: () => void
  onBack: () => void
}

type Shortages = NonNullable<Problem['shortages']>

// The whole cart: − and + change a quantity by one piece, "Usuń" removes the line, and the totals follow at once.
export default function CartView({ cart, onChange, onSaved, onStockChanged, onBack }: Props) {
  const [saving, setSaving] = useState(false)
  const [messages, setMessages] = useState<string[]>([])
  const [shortages, setShortages] = useState<Shortages | null>(null)
  const totals = cartTotals(cart)

  async function save() {
    // Disabled while the request runs, so a double click does not place the order twice.
    setSaving(true)
    setMessages([])
    setShortages(null)
    try {
      onSaved(await placeOrder(toOrderItems(cart)))
    } catch (error) {
      setMessages(errorMessages(error))
      if (error instanceof ApiError && error.problem.type === INSUFFICIENT_STOCK && error.problem.shortages) {
        setShortages(error.problem.shortages)
        onStockChanged()
      }
    } finally {
      setSaving(false)
    }
  }

  function fit(found: Shortages) {
    onChange(fitToStock(cart, found))
    setMessages([])
    setShortages(null)
  }

  return (
    <section>
      <h2>Zawartość koszyka</h2>
      <button type="button" className="link" onClick={onBack}>
        ← Wróć do produktów
      </button>
      {cart.size === 0 ? (
        <p>Koszyk jest pusty.</p>
      ) : (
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
              <th className="number">Ilość</th>
              <th className="number">
                Wartość netto
                <br />
                Wartość brutto
              </th>
              <th />
            </tr>
          </thead>
          <tbody>
            {[...cart.values()].map(({ product, quantity }) => (
              <tr key={product.id}>
                <td>{product.name}</td>
                <td>{product.sku}</td>
                <td className="number">
                  <span className="net">{formatMoney(product.netPrice)}</span>
                  <br />
                  <span className="gross">{formatMoney(grossOf(product.netPrice))}</span>
                </td>
                <td className="number">
                  <button
                    type="button"
                    aria-label={`Mniej: ${product.sku}`}
                    disabled={quantity <= 1}
                    onClick={() => onChange(setQuantity(cart, product.id, quantity - 1))}
                  >
                    −
                  </button>{' '}
                  {quantity}{' '}
                  <button
                    type="button"
                    aria-label={`Więcej: ${product.sku}`}
                    disabled={quantity >= product.stock}
                    onClick={() => onChange(setQuantity(cart, product.id, quantity + 1))}
                  >
                    +
                  </button>
                </td>
                <td className="number">
                  <span className="net">{formatMoney(quantity * product.netPrice)}</span>
                  <br />
                  {/* Only for information: the gross total is VAT on the whole net sum, not the sum of these. */}
                  <span className="gross">{formatMoney(grossOf(quantity * product.netPrice))}</span>
                </td>
                <td>
                  <button type="button" onClick={() => onChange(removeFromCart(cart, product.id))}>
                    Usuń
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
          <tfoot>
            <tr>
              <td colSpan={4} className="number">
                Razem netto:
              </td>
              <td className="number net">{formatMoney(totals.net)}</td>
              <td />
            </tr>
            <tr>
              <td colSpan={4} className="number">
                Razem VAT ({VAT_RATE}%):
              </td>
              <td className="number">{formatMoney(totals.gross - totals.net)}</td>
              <td />
            </tr>
            <tr>
              <th colSpan={4} className="number">
                Razem brutto:
              </th>
              <th className="number gross">{formatMoney(totals.gross)}</th>
              <td />
            </tr>
          </tfoot>
        </table>
      )}
      {messages.map((message) => (
        <p key={message} className="error">
          {message}
        </p>
      ))}
      {shortages && (
        <button type="button" onClick={() => fit(shortages)}>
          Dopasuj koszyk do dostępnych
        </button>
      )}
      <p>
        <button type="button" onClick={save} disabled={cart.size === 0 || saving}>
          {saving ? 'Zapisywanie…' : 'Zapisz zamówienie'}
        </button>
      </p>
    </section>
  )
}

// What the user reads: built from the type and members of the problem, not from its English "detail".
function errorMessages(error: unknown): string[] {
  if (!(error instanceof ApiError)) {
    return ['Nie udało się zapisać zamówienia. Spróbuj ponownie.']
  }

  const { problem } = error
  if (problem.type === INSUFFICIENT_STOCK && problem.shortages) {
    return problem.shortages.map(
      (shortage) =>
        `Za mało sztuk ${shortage.sku}: zamówiono ${shortage.requested}, dostępne ${shortage.available}.`,
    )
  }

  return ['Zamówienie zostało odrzucone. Sprawdź pozycje i spróbuj ponownie.']
}
