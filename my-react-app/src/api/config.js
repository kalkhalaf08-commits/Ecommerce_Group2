// By default the app talks to "/laravel" and "/spring", which the Vite dev server proxies to the real
// backends (see vite.config.js). Override with VITE_API_URL / VITE_SPRING_URL for a deployed build.
const trim = (url) => url.replace(/\/+$/, '')

export const LARAVEL_URL = trim(import.meta.env.VITE_API_URL || '/laravel')
export const SPRING_URL = trim(import.meta.env.VITE_SPRING_URL || '/spring')
