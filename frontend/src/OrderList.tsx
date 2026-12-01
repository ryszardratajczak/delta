import type { Order } from './api'
import { formatMoney } from './money'

const dateTime = new Intl.DateTimeFormat('pl-PL', { dateStyle: 'short', timeStyle: 'medium' })

export default function OrderList({ orders }: { orders: Order[] }) {
  return (
    <section>
      {orders.length === 0 && <p>Brak zamówień.</p>}
      {orders.map((order) => (
        <article key={order.id}>
          <h3>
            Zamówienie nr {order.id}, {dateTime.format(new Date(order.createdAt))}
          </h3>
          <table>
            <thead>
              <tr>
                <th>Nazwa</th>
                <th>SKU</th>
                <th className="number">Sztuk</th>
                <th className="number">Cena netto</th>
                <th className="number">Wartość netto</th>
              </tr>
            </thead>
            <tbody>
              {order.items.map((item) => (
                <tr key={item.productId}>
                  <td>{item.name}</td>
                  <td>{item.sku}</td>
                  <td className="number">{item.quantity}</td>
                  <td className="number">{formatMoney(item.unitNetPrice)}</td>
                  <td className="number">{formatMoney(item.lineNet)}</td>
                </tr>
              ))}
            </tbody>
            <tfoot>
              <tr>
                <td colSpan={4}>Razem netto</td>
                <td className="number">{formatMoney(order.totalNet)}</td>
              </tr>
              <tr>
                <th colSpan={4}>Razem brutto (VAT {order.vatRate}%)</th>
                <th className="number">{formatMoney(order.totalGross)}</th>
              </tr>
            </tfoot>
          </table>
        </article>
      ))}
    </section>
  )
}
