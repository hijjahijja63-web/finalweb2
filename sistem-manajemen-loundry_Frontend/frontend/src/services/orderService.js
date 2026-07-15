import api from './api'

export default {
  getAll(params) {
    return api.get('/orders', { params })
  },

  getById(id) {
    return api.get(`/orders/${id}`)
  },

  create(payload) {
    return api.post('/orders', payload)
  },

  updateStatus(id, status) {
    return api.patch(`/orders/${id}/status`, { status })
  },

  getQrCodeUrl(id) {
    // Return direct URL since QR code is served as an SVG image
    const baseURL = import.meta.env.VITE_API_BASE_URL || '/api'
    return `${baseURL}/orders/${id}/qrcode`
  }
}
