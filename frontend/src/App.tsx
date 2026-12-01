import AdminOrders from './AdminOrders'
import Shop from './Shop'

// Two pages: the shop for a customer and the orders for the staff. The Vite dev server answers every address with
// index.html, so the address decides here.
export default function App() {
  return window.location.pathname === '/admin/zamowienia' ? <AdminOrders /> : <Shop />
}
