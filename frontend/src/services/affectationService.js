import api from './api';

export const affectationService = {
  async getByEnseignant(enseignantId) {
    const response = await api.get('/affectations', {
      params: { enseignant_id: enseignantId, per_page: 1000 },
    });
    return response.data.data;
  },

  async create(data) {
    const response = await api.post('/affectations', data);
    return response.data;
  },

  async update(id, data) {
    const response = await api.put(`/affectations/${id}`, data);
    return response.data;
  },

  async delete(id) {
    const response = await api.delete(`/affectations/${id}`);
    return response.data;
  },
};
