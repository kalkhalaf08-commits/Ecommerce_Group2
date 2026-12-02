import { screen, waitFor, within } from '@testing-library/react'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { customerTokenStore, tokenStore } from '../api/http.js'
import { mountApp } from './mountApp.jsx'

let backend

function mount(route, options = {}) {
  const context = mountApp(route, { signedIn: false, ...options })
  backend = context.backend
  return context.user
}

const card = (name) => screen.getByText(name).closest('article')

beforeEach(() => {
  vi.unstubAllGlobals()
  localStorage.clear()
})

describe('browsing (no account needed)', () => {
  it('lists only active products', async () => {
    mount('/shop')
    expect(await screen.findByText('Alpha Laptop')).toBeInTheDocument()
    expect(screen.getByText('Beta Phone')).toBeInTheDocument()
    expect(screen.queryByText('Gamma Retired')).not.toBeInTheDocument()
  })

  it('searches the catalogue', async () => {
    const user = mount('/shop')
    await screen.findByText('Alpha Laptop')
    await user.type(screen.getByPlaceholderText('Search products…'), 'phone')
    await waitFor(() => expect(screen.queryByText('Alpha Laptop')).not.toBeInTheDocument())
    expect(screen.getByText('Beta Phone')).toBeInTheDocument()
  })

  it('checks availability through Laravel → Spring on the product page', async () => {
    const user = mount('/shop/products/1')
    await user.click(await screen.findByRole('button', { name: 'Check availability' }))
    expect(await screen.findByText('25 available')).toBeInTheDocument()
    expect(backend.state.calls.some((call) => call.includes('/products/1/availability'))).toBe(true)
  })

  it('shows a clear error for an unknown product', async () => {
    mount('/shop/products/999')
    expect(await screen.findByText(/was not found/)).toBeInTheDocument()
  })
})

