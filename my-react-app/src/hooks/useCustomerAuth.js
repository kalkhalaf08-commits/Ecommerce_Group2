import { useContext } from 'react'
import { CustomerAuthContext } from '../context/customer-auth-context.js'

export function useCustomerAuth() {
  const context = useContext(CustomerAuthContext)
  if (!context) throw new Error('useCustomerAuth must be used inside <CustomerAuthProvider>')
  return context
}
