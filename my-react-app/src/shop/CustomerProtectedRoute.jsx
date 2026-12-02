import { Navigate, Outlet, useLocation } from 'react-router-dom'
import Spinner from '../components/Spinner.jsx'
import { useCustomerAuth } from '../hooks/useCustomerAuth.js'

export default function CustomerProtectedRoute() {
  const { user, loading } = useCustomerAuth()
  const location = useLocation()

  if (loading) return <Spinner label="Restoring session…" />
  if (!user) return <Navigate to="/shop/login" replace state={{ from: location.pathname }} />

  return <Outlet />
}
