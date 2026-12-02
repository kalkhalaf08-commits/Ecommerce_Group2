import { useState } from 'react'
import { login, me } from '../api/auth.js'
import { ApiError, laravel, ping } from '../api/http.js'
import { getStock } from '../api/inventory.js'
import { updateOrderStatus } from '../api/orders.js'
import { availability, listPublicProducts } from '../api/products.js'
import { useAsync } from '../hooks/useAsync.js'

// PlaceOrderRequest validation: items.*.quantity max 1000
const MAX_ORDER_LINE = 1000

const ICON = { idle: '○', running: '◔', pass: '✔', fail: '✖', skipped: '–' }

function describeError(error) {
  if (error instanceof ApiError) {
    const title = error.problem?.title ? `${error.problem.title} ` : ''
    return `${title}(${error.network ? 'no connection' : `HTTP ${error.status}`}): ${error.message}`
  }
  return error.message
}

function defaultHint(error) {
  if (!(error instanceof ApiError)) return null
  if (error.network) return 'The service is not running or not reachable from this machine.'
  if (error.status === 503)
    return 'Laravel cannot reach Spring over gRPC: is Spring running (port 9090)? Is the PHP grpc extension installed?'
  if (error.status === 504) return 'The inventory service timed out.'
  if (error.status === 500) return 'Check storage/logs/laravel.log or the Spring console.'
  return null
}

/** Runs the steps in order, reporting progress through update(id, patch). Returns the number of failed steps. */
async function runSteps(steps, ctx, update) {
  let failed = 0

  for (let index = 0; index < steps.length; index += 1) {
    const step = steps[index]
    const skipReason = step.skipIf?.(ctx)
    if (skipReason) {
      update(step.id, { status: 'skipped', detail: skipReason })
      continue
    }

    update(step.id, { status: 'running' })
    const started = performance.now()
    try {
      const detail = await step.run(ctx)
      update(step.id, { status: 'pass', detail, ms: Math.round(performance.now() - started) })
    } catch (error) {
      failed += 1
      update(step.id, {
        status: 'fail',
        detail: describeError(error),
        hint: step.hint?.(error) ?? defaultHint(error),
        ms: Math.round(performance.now() - started),
      })
      if (step.fatal) {
        for (const rest of steps.slice(index + 1)) {
          update(rest.id, { status: 'skipped', detail: 'Blocked by an earlier failure.' })
        }
        break
      }
    }
  }
  return failed
}

function StepList({ steps, results }) {
  return (
    <ul className="steps">
      {steps.map((step) => {
        const result = results[step.id] ?? { status: 'idle' }
        return (
          <li key={step.id} className={`step step-${result.status}`}>
            <span className="step-icon">{ICON[result.status]}</span>
            <div className="step-body">
              <strong>{step.title}</strong>
              {result.detail && (
                <div className={result.status === 'fail' ? 'step-detail error' : 'step-detail muted'}>{result.detail}</div>
              )}
              {result.hint && <div className="muted small">{result.hint}</div>}
            </div>
            {result.ms != null && <span className="muted small">{result.ms} ms</span>}
          </li>
        )
      })}
    </ul>
  )
}

// ---------------------------------------------------------------- connectivity checks
const CONNECTIVITY = [
  {
    id: 'laravel',
    title: 'Laravel is up',
    run: async () => {
      const result = await ping('laravel', '/up')
      if (!result.ok) throw new Error(`No answer from Laravel (HTTP ${result.status || 'none'}). Run: php artisan serve`)
      return `HTTP ${result.status} · ${result.ms} ms`
    },
  },
  {
    id: 'spring',
    title: 'Spring Boot is up (HTTP :8080)',
    run: async () => {
      const result = await ping('spring', '/health')
      if (!result.ok) throw new Error(`No answer from Spring (HTTP ${result.status || 'none'}). Run: mvnw.cmd spring-boot:run`)
      return `HTTP ${result.status} · ${result.ms} ms`
    },
  },
  {
    id: 'api',
    title: 'Laravel API and database (public catalogue)',
    run: async (ctx) => {
      const { data, meta } = await listPublicProducts({ perPage: 1 })
      if (!data.length) throw new Error('The catalogue is empty. Run: php artisan migrate --seed')
      ctx.productId = data[0].id
      return `${meta.total} active product(s)`
    },
  },
  {
    id: 'token',
    title: 'Admin session (JWT) is valid',
    run: async () => {
      const { data } = await me()
      return `Signed in as ${data.phone ?? data.email} (${data.role})`
    },
  },
  {
    id: 'grpc',
    title: 'Laravel → Spring over gRPC (CheckQuantity)',
    skipIf: (ctx) => (ctx.productId ? null : 'No product available to check.'),
    run: async (ctx) => {
      const { data } = await availability(ctx.productId, 1)
      return `Product #${data.product_id}: ${data.available_quantity} available (answered by the inventory service)`
    },
  },
]

