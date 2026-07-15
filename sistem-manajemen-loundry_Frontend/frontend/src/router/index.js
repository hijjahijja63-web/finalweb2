import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const routes = [
  {
    path: '/login',
    name: 'login',
    component: () => import('@/views/auth/LoginView.vue'),
    meta: { guestOnly: true }
  },
  {
    path: '/register',
    name: 'register',
    component: () => import('@/views/auth/RegisterView.vue'),
    meta: { guestOnly: true }
  },
  {
    path: '/',
    redirect: () => {
      const authStore = useAuthStore()
      if (!authStore.isAuthenticated) return { name: 'login' }
      return authStore.role === 'pelanggan' ? '/portal' : '/dashboard'
    }
  },
  // Admin & Kasir Dashboard Section (DashboardLayout)
  {
    path: '/dashboard',
    component: () => import('@/components/layout/DashboardLayout.vue'),
    meta: { requiresAuth: true, roles: ['admin', 'kasir'] },
    children: [
      {
        path: '',
        name: 'dashboard',
        component: () => import('@/views/admin-kasir/DashboardView.vue')
      },
      {
        path: 'services',
        name: 'services',
        component: () => import('@/views/admin-kasir/ServiceView.vue')
      },
      {
        path: 'stock',
        name: 'stock',
        component: () => import('@/views/admin-kasir/StockView.vue')
      },
      {
        // /orders/new must come before /orders to avoid conflict
        path: 'orders/new',
        name: 'orders-create',
        component: () => import('@/views/admin-kasir/OrderCreateView.vue')
      },
      {
        path: 'orders',
        name: 'orders',
        component: () => import('@/views/admin-kasir/OrderView.vue')
      },
      {
        path: 'settings',
        name: 'settings',
        component: () => import('@/views/admin-kasir/SettingView.vue'),
        meta: { roles: ['admin'] }
      },
      {
        path: 'users',
        name: 'users',
        component: () => import('@/views/admin-kasir/UserView.vue'),
        meta: { roles: ['admin'] }
      },
      {
        path: 'reports',
        name: 'reports',
        component: () => import('@/views/admin-kasir/ReportView.vue'),
        meta: { roles: ['admin'] }
      }
    ]
  },
  // Customer Portal Section
  {
    path: '/portal',
    component: () => import('@/components/layout/CustomerLayout.vue'),
    meta: { requiresAuth: true, roles: ['pelanggan'] },
    children: [
      {
        path: '',
        name: 'customer-portal',
        component: () => import('@/views/customer/CustomerDashboardView.vue')
      },
      {
        path: 'orders/:id',
        name: 'customer-order-detail',
        component: () => import('@/views/customer/CustomerOrderDetailView.vue')
      },
      {
        path: 'pickup',
        name: 'customer-pickup',
        component: () => import('@/views/customer/CustomerPickupRequestView.vue')
      }
    ]
  },
  // NotFound Catch-All Route
  {
    path: '/:pathMatch(.*)*',
    name: 'not-found',
    component: () => import('@/views/NotFoundView.vue')
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

// Route Guard
router.beforeEach(async (to, from, next) => {
  const authStore = useAuthStore()

  // 1. If route requires auth
  if (to.meta.requiresAuth) {
    if (!authStore.isAuthenticated) {
      return next({ name: 'login' })
    }

    // 2. If route requires specific roles
    if (to.meta.roles && !to.meta.roles.includes(authStore.role)) {
      // Redirect to correct dashboard based on role
      return next(authStore.role === 'pelanggan' ? '/portal' : '/dashboard')
    }
  }

  // 3. If guest-only route and user is logged in
  if (to.meta.guestOnly && authStore.isAuthenticated) {
    return next(authStore.role === 'pelanggan' ? '/portal' : '/dashboard')
  }

  next()
})

export default router
