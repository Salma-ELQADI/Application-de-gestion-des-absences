import api from './api';

export const moduleService = {
  async getAll(params = {}) {
    const response = await api.get('/modules', { params });
    return response.data;
  },

  async getById(id) {
    const response = await api.get(`/modules/${id}`);
    return response.data.data;
  },

  async create(data) {
    const response = await api.post('/modules', data);
    return response.data;
  },

  async update(id, data) {
    const response = await api.put(`/modules/${id}`, data);
    return response.data;
  },

  async delete(id) {
    const response = await api.delete(`/modules/${id}`);
    return response.data;
  },

  // Pour les listes déroulantes (filtrable par filière)
  async getList(params = {}) {
    const response = await api.get('/modules-list', { params });
    return response.data.data;
  },
};
