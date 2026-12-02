import { Navigate, Route, Routes } from 'react-router-dom'
import Layout from './components/Layout.jsx'
import ProtectedRoute from './components/ProtectedRoute.jsx'
import DashboardPage from './pages/DashboardPage.jsx'
import DiagnosticsPage from './pages/DiagnosticsPage.jsx'
import InventoryPage from './pages/InventoryPage.jsx'
import LoginPage from './pages/LoginPage.jsx'
import NotFoundPage from './pages/NotFoundPage.jsx'
import OrderDetailPage from './pages/OrderDetailPage.jsx'
import OrdersPage from './pages/OrdersPage.jsx'
import ProductsPage from './pages/ProductsPage.jsx'
import CartPage from './shop/CartPage.jsx'
import CustomerLoginPage from './shop/CustomerLoginPage.jsx'
import CustomerProtectedRoute from './shop/CustomerProtectedRoute.jsx'
import CustomerRegisterPage from './shop/CustomerRegisterPage.jsx'
import MyOrderPage from './shop/MyOrderPage.jsx'
import MyOrdersPage from './shop/MyOrdersPage.jsx'
import NotificationsPage from './shop/NotificationsPage.jsx'
import ShopLayout from './shop/ShopLayout.jsx'
import ShopProductPage from './shop/ShopProductPage.jsx'
import ShopProductsPage from './shop/ShopProductsPage.jsx'

export default function App() {
  return (
    <Routes>
      {/* Customer shop (what the Flutter app will do): separate session from the admin console */}
      <Route path="/shop" element={<ShopLayout />}>
        <Route index element={<ShopProductsPage />} />
        <Route path="products/:id" element={<ShopProductPage />} />
        <Route path="cart" element={<CartPage />} />
        <Route path="login" element={<CustomerLoginPage />} />
        <Route path="register" element={<CustomerRegisterPage />} />
        <Route element={<CustomerProtectedRoute />}>
          <Route path="orders" element={<MyOrdersPage />} />
          <Route path="orders/:id" element={<MyOrderPage />} />
          <Route path="notifications" element={<NotificationsPage />} />
        </Route>
        <Route path="*" element={<Navigate to="/shop" replace />} />
      </Route>

      {/* Admin console */}
      <Route path="/login" element={<LoginPage />} />
      <Route element={<ProtectedRoute />}>
        <Route element={<Layout />}>
          <Route index element={<DashboardPage />} />
          <Route path="products" element={<ProductsPage />} />
          <Route path="orders" element={<OrdersPage />} />
          <Route path="orders/:id" element={<OrderDetailPage />} />
          <Route path="inventory" element={<InventoryPage />} />
          <Route path="diagnostics" element={<DiagnosticsPage />} />
          <Route path="*" element={<NotFoundPage />} />
        </Route>
      </Route>
    </Routes>
  )
}
