/**
 * معرّف جهاز ثابت لهذا المتصفح. الباك يشترط حقل fcm_token عند الدخول.
 * نحفظه في localStorage حتى يبقى نفسه بين الجلسات.
 * ملاحظة: هذا معرّف تطويري للويب؛ إشعارات Firebase الحقيقية تُضاف لاحقاً.
 */
const KEY = 'web_device_token'

export function deviceToken() {
  let token = localStorage.getItem(KEY)
  if (!token) {
    token = crypto.randomUUID ? crypto.randomUUID() : `web-${Date.now()}-${Math.random().toString(36).slice(2)}`
    localStorage.setItem(KEY, token)
  }
  return token
}
