import api from './api'

export default {
  get() {
    return api.get('/settings')
  },

  update(payload) {
    return api.put('/settings', payload)
  }
}
