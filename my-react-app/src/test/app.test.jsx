import { screen, within, waitFor } from '@testing-library/react'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { tokenStore } from '../api/http.js'
import { mountApp } from './mountApp.jsx'

let backend

function mount(route = '/', options = {}) {
  const context = mountApp(route, options)
  backend = context.backend
  return context.user
}

beforeEach(() => {
  vi.unstubAllGlobals()
})

describe('authentication', () => {
  it('redirects anonymous visitors to the login page', async () => {
    mount('/products', { signedIn: false })
    expect(await screen.findByRole('button', { name: 'Sign in' })).toBeInTheDocument()
  })

  it('shows the problem document when the password is wrong', async () => {
    const user = mount('/login', { signedIn: false })
    const password = await screen.findByLabelText('Password')
    await user.clear(password)
    await user.type(password, 'nope')
    await user.click(screen.getByRole('button', { name: 'Sign in' }))
    expect(await screen.findByText('Invalid email or password.')).toBeInTheDocument()
  })

  it('refuses customer accounts', async () => {
    const user = mount('/login', { signedIn: false })
    const email = await screen.findByLabelText('Email')
    await user.clear(email)
    await user.type(email, 'customer@shop.test')
    const password = screen.getByLabelText('Password')
    await user.clear(password)
    await user.type(password, 'Customer@12345')
    await user.click(screen.getByRole('button', { name: 'Sign in' }))
    expect(await screen.findByText(/administrators only/i)).toBeInTheDocument()
    expect(tokenStore.get()).toBeNull()
  })

  it('signs in as admin and lands on the dashboard', async () => {
    const user = mount('/login', { signedIn: false })
    await user.click(await screen.findByRole('button', { name: 'Sign in' }))
    expect(await screen.findByRole('heading', { name: 'Dashboard' })).toBeInTheDocument()
    expect(tokenStore.get()).toBe('admin-token')
  })
})

describe('dashboard', () => {
  it('shows order counts, recent orders and stock alerts', async () => {
    mount('/')
    expect(await screen.findByText('Recent orders')).toBeInTheDocument()
    expect(screen.getByText('Total orders').nextSibling).toHaveTextContent('3')
    // product 2 has only 4 units, product 3 has no stock row but is inactive; product 1 is fine
    expect(await screen.findByText('4 left')).toBeInTheDocument()
  })

  it('still renders when the inventory service is down', async () => {
    mount('/', { springDown: true })
    expect(await screen.findByText(/Inventory service unreachable/)).toBeInTheDocument()
    expect(screen.getByText('Recent orders')).toBeInTheDocument()
  })
})

describe('products', () => {
  it('lists active AND inactive products with their Spring stock', async () => {
    mount('/products')
    expect(await screen.findByText('Alpha Laptop')).toBeInTheDocument()
    expect(screen.getByText('Gamma Retired')).toBeInTheDocument()
    expect(await screen.findByText('25 · In stock')).toBeInTheDocument()
    expect(screen.getByText('4 · Low')).toBeInTheDocument()
  })

  it('creates a product and sets its initial stock in the inventory service', async () => {
    const user = mount('/products')
    await screen.findByText('Alpha Laptop')
    await user.click(screen.getByRole('button', { name: '+ New product' }))

    const dialog = await screen.findByRole('dialog', { name: 'New product' })
    await user.type(within(dialog).getByLabelText('SKU'), 'NEW-100')
    await user.type(within(dialog).getByLabelText('Name'), 'New Gadget')
    await user.type(within(dialog).getByLabelText('Price'), '19.9')
    await user.type(within(dialog).getByLabelText(/Initial stock/), '12')
    await user.click(within(dialog).getByRole('button', { name: 'Create product' }))

    expect(await screen.findByText('New Gadget')).toBeInTheDocument()
    expect(backend.state.stock.get(10)).toBe(12)
    expect(backend.state.products.find((p) => p.id === 10).price).toBe('19.90')
  })

  it('shows server-side field errors inside the form', async () => {
    const user = mount('/products')
    await screen.findByText('Alpha Laptop')
    await user.click(screen.getByRole('button', { name: '+ New product' }))

    const dialog = await screen.findByRole('dialog', { name: 'New product' })
    await user.type(within(dialog).getByLabelText('SKU'), 'LAP-001')
    await user.type(within(dialog).getByLabelText('Name'), 'Duplicate')
    await user.type(within(dialog).getByLabelText('Price'), '5')
    await user.click(within(dialog).getByRole('button', { name: 'Create product' }))

    expect(await within(dialog).findByText('The sku has already been taken.')).toBeInTheDocument()
  })

  it('deactivates a product with the switch', async () => {
    const user = mount('/products')
    const row = (await screen.findByText('Beta Phone')).closest('tr')
    await user.click(within(row).getByRole('checkbox'))
    await waitFor(() => expect(backend.state.products.find((p) => p.id === 2).is_active).toBe(false))
  })

  it('deletes a product after confirmation', async () => {
    const user = mount('/products')
    const row = (await screen.findByText('Gamma Retired')).closest('tr')
    await user.click(within(row).getByRole('button', { name: 'Delete' }))
    const dialog = await screen.findByRole('dialog', { name: 'Delete product' })
    await user.click(within(dialog).getByRole('button', { name: 'Delete' }))
    await waitFor(() => expect(backend.state.products.some((p) => p.id === 3)).toBe(false))
  })

  it('sets stock from the product row', async () => {
    const user = mount('/products')
    const row = (await screen.findByText('Beta Phone')).closest('tr')
    await user.click(within(row).getByRole('button', { name: 'Stock' }))
    const dialog = await screen.findByRole('dialog', { name: /Set stock/ })
    const input = within(dialog).getByLabelText('Available quantity')
    await user.clear(input)
    await user.type(input, '40')
    await user.click(within(dialog).getByRole('button', { name: 'Save stock' }))
    await waitFor(() => expect(backend.state.stock.get(2)).toBe(40))
  })
})

