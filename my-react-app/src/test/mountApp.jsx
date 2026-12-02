import { render } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter } from 'react-router-dom'
import { vi } from 'vitest'
import App from '../App.jsx'
import { customerTokenStore, tokenStore } from '../api/http.js'
import { AuthProvider } from '../context/AuthProvider.jsx'
import { CartProvider } from '../context/CartProvider.jsx'
import { CustomerAuthProvider } from '../context/CustomerAuthProvider.jsx'
import { ToastProvider } from '../context/ToastProvider.jsx'
import { createFakeBackend } from './fakeBackend.js'

/**
 * Renders the whole app (same provider stack as main.jsx) against the in-memory fake backend.
 * Options: signedIn (admin, default true), customerSignedIn (default false), springDown, prepare(backend).
 */
export function mountApp(route = '/', options = {}) {
  const backend = createFakeBackend(options)
  vi.stubGlobal('fetch', backend.fetch)
  if (options.signedIn !== false) tokenStore.set('admin-token')
  if (options.customerSignedIn) customerTokenStore.set('customer-token')
  options.prepare?.(backend)

  render(
    <MemoryRouter initialEntries={[route]}>
      <ToastProvider>
        <AuthProvider>
          <CustomerAuthProvider>
            <CartProvider>
              <App />
            </CartProvider>
          </CustomerAuthProvider>
        </AuthProvider>
      </ToastProvider>
    </MemoryRouter>,
  )

  return { backend, user: userEvent.setup() }
}
