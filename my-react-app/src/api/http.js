import { LARAVEL_URL, SPRING_URL } from './config.js'

function makeTokenStore(key) {
  return {
    get: () => localStorage.getItem(key),
    set: (token) => localStorage.setItem(key, token),
    clear: () => localStorage.removeItem(key),
  }
}

/** The admin console and the customer shop keep separate sessions. */
export const tokenStore = makeTokenStore('shop_admin_token')
export const customerTokenStore = makeTokenStore('shop_customer_token')

/** Error thrown for every failed request. `problem` holds the RFC 9457 document sent by Laravel. */
export class ApiError extends Error {
  constructor({ status, problem = null, message, network = false }) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.problem = problem
    this.network = network
  }

  /** Laravel validation errors: { field: [messages] } */
  get fieldErrors() {
    return this.problem?.errors ?? {}
  }

  get retryAfter() {
    return this.problem?.retry_after_seconds ?? null
  }
}

function buildUrl(base, path, query) {
  let url = base + path
  if (query) {
    const params = new URLSearchParams()
    for (const [key, value] of Object.entries(query)) {
      if (value !== undefined && value !== null && value !== '') params.append(key, String(value))
    }
    const qs = params.toString()
    if (qs) url += `?${qs}`
  }
  return url
}

async function send(base, path, { method = 'GET', body, query, token } = {}) {
  const headers = { Accept: 'application/json' }
  // FormData (رفع ملفات) يُرسل كما هو، والمتصفح يضبط Content-Type بنفسه مع حدود multipart.
  const isForm = body instanceof FormData
  if (body !== undefined && !isForm) headers['Content-Type'] = 'application/json'
  if (token) headers.Authorization = `Bearer ${token}`

  let response
  try {
    response = await fetch(buildUrl(base, path, query), {
      method,
      headers,
      body: body === undefined ? undefined : isForm ? body : JSON.stringify(body),
    })
  } catch {
    throw new ApiError({ status: 0, network: true, message: 'Cannot reach the server. Is it running?' })
  }

  const text = await response.text()
  let json = null
  if (text) {
    try {
      json = JSON.parse(text)
    } catch {
      json = null
    }
  }

  if (!response.ok) {
    const problem = json && typeof json === 'object' ? json : null
    const fallback =
      response.status >= 500 && !problem
        ? `The server did not answer properly (HTTP ${response.status}). Is the backend running?`
        : `HTTP ${response.status}`
    throw new ApiError({
      status: response.status,
      problem,
      message: problem?.detail || problem?.message || problem?.title || fallback,
    })
  }

  return { json, headers: response.headers, status: response.status }
}

/**
 * Builds a Laravel API client bound to one token store. It unwraps the success envelope
 * { status, message, data, meta } and reports a rejected own token (401) to `onUnauthorized`.
 * `options.token` overrides the stored token (pass null for "no token").
 */
function createLaravelClient(store) {
  let unauthorizedHandler = null

  async function call(path, options = {}) {
    const usesOwnToken = options.token === undefined
    const token = usesOwnToken ? store.get() : options.token

    try {
      const { json, headers, status } = await send(LARAVEL_URL, path, { ...options, token })
      return { data: json?.data ?? null, meta: json?.meta ?? null, message: json?.message ?? null, headers, status }
    } catch (error) {
      if (error instanceof ApiError && error.status === 401 && usesOwnToken && token && unauthorizedHandler) {
        unauthorizedHandler()
      }
      throw error
    }
  }

  return {
    call,
    onUnauthorized: (handler) => {
      unauthorizedHandler = handler
    },
  }
}

const adminClient = createLaravelClient(tokenStore)
const customerClient = createLaravelClient(customerTokenStore)

/** Admin-console calls (default token = the admin's). */
export const laravel = adminClient.call
/** Registers what happens when the admin's own token is rejected (expired / revoked). */
export const onUnauthorized = adminClient.onUnauthorized

/** Customer-shop calls (default token = the customer's). */
export const customerLaravel = customerClient.call
export const onCustomerUnauthorized = customerClient.onUnauthorized

/** Calls the Spring Boot inventory service (plain JSON, no envelope). */
export async function spring(path, options = {}) {
  const { json, status } = await send(SPRING_URL, path, options)
  return { data: json, status }
}

/** Lightweight reachability probe used by the health indicators. Never throws. */
export async function ping(target, path) {
  const base = target === 'spring' ? SPRING_URL : LARAVEL_URL
  const started = performance.now()
  try {
    const response = await fetch(base + path, { headers: { Accept: 'application/json' } })
    return { ok: response.ok, status: response.status, ms: Math.round(performance.now() - started) }
  } catch {
    return { ok: false, status: 0, ms: Math.round(performance.now() - started) }
  }
}
