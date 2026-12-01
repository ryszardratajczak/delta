import { cartTotals, lastLines, type Cart } from './cart'
import { formatMoney } from './money'

const SHOWN_LINES = 3

// Always at the side: the lines added last and the totals; the button opens the whole cart.
export default function CartPreview({ cart, onOpen }: { cart: Cart; onOpen: () => void }) {
  const totals = cartTotals(cart)

  return (
    <div className="preview">
      <button type="button" onClick={onOpen}>
        Koszyk ({cart.size})
      </button>
      {cart.size > SHOWN_LINES && <div>…</div>}
      <ol>
        {lastLines(cart, SHOWN_LINES).map(({ number, line }) => (
          <li key={line.product.id} value={number} title={line.product.name}>
            <span>{line.product.sku}</span>
            <span>{line.quantity}</span>
          </li>
        ))}
      </ol>
      <dl>
        <dt>Netto</dt>
        <dd>{formatMoney(totals.net)}</dd>
        <dt>Brutto</dt>
        <dd>{formatMoney(totals.gross)}</dd>
      </dl>
    </div>
  )
}