describe('orders', () => {
  it('lists orders with customer details and filters by status', async () => {
    const user = mount('/orders')
    expect(await screen.findByText('#1')).toBeInTheDocument()
    expect(screen.getAllByText('Demo Customer').length).toBe(3)

    await user.click(screen.getByRole('button', { name: 'pending' }))
    await waitFor(() => expect(screen.queryByText('#2')).not.toBeInTheDocument())
    expect(screen.getByText('#1')).toBeInTheDocument()
  })

  it('cancels an order and the stock goes back to the inventory service', async () => {
    const user = mount('/orders/1')
    expect(await screen.findByRole('heading', { name: /Order #1/ })).toBeInTheDocument()
    expect(backend.state.stock.get(1)).toBe(25)

    await user.click(screen.getByRole('button', { name: 'Cancel order' }))
    const dialog = await screen.findByRole('dialog', { name: 'Cancel order' })
    expect(within(dialog).getByText(/ReleaseQuantity/)).toBeInTheDocument()
    await user.click(within(dialog).getByRole('button', { name: 'Cancel order' }))

    await waitFor(() => expect(backend.state.orders[0].status).toBe('cancelled'))
    expect(backend.state.stock.get(1)).toBe(27)
    expect(await screen.findByText(/no further changes are possible/)).toBeInTheDocument()
  })

  it('only offers the transitions the backend allows', async () => {
    mount('/orders/2')
    expect(await screen.findByText(/no further changes are possible/)).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Cancel order' })).not.toBeInTheDocument()
  })

  it('advances an order through the state machine', async () => {
    const user = mount('/orders/1')
    await user.click(await screen.findByRole('button', { name: 'Confirm order' }))
    const dialog = await screen.findByRole('dialog', { name: 'Confirm order' })
    await user.click(within(dialog).getByRole('button', { name: 'Confirm order' }))
    await waitFor(() => expect(backend.state.orders[0].status).toBe('confirmed'))
    expect(await screen.findByRole('button', { name: 'Start processing' })).toBeInTheDocument()
  })
})

describe('inventory', () => {
  it('shows products without a stock row and sets their stock', async () => {
    const user = mount('/inventory')
    const row = (await screen.findByText('Gamma Retired')).closest('tr')
    expect(within(row).getByText('Not stocked')).toBeInTheDocument()

    await user.type(within(row).getByRole('spinbutton'), '77')
    await user.click(within(row).getByRole('button', { name: 'Save' }))
    await waitFor(() => expect(backend.state.stock.get(3)).toBe(77))
  })

  it('explains clearly when Spring is down', async () => {
    mount('/inventory', { springDown: true })
    expect(await screen.findByText(/Inventory service unreachable/)).toBeInTheDocument()
  })
})

describe('diagnostics', () => {
  it('passes every connectivity check against healthy backends', async () => {
    const user = mount('/diagnostics')
    await user.click(await screen.findByRole('button', { name: 'Run checks' }))
    expect(await screen.findByText('All connectivity checks passed.')).toBeInTheDocument()
  })

  it('reports the failing step when Spring is down', async () => {
    const user = mount('/diagnostics', { springDown: true })
    await user.click(await screen.findByRole('button', { name: 'Run checks' }))
    expect(await screen.findByText(/check\(s\) failed/)).toBeInTheDocument()
    expect(screen.getByText(/No answer from Spring/)).toBeInTheDocument()
  })

  it('runs the full Laravel ⇄ Spring integration lab and leaves stock unchanged', async () => {
    const user = mount('/diagnostics')
    await user.click(await screen.findByRole('button', { name: 'Run integration test' }))
    expect(await screen.findByText(/Laravel and Spring are talking/)).toBeInTheDocument()
    expect(backend.state.stock.get(1)).toBe(25)
    expect(backend.state.orders.at(-1).status).toBe('cancelled')
    expect(screen.getByText(/Spring reported 25 remaining/)).toBeInTheDocument()
  })
})
