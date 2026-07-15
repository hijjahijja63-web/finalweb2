import api from './api'

export default {
  getAll(params) {
    return api.get('/services', { params })
  },

  getById(id) {
    return api.get(`/services/${id}`)
  },

  create(payload) {
    return api.post('/services', payload)
  },

  update(id, payload) {
    return api.put(`/services/${id}`, payload)
  },

  delete(id) {
    return api.delete(`/services/${id}`)
  }
}
