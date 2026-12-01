import { useEffect, useState } from 'react'
import { fetchOrders, type Order } from './api'
import OrderList from './OrderList'

// /admin/zamowienia: all the orders, for the staff. Without a login, as the task does not want one.
export default function AdminOrders() {
  const [orders, setOrders] = useState<Order[]>([])
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    fetchOrders()
      .then(setOrders)
      .catch(() => setError('Nie udało się pobrać zamówień.'))
  }, [])

  return (
    <main>
      <header className="top">
        <h1>Delta: zamówienia (obsługa)</h1>
        <a href="/">← Sklep</a>
      </header>
      {error ? <p className="error">{error}</p> : <OrderList orders={orders} />}
    </main>
  )
}
