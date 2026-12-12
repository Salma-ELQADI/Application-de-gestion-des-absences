import api from './api';

export const elementModuleService = {
  async getAll(params = {}) {
    const response = await api.get('/element-modules', { params });
    return response.data;
  },

  async getById(id) {
    const response = await api.get(`/element-modules/${id}`);
    return response.data.data;
  },

  async create(data) {
    const response = await api.post('/element-modules', data);
    return response.data;
  },

  async update(id, data) {
    const response = await api.put(`/element-modules/${id}`, data);
    return response.data;
  },

  async delete(id) {
    const response = await api.delete(`/element-modules/${id}`);
    return response.data;
  },
};
