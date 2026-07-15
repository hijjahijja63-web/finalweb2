import api from './api'

export default {
  create(payload) {
    return api.post('/payments', payload)
  },

  getHistory(orderId) {
    return api.get(`/payments/history/${orderId}`)
  }
}
