import { Link, NavLink, Outlet } from 'react-router-dom'
import { useCart } from '../hooks/useCart.js'
import { useCustomerAuth } from '../hooks/useCustomerAuth.js'

export default function ShopLayout() {
  const { user, logout } = useCustomerAuth()
  const { count } = useCart()

  return (
    <div className="shop">
      <header className="shop-header">
        <Link to="/shop" className="shop-brand">
          <span className="brand-mark">S</span> Shop
        </Link>

        <nav className="shop-nav">
          <NavLink to="/shop" end>
            Products
          </NavLink>
          <NavLink to="/shop/cart">
            Cart {count > 0 && <span className="cart-badge">{count}</span>}
          </NavLink>
          {user && (
            <>
              <NavLink to="/shop/orders">My orders</NavLink>
              <NavLink to="/shop/notifications">Notifications</NavLink>
            </>
          )}
        </nav>

        <div className="row gap shop-user">
          {user ? (
            <>
              <div className="user-chip">
                <strong>{user.name}</strong>
                <span className="muted small">{user.email}</span>
              </div>
              <button className="btn btn-sm" onClick={logout}>
                Sign out
              </button>
            </>
          ) : (
            <>
              <Link className="btn btn-sm" to="/shop/login">
                Sign in
              </Link>
              <Link className="btn btn-sm btn-primary" to="/shop/register">
                Register
              </Link>
            </>
          )}
        </div>
      </header>

      <main className="shop-main">
        <Outlet />
      </main>

      <footer className="shop-footer muted small">
        Customer test portal · <Link to="/login">Admin console</Link>
      </footer>
    </div>
  )
}
