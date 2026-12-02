import { useCallback, useEffect, useMemo, useState } from 'react'
import { CartContext } from './cart-context.js'

const KEY = 'shop_cart'
// [إصلاح] كان 1000 (قيمة قديمة) بينما يرفض الـ API أكثر من 10 للسطر الواحد. يجب أن يطابق ORDER_MAX_QUANTITY_PER_LINE في Laravel (config/shop.php).
export const MAX_LINE_QUANTITY = 10

const clamp = (quantity) => Math.max(1, Math.min(MAX_LINE_QUANTITY, Math.floor(Number(quantity) || 1)))
const cents = (price) => Math.round(parseFloat(price) * 100) || 0

function load() {
  try {
    const parsed = JSON.parse(localStorage.getItem(KEY) ?? '[]')
    // [إصلاح] السلة المحفوظة في localStorage قد تحتوي كميات قديمة (مثل 50): نقصّها إلى الحد الجديد عند التحميل
    return Array.isArray(parsed) ? parsed.map((line) => ({ ...line, quantity: clamp(line.quantity) })) : []
  } catch {
    return []
  }
}

/** Client-side cart: lines = [{ id, name, sku, price, quantity }] (price stays the API's string). */
export function CartProvider({ children }) {
  const [lines, setLines] = useState(load)

  useEffect(() => {
    localStorage.setItem(KEY, JSON.stringify(lines))
  }, [lines])

  const add = useCallback((product, quantity = 1) => {
    setLines((current) => {
      const existing = current.find((line) => line.id === product.id)
      if (existing) {
        return current.map((line) =>
          line.id === product.id ? { ...line, quantity: clamp(line.quantity + quantity) } : line,
        )
      }
      return [
        ...current,
        { id: product.id, name: product.name, sku: product.sku, price: product.price, quantity: clamp(quantity) },
      ]
    })
  }, [])

  const setQuantity = useCallback((id, quantity) => {
    setLines((current) => current.map((line) => (line.id === id ? { ...line, quantity: clamp(quantity) } : line)))
  }, [])

  const remove = useCallback((id) => setLines((current) => current.filter((line) => line.id !== id)), [])
  const clear = useCallback(() => setLines([]), [])

  const value = useMemo(() => {
    const totalCents = lines.reduce((sum, line) => sum + cents(line.price) * line.quantity, 0)
    return {
      lines,
      count: lines.reduce((sum, line) => sum + line.quantity, 0),
      totalCents,
      add,
      setQuantity,
      remove,
      clear,
    }
  }, [lines, add, setQuantity, remove, clear])

  return <CartContext.Provider value={value}>{children}</CartContext.Provider>
}