// ---------------------------------------------------------------- integration lab
function labSteps({ phone, password, productId, quantity }) {
  const stockOf = async () => {
    const row = (await getStock()).find((item) => item.productId === Number(productId))
    if (!row) throw new Error(`Product #${productId} has no stock row in Spring. Set its stock on the Inventory page first.`)
    return row.quantity
  }

  return [
    {
      id: 'before',
      title: '1 · Spring: read stock BEFORE',
      fatal: true,
      run: async (ctx) => {
        ctx.before = await stockOf()
        if (ctx.before < quantity) throw new Error(`Only ${ctx.before} in stock; lower the quantity or add stock.`)
        return `Available: ${ctx.before}`
      },
    },
    {
      id: 'login',
      title: '2 · Laravel: customer login',
      fatal: true,
      run: async (ctx) => {
        const { data } = await login(phone, password)
        if (data.user.role !== 'customer') throw new Error('This account is not a customer.')
        ctx.customerToken = data.token.access_token
        return `Signed in as ${data.user.phone}`
      },
    },
    {
      id: 'order',
      title: '3 · Laravel → Spring: place order (ReserveQuantity + ConfirmQuantity)',
      run: async (ctx) => {
        const response = await laravel('/api/v1/orders', {
          method: 'POST',
          token: ctx.customerToken,
          body: { items: [{ product_id: Number(productId), quantity }] },
        })
        if (response.status !== 202) throw new Error(`Expected 202 Accepted, got ${response.status}.`)
        ctx.orderId = response.data.order_number
        return `Order #${ctx.orderId} accepted (${response.data.status})`
      },
    },
    {
      id: 'after',
      title: '4 · Spring: stock AFTER the order decreased by the quantity',
      skipIf: (ctx) => (ctx.orderId ? null : 'No order was created.'),
      run: async (ctx) => {
        const after = await stockOf()
        if (after !== ctx.before - quantity) {
          throw new Error(
            `Expected ${ctx.before - quantity} but Spring has ${after}. If it is unchanged, Laravel is probably still on INVENTORY_DRIVER=fake.`,
          )
        }
        return `${ctx.before} → ${after}`
      },
    },
    {
      id: 'cancel',
      title: '5 · Laravel → Spring: admin cancels the order (ReleaseQuantity)',
      skipIf: (ctx) => (ctx.orderId ? null : 'No order was created.'),
      run: async (ctx) => {
        await updateOrderStatus(ctx.orderId, 'cancelled')
        ctx.cancelled = true
        return `Order #${ctx.orderId} cancelled`
      },
      hint: (error) =>
        error instanceof ApiError ? 'The test order is still open: cancel it from the Orders page.' : null,
    },
    {
      id: 'restored',
      title: '6 · Spring: stock RESTORED',
      skipIf: (ctx) => (ctx.cancelled ? null : 'The order was not cancelled.'),
      run: async (ctx) => {
        const restored = await stockOf()
        if (restored !== ctx.before) throw new Error(`Expected ${ctx.before} but Spring has ${restored}.`)
        return `Back to ${restored}`
      },
    },
    {
      id: 'oos',
      title: '7 · Out of stock: 409 with the remaining quantity coming from Spring metadata',
      skipIf: (ctx) => {
        if (!ctx.customerToken) return 'Customer login failed.'
        // Laravel rejects order lines above 1000 units (validation), so "stock + 1" must stay within that cap.
        if (ctx.before >= MAX_ORDER_LINE) {
          return `Stock is ${ctx.before}; the API caps an order line at ${MAX_ORDER_LINE}, so the out-of-stock path cannot be triggered.`
        }
        return null
      },
      run: async (ctx) => {
        const tooMany = ctx.before + 1 // one more than Spring has available
        try {
          await laravel('/api/v1/orders', {
            method: 'POST',
            token: ctx.customerToken,
            body: { items: [{ product_id: Number(productId), quantity: tooMany }] },
          })
        } catch (error) {
          if (error instanceof ApiError && error.status === 409) {
            const remaining = error.problem?.remaining_quantity
            if (typeof remaining !== 'number') throw new Error('409 received, but remaining_quantity is missing.')
            if (remaining !== ctx.before) {
              throw new Error(`Spring reported ${remaining} remaining but its stock is ${ctx.before}.`)
            }
            return `Asked for ${tooMany} → 409 Insufficient Stock · Spring reported ${remaining} remaining · “${error.message}”`
          }
          throw error
        }
        throw new Error(`The order for ${tooMany} units (more than the stock) was accepted: stock checks are not working.`)
      },
    },
  ]
}

