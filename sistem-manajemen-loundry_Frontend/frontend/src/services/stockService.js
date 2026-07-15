import api from './api'

export default {
  getAll(params) {
    return api.get('/stock', { params })
  },

  getLowStock() {
    return api.get('/stock/low')
  },

  getById(id) {
    return api.get(`/stock/${id}`)
  },

  create(payload) {
    return api.post('/stock', payload)
  },

  update(id, payload) {
    return api.put(`/stock/${id}`, payload)
  },

  delete(id) {
    return api.delete(`/stock/${id}`)
  },

  adjust(id, payload) {
    return api.post(`/stock/${id}/adjust`, payload)
  },

  getMovements(id, params) {
    return api.get(`/stock/${id}/movements`, { params })
  }
}
