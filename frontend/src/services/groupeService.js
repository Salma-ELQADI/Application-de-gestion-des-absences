import api from './api';

export const groupeService = {
  async getAll(params = {}) {
    const response = await api.get('/groupes', { params });
    return response.data;
  },

  // Groupe avec la liste de ses étudiants
  async getById(id) {
    const response = await api.get(`/groupes/${id}`);
    return response.data.data;
  },

  async create(data) {
    const response = await api.post('/groupes', data);
    return response.data;
  },

  async update(id, data) {
    const response = await api.put(`/groupes/${id}`, data);
    return response.data;
  },

  async delete(id) {
    const response = await api.delete(`/groupes/${id}`);
    return response.data;
  },

  // Répartition manuelle : ajoute des étudiants au groupe
  async affecter(id, etudiantIds) {
    const response = await api.post(`/groupes/${id}/etudiants`, { etudiant_ids: etudiantIds });
    return response.data;
  },

  async retirer(groupeId, etudiantId) {
    const response = await api.delete(`/groupes/${groupeId}/etudiants/${etudiantId}`);
    return response.data;
  },

  // Répartition automatique : { filiere_id, type }
  async repartir(data) {
    const response = await api.post('/groupes/repartir', data);
    return response.data;
  },
};
