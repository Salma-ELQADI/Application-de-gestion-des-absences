import { useState, useEffect } from 'react';
import { enseignantService } from '../../services/enseignantService';
import { useNotification } from '../../contexts/NotificationContext';

const initialForm = { nom: '', prenom: '', email: '', telephone: '', departement_id: '' };
const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

export default function EnseignantForm({ enseignant, onSuccess, onCancel }) {
  const [form, setForm] = useState(initialForm);
  const [errors, setErrors] = useState({});
  const [loading, setLoading] = useState(false);
  const [departements, setDepartements] = useState([]);
  const [loadingDepartements, setLoadingDepartements] = useState(true);

  const { success, error: notifError } = useNotification();
  const isEdit = !!enseignant;

  useEffect(() => {
    enseignantService.getDepartements()
      .then(setDepartements)
      .catch(() => notifError('Impossible de charger les départements.'))
      .finally(() => setLoadingDepartements(false));
  }, []);

  useEffect(() => {
    if (enseignant) {
      setForm({
        nom: enseignant.nom || '',
        prenom: enseignant.prenom || '',
        email: enseignant.email || '',
        telephone: enseignant.telephone || '',
        departement_id: enseignant.departement_id ? String(enseignant.departement_id) : '',
      });
    } else {
      setForm(initialForm);
    }
    setErrors({});
  }, [enseignant]);

  const handleChange = (e) => {
    const { name, value } = e.target;
    setForm((prev) => ({ ...prev, [name]: value }));
    if (errors[name]) setErrors((prev) => ({ ...prev, [name]: '' }));
  };

  const validate = () => {
    const errs = {};
    if (!form.nom.trim()) errs.nom = 'Le nom est obligatoire.';
    if (!form.prenom.trim()) errs.prenom = 'Le prénom est obligatoire.';
    if (!form.email.trim()) errs.email = 'L\'email est obligatoire.';
    else if (!EMAIL_REGEX.test(form.email.trim())) errs.email = 'L\'email n\'est pas valide.';
    if (!form.departement_id) errs.departement_id = 'Le département est obligatoire.';
    return errs;
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    const v = validate();
    if (Object.keys(v).length) { setErrors(v); return; }

    setLoading(true);
    try {
      const payload = {
        nom: form.nom.trim(),
        prenom: form.prenom.trim(),
        email: form.email.trim().toLowerCase(),
        telephone: form.telephone.trim() || null,
        departement_id: parseInt(form.departement_id, 10),
      };
      if (isEdit) {
        await enseignantService.update(enseignant.id, payload);
        success('Enseignant mis à jour avec succès.');
      } else {
        await enseignantService.create(payload);
        success('Enseignant créé avec succès.');
      }
      onSuccess();
    } catch (err) {
      const data = err.response?.data;
      if (data?.errors) {
        const mapped = {};
        Object.entries(data.errors).forEach(([k, msgs]) => { mapped[k] = msgs[0]; });
        setErrors(mapped);
      } else {
        notifError(data?.message || 'Une erreur est survenue.');
      }
    } finally {
      setLoading(false);
    }
  };

  return (
    <form onSubmit={handleSubmit} noValidate className="space-y-4">
      {/* Nom */}
      <div>
        <label htmlFor="e-nom" className="form-label">
          Nom <span className="text-red-500">*</span>
        </label>
        <input
          id="e-nom"
          type="text"
          name="nom"
          value={form.nom}
          onChange={handleChange}
          placeholder="Ex : Alami"
          className={`form-input ${errors.nom ? 'form-input-error' : ''}`}
        />
        {errors.nom && <p className="form-error">{errors.nom}</p>}
      </div>

      {/* Prénom */}
      <div>
        <label htmlFor="e-prenom" className="form-label">
          Prénom <span className="text-red-500">*</span>
        </label>
        <input
          id="e-prenom"
          type="text"
          name="prenom"
          value={form.prenom}
          onChange={handleChange}
          placeholder="Ex : Karim"
          className={`form-input ${errors.prenom ? 'form-input-error' : ''}`}
        />
        {errors.prenom && <p className="form-error">{errors.prenom}</p>}
      </div>

      {/* Email */}
      <div>
        <label htmlFor="e-email" className="form-label">
          Email <span className="text-red-500">*</span>
        </label>
        <input
          id="e-email"
          type="email"
          name="email"
          value={form.email}
          onChange={handleChange}
          placeholder="Ex : k.alami@ecole.ma"
          className={`form-input ${errors.email ? 'form-input-error' : ''}`}
        />
        {errors.email && <p className="form-error">{errors.email}</p>}
      </div>

      {/* Téléphone */}
      <div>
        <label htmlFor="e-telephone" className="form-label">Téléphone</label>
        <input
          id="e-telephone"
          type="text"
          name="telephone"
          value={form.telephone}
          onChange={handleChange}
          placeholder="Ex : 0612345678"
          className={`form-input ${errors.telephone ? 'form-input-error' : ''}`}
        />
        {errors.telephone && <p className="form-error">{errors.telephone}</p>}
      </div>

      {/* Département */}
      <div>
        <label htmlFor="e-departement" className="form-label">
          Département <span className="text-red-500">*</span>
        </label>
        <select
          id="e-departement"
          name="departement_id"
          value={form.departement_id}
          onChange={handleChange}
          disabled={loadingDepartements}
          className={`form-input ${errors.departement_id ? 'form-input-error' : ''}`}
        >
          <option value="">— Sélectionner un département —</option>
          {departements.map((d) => (
            <option key={d.id} value={d.id}>{d.nom}</option>
          ))}
        </select>
        {errors.departement_id && <p className="form-error">{errors.departement_id}</p>}
        {loadingDepartements && <p className="text-xs text-gray-400 mt-1">Chargement des départements…</p>}
        {!loadingDepartements && departements.length === 0 && (
          <p className="text-xs text-amber-600 mt-1">Aucun département disponible. Créez d'abord un département.</p>
        )}
      </div>

      {/* Actions */}
      <div className="flex justify-end gap-3 pt-2">
        <button type="button" onClick={onCancel} className="btn-secondary" disabled={loading}>
          Annuler
        </button>
        <button type="submit" className="btn-primary" disabled={loading || loadingDepartements}>
          {loading ? (
            <span className="flex items-center gap-2">
              <span className="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" />
              Enregistrement…
            </span>
          ) : (
            isEdit ? 'Mettre à jour' : 'Enregistrer'
          )}
        </button>
      </div>
    </form>
  );
}
