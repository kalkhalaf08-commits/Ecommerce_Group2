import { NavLink, Outlet } from 'react-router-dom'
import { useAuth } from '../hooks/useAuth.js'
import HealthDots from './HealthDots.jsx'

const NAV = [
  { to: '/', label: 'Dashboard', icon: '▦', end: true },
  { to: '/products', label: 'Products', icon: '◫' },
  { to: '/orders', label: 'Orders', icon: '☰' },
  { to: '/inventory', label: 'Inventory', icon: '▤' },
  { to: '/diagnostics', label: 'Diagnostics', icon: '✚' },
]

export default function Layout() {
  const { user, logout } = useAuth()

  return (
    <div className="shell">
      <aside className="sidebar">
        <div className="brand">
          <span className="brand-mark">S</span>
          <div>
            <strong>Shop Admin</strong>
            <div className="muted small">Test console</div>
          </div>
        </div>
        <nav>
          {NAV.map((item) => (
            <NavLink key={item.to} to={item.to} end={item.end} className="nav-link">
              <span className="nav-icon">{item.icon}</span>
              {item.label}
            </NavLink>
          ))}
        </nav>
        <a className="side-link" href="/shop" target="_blank" rel="noreferrer">
          Open customer shop ↗
        </a>
      </aside>

      <div className="main">
        <header className="topbar">
          <HealthDots />
          <div className="row gap">
            <div className="user-chip">
              <strong>{user.name}</strong>
              <span className="muted small">{user.email}</span>
            </div>
            <button className="btn btn-sm" onClick={logout}>
              Sign out
            </button>
          </div>
        </header>
        <main className="content">
          <Outlet />
        </main>
      </div>
    </div>
  )
}
