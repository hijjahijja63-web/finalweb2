import axios from 'axios'

// Determine the API Base URL from env or fallback to '/api' (handled by Vite proxy in dev)
const baseURL = import.meta.env.VITE_API_BASE_URL || '/api'

const api = axios.create({
  baseURL,
  headers: {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
  },
})

// Request Interceptor: Automatically inject Bearer Token
api.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem('auth_token')
    if (token) {
      config.headers.Authorization = `Bearer ${token}`
    }
    return config
  },
  (error) => {
    return Promise.reject(error)
  }
)

// Response Interceptor: Handle 401 Unauthorized globally
api.interceptors.response.use(
  (response) => {
    // Return standard success response data
    return response
  },
  (error) => {
    const originalRequest = error.config

    if (error.response && error.response.status === 401 && !originalRequest._retry) {
      // Clear token and user data from local storage
      localStorage.removeItem('auth_token')
      localStorage.removeItem('auth_user')

      // Redirect to login page
      window.location.href = '/login'
    }

    return Promise.reject(error)
  }
)

export default api
