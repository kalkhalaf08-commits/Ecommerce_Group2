import Echo from 'laravel-echo'
import Pusher from 'pusher-js'
import { customerTokenStore, tokenStore } from '../api/http.js'
import { LARAVEL_URL } from '../api/config.js'

/*
 * Laravel Echo يحتاج pusher-js كمكتبة عامة، لأن Reverb يتحدث بروتوكول Pusher.
 * هذا السطر يجعلها متاحة لـ Echo.
 */
window.Pusher = Pusher

const scheme = import.meta.env.VITE_REVERB_SCHEME || 'http'
const reverbPort = Number(import.meta.env.VITE_REVERB_PORT || 8081)

/**
 * ينشئ اتصال Echo بخادم Reverb لجلسة معينة (الأدمن أو الزبون).
 *
 * الفكرة المهمة: authorizer يقرأ التوكن "وقت التفويض" وليس وقت الإنشاء،
 * فإذا سجّل المستخدم الدخول من جديد يستخدم التوكن الجديد تلقائياً.
 */
function createEcho(store) {
  return new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST || 'localhost',
    wsPort: reverbPort,
    wssPort: reverbPort,
    forceTLS: scheme === 'https',
    enabledTransports: ['ws', 'wss'],

    // Laravel يسأل: "هل يحق لهذا المستخدم الاشتراك في هذه القناة؟" قبل أن يفتح الاتصال.
    authorizer: (channel) => ({
      authorize: (socketId, callback) => {
        fetch(`${LARAVEL_URL}/api/v1/broadcasting/auth`, {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'Content-Type': 'application/x-www-form-urlencoded',
            Authorization: `Bearer ${store.get()}`,
          },
          body: new URLSearchParams({ socket_id: socketId, channel_name: channel.name }),
        })
          .then((response) => {
            if (!response.ok) throw new Error(`Authorization refused (HTTP ${response.status})`)
            return response.json()
          })
          .then((data) => callback(null, data))
          .catch((error) => callback(error, null))
      },
    }),
  })
}

const instances = new Map()

/** نُنشئ اتصالاً واحداً لكل جلسة، ولا نُنشئه إلا إذا كان هناك توكن. */
function getEcho(store) {
  if (!store.get()) return null
  if (!instances.has(store)) instances.set(store, createEcho(store))
  return instances.get(store)
}

/** اتصال لوحة الأدمن (يستخدم توكن الأدمن) */
export const getAdminEcho = () => getEcho(tokenStore)

/** اتصال الزبون (يستخدم توكن الزبون) */
export const getCustomerEcho = () => getEcho(customerTokenStore)
