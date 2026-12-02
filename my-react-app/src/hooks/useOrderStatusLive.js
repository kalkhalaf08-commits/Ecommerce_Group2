import { useEffect, useRef } from 'react'
import { getCustomerEcho } from '../lib/echo.js'

/**
 * يشترك في قناة الطلب الخاصة "orders.{id}" ويستدعي onChange عند تغيير حالته.
 *
 * الخادم يتحقق أن المستخدم هو صاحب الطلب قبل السماح بالاشتراك (routes/channels.php).
 */
export function useOrderStatusLive(orderId, onChange) {
  const handlerRef = useRef(onChange)

  useEffect(() => {
    handlerRef.current = onChange
  })

  useEffect(() => {
    const echo = getCustomerEcho()
    if (!echo || !orderId) return undefined

    // لا نشترك قبل معرفة معرّف الطلب الحقيقي (UUID)
    if (!orderId) return
    const channel = `orders.${orderId}`
    echo.private(channel).listen('.order.status.changed', (event) => handlerRef.current(event))

    return () => {
      echo.leave(channel)
    }
  }, [orderId])
}
