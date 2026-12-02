import { useEffect, useRef } from 'react'
import { getAdminEcho } from '../lib/echo.js'

/**
 * يشترك في قناة الأدمن الخاصة "admin.orders" ويستدعي onNewOrder عند وصول طلب جديد.
 *
 * - الاشتراك يتم مرة واحدة عند فتح الصفحة، ويُلغى عند مغادرتها (cleanup).
 * - نحفظ الدالة في ref حتى لا نعيد الاشتراك في كل تغيير لها.
 */
export function useAdminOrderFeed(onNewOrder) {
  const handlerRef = useRef(onNewOrder)

  useEffect(() => {
    handlerRef.current = onNewOrder
  })

  useEffect(() => {
    const echo = getAdminEcho()
    if (!echo) return undefined

    // '.order.placed' بنقطة في البداية لأن الاسم مخصص (broadcastAs) وليس اسم الكلاس
    echo.private('admin.orders').listen('.order.placed', (event) => handlerRef.current(event))

    return () => {
      echo.leave('admin.orders')
    }
  }, [])
}