describe('cart and checkout', () => {
  it('adds products to the cart and totals them', async () => {
    const user = mount('/shop')
    await screen.findByText('Alpha Laptop')
    await user.click(within(card('Alpha Laptop')).getByRole('button', { name: 'Add to cart' }))
    await user.click(within(card('Beta Phone')).getByRole('button', { name: 'Add to cart' }))

    await user.click(screen.getByRole('link', { name: /^Cart/ }))
    expect(await screen.findByRole('heading', { name: 'Cart' })).toBeInTheDocument()
    expect(screen.getByText('$2,098.99', { selector: 'strong' })).toBeInTheDocument() // 1299.00 + 799.99
  })

  it('asks guests to sign in, then places the order and clears the cart', async () => {
    const user = mount('/shop')
    await screen.findByText('Alpha Laptop')
    await user.click(within(card('Alpha Laptop')).getByRole('button', { name: 'Add to cart' }))
    await user.click(screen.getByRole('link', { name: /^Cart/ }))

    await user.click(await screen.findByRole('link', { name: 'Sign in to place order' }))
    await user.click(await screen.findByRole('button', { name: 'Sign in' })) // dev defaults are pre-filled
    await user.click(await screen.findByRole('button', { name: /Place order/ }))

    expect(await screen.findByText(/Order #10 received/)).toBeInTheDocument()
    expect(backend.state.stock.get(1)).toBe(24)
    expect(backend.state.orders.at(-1)).toMatchObject({ id: 10, user: 2, status: 'pending' })
    expect(JSON.parse(localStorage.getItem('shop_cart'))).toEqual([])
  })

  it('handles "out of stock": shows the remaining quantity and lets the customer fix the cart', async () => {
    const user = mount('/shop', { customerSignedIn: true })
    await screen.findByText('Beta Phone') // stock of product 2 is 4
    await user.click(within(card('Beta Phone')).getByRole('button', { name: 'Add to cart' }))
    await user.click(screen.getByRole('link', { name: /^Cart/ }))

    const quantity = await screen.findByLabelText('Quantity of Beta Phone')
    await user.clear(quantity)
    await user.type(quantity, '10')
    await user.click(screen.getByRole('button', { name: /Place order/ }))

    expect(await screen.findByText('Insufficient Stock')).toBeInTheDocument()
    expect(screen.getByText(/only 4 unit/)).toBeInTheDocument()
    expect(backend.state.stock.get(2)).toBe(4) // nothing was reserved

    await user.click(screen.getByRole('button', { name: 'Set quantity to 4' }))
    expect(screen.getByLabelText('Quantity of Beta Phone')).toHaveValue(4)
    await user.click(screen.getByRole('button', { name: /Place order/ }))

    expect(await screen.findByText(/Order #10 received/)).toBeInTheDocument()
    expect(backend.state.stock.get(2)).toBe(0)
  })

  it('keeps the cart when the page is reloaded', async () => {
    localStorage.setItem('shop_cart', JSON.stringify([{ id: 1, name: 'Alpha Laptop', sku: 'LAP-001', price: '1299.00', quantity: 2 }]))
    mount('/shop/cart')
    expect(await screen.findByText('Alpha Laptop')).toBeInTheDocument()
    expect(screen.getByLabelText('Quantity of Alpha Laptop')).toHaveValue(2)
  })
})

describe('my orders', () => {
  it('shows only my orders', async () => {
    mount('/shop/orders', {
      customerSignedIn: true,
      prepare: (b) => b.state.orders.push({ id: 99, user: 3, status: 'pending', total: '5.00', reservation: 'x', items: [] }),
    })
    expect(await screen.findByText('#1')).toBeInTheDocument()
    expect(screen.getByText('#2')).toBeInTheDocument()
    expect(screen.queryByText('#99')).not.toBeInTheDocument()
  })

  it('shows the order detail with its items and progress', async () => {
    mount('/shop/orders/1', { customerSignedIn: true })
    expect(await screen.findByRole('heading', { name: /Order #1/ })).toBeInTheDocument()
    expect(screen.getByText('Alpha Laptop')).toBeInTheDocument()
    expect(screen.getByText('confirmed')).toBeInTheDocument() // step of the progress tracker
  })

  it('refuses someone else\'s order', async () => {
    mount('/shop/orders/99', {
      customerSignedIn: true,
      prepare: (b) => b.state.orders.push({ id: 99, user: 3, status: 'pending', total: '5.00', reservation: 'x', items: [] }),
    })
    expect(await screen.findByText('You can only view your own orders.')).toBeInTheDocument()
  })

  it('sends guests to the sign-in page', async () => {
    mount('/shop/orders')
    expect(await screen.findByRole('heading', { name: 'Sign in' })).toBeInTheDocument()
  })

  it('lists notifications', async () => {
    mount('/shop/notifications', { customerSignedIn: true })
    expect(await screen.findAllByText('order placed')).toHaveLength(2)
    expect(screen.getByText('failed')).toBeInTheDocument()
  })
})

describe('accounts', () => {
  it('registers a new customer and signs them in', async () => {
    const user = mount('/shop/register')
    await user.type(await screen.findByLabelText('Name'), 'Sara Test')
    await user.type(screen.getByLabelText('Email'), 'sara@shop.test')
    await user.type(screen.getByLabelText('Password'), 'Secret123')
    await user.click(screen.getByRole('button', { name: 'Register' }))

    expect(await screen.findByText('Sara Test')).toBeInTheDocument()
    expect(customerTokenStore.get()).toMatch(/^registered-token-/)
    expect(backend.state.users['sara@shop.test'].role).toBe('customer')
  })

  it('shows field errors from the server on register', async () => {
    const user = mount('/shop/register')
    await user.type(await screen.findByLabelText('Name'), 'Dup')
    await user.type(screen.getByLabelText('Email'), 'customer@shop.test')
    await user.type(screen.getByLabelText('Password'), 'Secret123')
    await user.click(screen.getByRole('button', { name: 'Register' }))
    expect(await screen.findByText('The email has already been taken.')).toBeInTheDocument()
  })

  it('refuses administrator accounts in the shop', async () => {
    const user = mount('/shop/login')
    const email = await screen.findByLabelText('Email')
    await user.clear(email)
    await user.type(email, 'admin@shop.test')
    const password = screen.getByLabelText('Password')
    await user.clear(password)
    await user.type(password, 'Admin@12345')
    await user.click(screen.getByRole('button', { name: 'Sign in' }))
    expect(await screen.findByText(/administrator account/)).toBeInTheDocument()
    expect(customerTokenStore.get()).toBeNull()
  })

  it('keeps the admin and customer sessions independent', async () => {
    const user = mount('/shop', { signedIn: true, customerSignedIn: true })
    await user.click(await screen.findByRole('button', { name: 'Sign out' }))
    await waitFor(() => expect(customerTokenStore.get()).toBeNull())
    expect(tokenStore.get()).toBe('admin-token')
  })
})
