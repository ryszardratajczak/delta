import { useEffect, useState } from 'react'
import type { Order, Product } from './api'
import { addToCart, loadCart, saveCart, type Cart } from './cart'
import CartPreview from './CartPreview'
import CartView from './CartView'
import ProductList from './ProductList'

// The page of a customer: one search box, below it the products or the cart, and the cart preview at the side.
// Typing in the search box shows the products again, as in sklep.delta.poznan.pl.
export default function Shop() {
  const [cart, setCart] = useState<Cart>(() => loadCart(localStorage))
  const [text, setText] = useState('')
  const [view, setView] = useState<'products' | 'cart'>('products')
  // Changed to read the products again: their stock after an order or a refusal.
  const [productsVersion, setProductsVersion] = useState(0)
  const [savedOrderId, setSavedOrderId] = useState<number | null>(null)

  useEffect(() => saveCart(cart, localStorage), [cart])

  function search(newText: string) {
    setText(newText)
    setView('products')
  }

  function add(product: Product, quantity: number) {
    setCart(addToCart(cart, product, quantity))
    setSavedOrderId(null)
  }

  function orderSaved(order: Order) {
    setCart(new Map())
    setSavedOrderId(order.id)
    setView('products')
    setProductsVersion((version) => version + 1)
  }

  return (
    <main>
      <header className="top">
        <h1>Delta</h1>
        <input
          type="search"
          placeholder="Szukaj po nazwie lub SKU"
          aria-label="Szukaj produktu"
          value={text}
          onChange={(event) => search(event.target.value)}
        />
      </header>
      {savedOrderId !== null && <p className="success">Zapisano zamówienie nr {savedOrderId}.</p>}
      <div className="shop">
        <div>
          {view === 'products' ? (
            <ProductList text={text} cart={cart} version={productsVersion} onAdd={add} />
          ) : (
            <CartView
              cart={cart}
              onChange={setCart}
              onSaved={orderSaved}
              onStockChanged={() => setProductsVersion((version) => version + 1)}
              onBack={() => setView('products')}
            />
          )}
        </div>
        <aside>
          <CartPreview cart={cart} onOpen={() => setView('cart')} />
        </aside>
      </div>
    </main>
  )
}
