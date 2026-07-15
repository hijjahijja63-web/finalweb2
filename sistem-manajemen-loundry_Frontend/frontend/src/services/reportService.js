import api from './api'

export default {
  getSummary() {
    return api.get('/dashboard/summary')
  },

  getTopServices() {
    return api.get('/dashboard/top-services')
  },

  getRevenueReport(params) {
    return api.get('/reports/revenue', { params })
  },

  async exportExcel(params) {
    const response = await api.get('/reports/revenue/export-excel', {
      params,
      responseType: 'blob'
    })
    const blob = new Blob([response.data], {
      type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
    })
    const link = document.createElement('a')
    link.href = window.URL.createObjectURL(blob)
    link.download = `laporan_pendapatan_${params.date_from || 'all'}_to_${params.date_to || 'all'}.xlsx`
    link.click()
    window.URL.revokeObjectURL(link.href)
  },

  async exportPdf(params) {
    const response = await api.get('/reports/revenue/export-pdf', {
      params,
      responseType: 'blob'
    })
    const blob = new Blob([response.data], { type: 'application/pdf' })
    const link = document.createElement('a')
    link.href = window.URL.createObjectURL(blob)
    link.download = `laporan_pendapatan_${params.date_from || 'all'}_to_${params.date_to || 'all'}.pdf`
    link.click()
    window.URL.revokeObjectURL(link.href)
  }
}
