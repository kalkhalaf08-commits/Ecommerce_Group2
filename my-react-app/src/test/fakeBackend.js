// An in-memory stand-in for BOTH backends, mirroring the response shapes of the real code:
//   Laravel (/laravel/*): success envelope {status,message,data,meta} and RFC 9457 problem documents
//   Spring  (/spring/*) : plain JSON
// It replaces global fetch so the whole React app can run inside jsdom.
const TRANSITIONS = {
  pending: ['confirmed', 'cancelled'],
  confirmed: ['processing', 'cancelled'],
  processing: ['shipped', 'cancelled'],
  shipped: ['delivered'],
  delivered: [],
  cancelled: [],
}

const initialUsers = () => ({
  'admin@shop.test': { id: 1, name: 'Shop Admin', email: 'admin@shop.test', password: 'Admin@12345', role: 'admin', token: 'admin-token' },
  'customer@shop.test': { id: 2, name: 'Demo Customer', email: 'customer@shop.test', password: 'Customer@12345', role: 'customer', token: 'customer-token' },
  'other@shop.test': { id: 3, name: 'Other Customer', email: 'other@shop.test', password: 'Other@12345', role: 'customer', token: 'other-token' },
})

export function createFakeBackend(options = {}) {
  const state = {
    users: initialUsers(),
    nextUserId: 10,
    springDown: Boolean(options.springDown),
    products: [
      { id: 1, sku: 'LAP-001', name: 'Alpha Laptop', description: '14 inch', price: '1299.00', is_active: true },
      { id: 2, sku: 'PHN-002', name: 'Beta Phone', description: null, price: '799.99', is_active: true },
      { id: 3, sku: 'OLD-003', name: 'Gamma Retired', description: null, price: '10.00', is_active: false },
    ],
    stock: new Map([
      [1, 25],
      [2, 4],
    ]),
    orders: [
      { id: 1, user: 2, status: 'pending', total: '2598.00', reservation: 'r1', items: [{ product_id: 1, sku: 'LAP-001', product_name: 'Alpha Laptop', unit_price: '1299.00', quantity: 2, line_total: '2598.00' }] },
      { id: 2, user: 2, status: 'delivered', total: '799.99', reservation: 'r2', items: [{ product_id: 2, sku: 'PHN-002', product_name: 'Beta Phone', unit_price: '799.99', quantity: 1, line_total: '799.99' }] },
      { id: 3, user: 2, status: 'cancelled', total: '10.00', reservation: 'r3', items: [{ product_id: 3, sku: 'OLD-003', product_name: 'Gamma Retired', unit_price: '10.00', quantity: 1, line_total: '10.00' }] },
    ],
    nextProductId: 10,
    nextOrderId: 10,
    calls: [],
  }

  const reply = (status, body, headers = {}) =>
    new Response(body === null ? '' : JSON.stringify(body), {
      status,
      headers: { 'Content-Type': 'application/json', ...headers },
    })
  const ok = (data, status = 200, extra = {}) => reply(status, { status: 'success', message: 'OK', data, ...extra })
  const problem = (status, title, extra = {}) =>
    reply(status, { type: `http://x/problems/${title}`, title, status, detail: extra.detail ?? title, ...extra }, { 'Content-Type': 'application/problem+json' })

  const userFor = (request) => {
    const token = (request.headers.Authorization ?? '').replace('Bearer ', '')
    return Object.values(state.users).find((user) => user.token === token) ?? null
  }

  const publicUser = (user) => ({ id: user.id, name: user.name, email: user.email, role: user.role })
  const productJson = (p) => ({ ...p })
  const customerOf = (id) => {
    const u = Object.values(state.users).find((x) => x.id === id)
    return { id: u.id, name: u.name, email: u.email }
  }
  const orderJson = (o, withCustomer) => ({
    id: o.id,
    status: o.status,
    total_amount: o.total,
    items: o.items,
    ...(withCustomer ? { customer: customerOf(o.user) } : {}),
    created_at: '2026-10-30T10:00:00+00:00',
    updated_at: '2026-10-30T10:05:00+00:00',
  })

  function paginate(list, query) {
    const perPage = Number(query.get('per_page') || 15)
    const page = Number(query.get('page') || 1)
    const lastPage = Math.max(1, Math.ceil(list.length / perPage))
    return {
      slice: list.slice((page - 1) * perPage, page * perPage),
      meta: { current_page: page, per_page: perPage, total: list.length, last_page: lastPage },
    }
  }

  function laravel(request, path, query) {
    const m = request.method
    const user = userFor(request)
    let match

    if (path === '/up') return new Response('ok', { status: 200 })

    if (path === '/api/v1/auth/login' && m === 'POST') {
      const body = JSON.parse(request.body)
      const found = state.users[body.email]
      if (!found || found.password !== body.password) return problem(401, 'Unauthorized', { detail: 'Invalid email or password.' })
      return ok({ user: publicUser(found), token: { access_token: found.token, token_type: 'Bearer', expires_in: 3600 } })
    }
    if (path === '/api/v1/auth/register' && m === 'POST') {
      const body = JSON.parse(request.body)
      const errors = {}
      if (!body.name) errors.name = ['The name field is required.']
      if (!body.email) errors.email = ['The email field is required.']
      else if (state.users[body.email]) errors.email = ['The email has already been taken.']
      if (!body.password || body.password.length < 8) errors.password = ['The password field must be at least 8 characters.']
      if (Object.keys(errors).length) return problem(422, 'Validation Failed', { detail: 'One or more fields are invalid.', errors })
      const id = state.nextUserId++
      const created = { id, name: body.name, email: body.email, password: body.password, role: 'customer', token: `registered-token-${id}` }
      state.users[body.email] = created
      return ok({ user: publicUser(created), token: { access_token: created.token, token_type: 'Bearer', expires_in: 3600 } }, 201, { message: 'Registration successful.' })
    }
    if (path === '/api/v1/products' && m === 'GET') {
      const search = (query.get('search') || '').toLowerCase()
      const active = state.products.filter((p) => p.is_active && (!search || `${p.name} ${p.sku}`.toLowerCase().includes(search)))
      const { slice, meta } = paginate(active, query)
      return ok(slice.map(productJson), 200, { meta })
    }

    if ((match = path.match(/^\/api\/v1\/products\/(\d+)\/availability$/))) {
      const id = Number(match[1])
      const available = state.stock.get(id) ?? 0
      const requested = Number(query.get('quantity') || 1)
      if (requested > 10000) return problem(422, 'Validation Failed', { detail: 'One or more fields are invalid.', errors: { quantity: ['The quantity field must not be greater than 10000.'] } })
      return ok({ product_id: id, requested_quantity: requested, available_quantity: available, sufficient: available >= requested })
    }

    if ((match = path.match(/^\/api\/v1\/products\/(\d+)$/)) && m === 'GET' && !path.includes('admin')) {
      const product = state.products.find((p) => p.id === Number(match[1]) && p.is_active)
      return product ? ok(productJson(product)) : problem(404, 'Resource Not Found', { detail: `Product with id "${match[1]}" was not found.` })
    }

    if (!user) return problem(401, 'Unauthorized', { detail: 'A bearer access token is required.' })

    if (path === '/api/v1/auth/me') return ok(publicUser(user))
    if (path === '/api/v1/auth/logout') return ok(null)

    if (path === '/api/v1/orders' && m === 'POST') {
      if (user.role !== 'customer') return problem(403, 'Forbidden')
      const body = JSON.parse(request.body)
      const items = Array.isArray(body.items) ? body.items : []
      if (items.length === 0) return problem(422, 'Validation Failed', { detail: 'One or more fields are invalid.', errors: { items: ['The items field is required.'] } })
      if (items.some((i) => !(i.quantity >= 1) || i.quantity > 1000)) {
        return problem(422, 'Validation Failed', { detail: 'One or more fields are invalid.', errors: { 'items.0.quantity': ['The quantity must be between 1 and 1000.'] } })
      }
      const lines = new Map()
      for (const i of items) lines.set(Number(i.product_id), (lines.get(Number(i.product_id)) ?? 0) + Number(i.quantity))
      const missing = [...lines.keys()].filter((id) => !state.products.some((p) => p.id === id && p.is_active))
      if (missing.length) return problem(422, 'Product Not Available', { detail: `These products do not exist or are no longer sold: ${missing.join(', ')}.`, product_ids: missing })
      for (const [id, qty] of [...lines.entries()].sort((a, b) => a[0] - b[0])) {
        const available = state.stock.get(id)
        if (available === undefined) return problem(422, 'Product Not Stocked')
        if (available < qty) {
          return problem(409, 'Insufficient Stock', { detail: `Sorry, only ${available} unit(s) of product #${id} remain in stock.`, product_id: id, remaining_quantity: available })
        }
      }
      const rows = []
      for (const [id, qty] of lines) {
        state.stock.set(id, state.stock.get(id) - qty)
        const product = state.products.find((p) => p.id === id)
        rows.push({ product_id: id, sku: product.sku, product_name: product.name, unit_price: product.price, quantity: qty, line_total: (Number(product.price) * qty).toFixed(2) })
      }
      const order = {
        id: state.nextOrderId++, user: user.id, status: 'pending', reservation: `r${state.nextOrderId}`,
        total: rows.reduce((sum, r) => sum + Number(r.line_total), 0).toFixed(2), items: rows,
      }
      state.orders.push(order)
      return ok(orderJson(order, false), 202, { message: 'Your order was received. A confirmation will be sent shortly.' })
    }

    if (path === '/api/v1/orders' && m === 'GET') {
      let list = state.orders.filter((o) => user.role === 'admin' || o.user === user.id).sort((a, b) => b.id - a.id)
      const status = query.get('status')
      if (status) list = list.filter((o) => o.status === status)
      const { slice, meta } = paginate(list, query)
      return ok(slice.map((o) => orderJson(o, user.role === 'admin')), 200, { meta })
    }

    if ((match = path.match(/^\/api\/v1\/orders\/(\d+)$/)) && m === 'GET') {
      const order = state.orders.find((o) => o.id === Number(match[1]))
      if (!order) return problem(404, 'Resource Not Found')
      if (user.role !== 'admin' && order.user !== user.id) return problem(403, 'Forbidden', { detail: 'You can only view your own orders.' })
      return ok(orderJson(order, user.role === 'admin'))
    }

    if (path === '/api/v1/notifications' && m === 'GET') {
      const rows = [
        { id: 2, type: 'order_placed', channel: 'mail', status: 'sent', sent_at: '2026-10-30T10:06:00+00:00', created_at: '2026-10-30T10:05:30+00:00' },
        { id: 1, type: 'order_placed', channel: 'mail', status: 'failed', sent_at: null, created_at: '2026-10-29T09:00:00+00:00' },
      ]
      return ok(rows, 200, { meta: { current_page: 1, per_page: 15, total: rows.length, last_page: 1 } })
    }

    // everything below is admin-only
    if (user.role !== 'admin') return problem(403, 'Forbidden', { detail: 'This action requires one of the following roles: admin.' })

    if (path === '/api/v1/admin/products' && m === 'GET') {
      let list = [...state.products]
      const status = query.get('status')
      if (status === 'active') list = list.filter((p) => p.is_active)
      if (status === 'inactive') list = list.filter((p) => !p.is_active)
      const search = (query.get('search') || '').toLowerCase()
      if (search) list = list.filter((p) => `${p.name} ${p.sku}`.toLowerCase().includes(search))
      const { slice, meta } = paginate(list, query)
      return ok(slice.map(productJson), 200, { meta })
    }

    if (path === '/api/v1/products' && m === 'POST') {
      const body = JSON.parse(request.body)
      if (state.products.some((p) => p.sku === body.sku)) {
        return problem(422, 'Validation Failed', { detail: 'One or more fields are invalid.', errors: { sku: ['The sku has already been taken.'] } })
      }
      const product = { id: state.nextProductId++, sku: body.sku, name: body.name, description: body.description, price: body.price, is_active: body.is_active }
      state.products.push(product)
      return ok(productJson(product), 201)
    }

    if ((match = path.match(/^\/api\/v1\/products\/(\d+)$/))) {
      const product = state.products.find((p) => p.id === Number(match[1]))
      if (!product) return problem(404, 'Resource Not Found')
      if (m === 'PATCH') {
        Object.assign(product, JSON.parse(request.body))
        return ok(productJson(product))
      }
      if (m === 'DELETE') {
        state.products = state.products.filter((p) => p.id !== product.id)
        return ok(null)
      }
    }

    if ((match = path.match(/^\/api\/v1\/orders\/(\d+)(\/status)?$/))) {
      const order = state.orders.find((o) => o.id === Number(match[1]))
      if (!order) return problem(404, 'Resource Not Found')
      if (!match[2]) return ok(orderJson(order, true))
      const target = JSON.parse(request.body).status
      if (!TRANSITIONS[order.status].includes(target)) {
        return problem(409, 'Invalid Status Transition', { detail: `An order that is "${order.status}" cannot become "${target}".`, allowed_statuses: TRANSITIONS[order.status] })
      }
      if (target === 'cancelled') {
        for (const item of order.items) state.stock.set(item.product_id, (state.stock.get(item.product_id) ?? 0) + item.quantity)
      }
      order.status = target
      return ok(orderJson(order, true))
    }

    return problem(404, 'Resource Not Found')
  }

  function spring(request, path) {
    if (state.springDown) return new Response('', { status: 502 })
    if (path === '/health') return reply(200, { status: 'UP', service: 'inventory-service' })
    if (path === '/api/stock' && request.method === 'GET') {
      return reply(200, [...state.stock.entries()].sort((a, b) => a[0] - b[0]).map(([productId, quantity]) => ({ productId, quantity })))
    }
    const match = path.match(/^\/api\/stock\/(\d+)$/)
    if (match && request.method === 'PUT') {
      const { quantity } = JSON.parse(request.body)
      if (quantity === undefined || quantity < 0) return reply(400, { status: 400, error: 'Bad Request', message: 'quantity must be zero or positive' })
      state.stock.set(Number(match[1]), quantity)
      return reply(200, { productId: Number(match[1]), quantity })
    }
    return reply(404, {})
  }

  async function fakeFetch(input, init = {}) {
    const url = new URL(String(input), 'http://localhost')
    const request = { method: init.method ?? 'GET', headers: init.headers ?? {}, body: init.body }
    state.calls.push(`${request.method} ${url.pathname}${url.search}`)

    if (url.pathname.startsWith('/laravel')) return laravel(request, url.pathname.replace('/laravel', ''), url.searchParams)
    if (url.pathname.startsWith('/spring')) return spring(request, url.pathname.replace('/spring', ''))
    throw new TypeError(`Unexpected URL ${url}`)
  }

  return { state, fetch: fakeFetch }
}
