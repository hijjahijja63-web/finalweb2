import { defineStore } from 'pinia'
import authService from '@/services/authService'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    token: localStorage.getItem('auth_token') || null,
    user: JSON.parse(localStorage.getItem('auth_user')) || null,
    loading: false,
  }),

  getters: {
    isAuthenticated: (state) => !!state.token,
    role: (state) => state.user?.role || null,
    isAdmin: (state) => state.user?.role === 'admin',
    isKasir: (state) => state.user?.role === 'kasir',
    isPelanggan: (state) => state.user?.role === 'pelanggan',
  },

  actions: {
    async login(credentials) {
      this.loading = true
      try {
        const response = await authService.login(credentials)
        if (response.data.success) {
          const { token, user } = response.data.data
          this.token = token
          this.user = user
          localStorage.setItem('auth_token', token)
          localStorage.setItem('auth_user', JSON.stringify(user))
        }
        return response.data
      } catch (error) {
        throw error.response?.data || error
      } finally {
        this.loading = false
      }
    },

    async register(payload) {
      this.loading = true
      try {
        const response = await authService.register(payload)
        if (response.data.success) {
          const { token, user } = response.data.data
          this.token = token
          this.user = user
          localStorage.setItem('auth_token', token)
          localStorage.setItem('auth_user', JSON.stringify(user))
        }
        return response.data
      } catch (error) {
        throw error.response?.data || error
      } finally {
        this.loading = false
      }
    },

    async logout() {
      this.loading = true
      try {
        await authService.logout()
      } catch (error) {
        console.error('Logout error on server:', error)
      } finally {
        this.token = null
        this.user = null
        localStorage.removeItem('auth_token')
        localStorage.removeItem('auth_user')
        window.location.href = '/login'
        this.loading = false
      }
    },

    async fetchUser() {
      try {
        const response = await authService.me()
        if (response.data.success) {
          this.user = response.data.data
          localStorage.setItem('auth_user', JSON.stringify(this.user))
        }
      } catch (error) {
        console.error('Error fetching profile:', error)
        // If 401, it will be handled by axios interceptor
      }
    }
  }
})
