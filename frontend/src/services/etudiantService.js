import api from './api';

export const etudiantService = {
  async getAll(params = {}) {
    const response = await api.get('/etudiants', { params });
    return response.data;
  },

  async getById(id) {
    const response = await api.get(`/etudiants/${id}`);
    return response.data.data;
  },

  async create(data) {
    const response = await api.post('/etudiants', data);
    return response.data;
  },

  async update(id, data) {
    const response = await api.put(`/etudiants/${id}`, data);
    return response.data;
  },

  async delete(id) {
    const response = await api.delete(`/etudiants/${id}`);
    return response.data;
  },

  // Import Excel : le fichier est envoyé dans un FormData (champ "file")
  async import(file) {
    const form = new FormData();
    form.append('file', file);
    const response = await api.post('/etudiants/import', form, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    return response.data;
  },
};