export default function DiagnosticsPage() {
  const [checkResults, setCheckResults] = useState({})
  const [checking, setChecking] = useState(false)
  const [checkSummary, setCheckSummary] = useState(null)

  const [labResults, setLabResults] = useState({})
  const [labRunning, setLabRunning] = useState(false)
  const [labSummary, setLabSummary] = useState(null)
  const [form, setForm] = useState({
    phone: '0985804221',
    password: 'Customer@12345',
    productId: '',
    quantity: 1,
  })

  const catalogue = useAsync(() => listPublicProducts({ perPage: 100 }).then((r) => r.data).catch(() => []), [])
  const products = catalogue.data ?? []
  const productId = form.productId || (products[0] ? String(products[0].id) : '')

  const updater = (setter) => (id, patch) =>
    setter((current) => ({ ...current, [id]: { ...(current[id] ?? {}), ...patch } }))

  async function runChecks() {
    setChecking(true)
    setCheckResults({})
    setCheckSummary(null)
    const failed = await runSteps(CONNECTIVITY, {}, updater(setCheckResults))
    setCheckSummary(failed === 0 ? { ok: true, text: 'All connectivity checks passed.' } : { ok: false, text: `${failed} check(s) failed.` })
    setChecking(false)
  }

  async function runLab() {
    setLabRunning(true)
    setLabResults({})
    setLabSummary(null)
    const steps = labSteps({ ...form, productId, quantity: Number(form.quantity) })
    const failed = await runSteps(steps, {}, updater(setLabResults))
    setLabSummary(
      failed === 0
        ? { ok: true, text: 'Laravel and Spring are talking: reserve, confirm, release and the stock error path all work.' }
        : { ok: false, text: `${failed} step(s) failed. See the details above.` },
    )
    setLabRunning(false)
  }

  return (
    <>
      <div className="page-head">
        <h1>Diagnostics</h1>
      </div>

      <section className="card">
        <div className="row between">
          <div>
            <h2>Connectivity</h2>
            <p className="muted">Are both backends up, and can Laravel reach Spring over gRPC?</p>
          </div>
          <button className="btn btn-primary" onClick={runChecks} disabled={checking}>
            {checking ? 'Checking…' : 'Run checks'}
          </button>
        </div>
        <StepList steps={CONNECTIVITY} results={checkResults} />
        {checkSummary && <div className={`alert ${checkSummary.ok ? 'alert-ok' : 'alert-error'}`}>{checkSummary.text}</div>}
      </section>

      <section className="card">
        <div className="row between">
          <div>
            <h2>Integration lab</h2>
            <p className="muted">
              Places a real test order as a customer, verifies in Spring that the stock moved, cancels it as admin and
              verifies the stock came back. Leaves the stock unchanged when everything works.
            </p>
          </div>
          <button className="btn btn-primary" onClick={runLab} disabled={labRunning || !productId}>
            {labRunning ? 'Running…' : 'Run integration test'}
          </button>
        </div>

        <div className="form-grid lab-form">
          <label className="field">
            <span>Customer phone</span>
            <input value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} />
          </label>
          <label className="field">
            <span>Customer password</span>
            <input type="password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} />
          </label>
          <label className="field">
            <span>Product</span>
            <select value={productId} onChange={(e) => setForm({ ...form, productId: e.target.value })}>
              {products.map((product) => (
                <option key={product.id} value={product.id}>
                  #{product.id} · {product.name}
                </option>
              ))}
            </select>
          </label>
          <label className="field">
            <span>Quantity</span>
            <input
              type="number"
              min="1"
              step="1"
              value={form.quantity}
              onChange={(e) => setForm({ ...form, quantity: e.target.value })}
            />
          </label>
        </div>

        <StepList steps={labSteps({ ...form, productId, quantity: Number(form.quantity) })} results={labResults} />
        {labSummary && <div className={`alert ${labSummary.ok ? 'alert-ok' : 'alert-error'}`}>{labSummary.text}</div>}
      </section>
    </>
  )
}
