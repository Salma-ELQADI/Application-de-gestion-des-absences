import api from './api';

export const enseignantService = {
  async getAll(params = {}) {
    const response = await api.get('/enseignants', { params });
    return response.data;
  },

  async getById(id) {
    const response = await api.get(`/enseignants/${id}`);
    return response.data.data;
  },

  async create(data) {
    const response = await api.post('/enseignants', data);
    return response.data;
  },

  async update(id, data) {
    const response = await api.put(`/enseignants/${id}`, data);
    return response.data;
  },

  async delete(id) {
    const response = await api.delete(`/enseignants/${id}`);
    return response.data;
  },

  // Pour les listes déroulantes (affectations)
  async getList() {
    const response = await api.get('/enseignants-list');
    return response.data.data;
  },

  // Départements pour les listes déroulantes (formulaire et filtre)
  async getDepartements() {
    const response = await api.get('/departements-list');
    return response.data.data;
  },
};
