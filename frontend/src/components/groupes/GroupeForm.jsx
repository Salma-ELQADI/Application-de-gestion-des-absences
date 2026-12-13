import { useState, useEffect } from 'react';
import { groupeService } from '../../services/groupeService';
import { filiereService } from '../../services/filiereService';
import { useNotification } from '../../contexts/NotificationContext';

const initialForm = { nom: '', type: 'TD', filiere_id: '' };

export default function GroupeForm({ groupe, onSuccess, onCancel }) {
  const [form, setForm] = useState(initialForm);
  const [errors, setErrors] = useState({});
  const [loading, setLoading] = useState(false);
  const [filieres, setFilieres] = useState([]);
  const [loadingFilieres, setLoadingFilieres] = useState(true);

  const { success, error: notifError } = useNotification();
  const isEdit = !!groupe;

  useEffect(() => {
    filiereService.getList()
      .then(setFilieres)
      .catch(() => notifError('Impossible de charger les filières.'))
      .finally(() => setLoadingFilieres(false));
  }, []);

  useEffect(() => {
    if (groupe) {
      setForm({
        nom: groupe.nom || '',
        type: groupe.type || 'TD',
        filiere_id: groupe.filiere_id ? String(groupe.filiere_id) : '',
      });
    } else {
      setForm(initialForm);
    }
    setErrors({});
  }, [groupe]);

  const handleChange = (e) => {
    const { name, value } = e.target;
    setForm((prev) => ({ ...prev, [name]: value }));
    if (errors[name]) setErrors((prev) => ({ ...prev, [name]: '' }));
  };

  const validate = () => {
    const errs = {};
    if (!form.nom.trim()) errs.nom = 'Le nom est obligatoire.';
    if (!form.filiere_id) errs.filiere_id = 'La filière est obligatoire.';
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
        type: form.type,
        filiere_id: parseInt(form.filiere_id, 10),
      };
      if (isEdit) {
        await groupeService.update(groupe.id, payload);
        success('Groupe mis à jour avec succès.');
      } else {
        await groupeService.create(payload);
        success('Groupe créé avec succès.');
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
      <div>
        <label htmlFor="g-nom" className="form-label">Nom du groupe <span className="text-red-500">*</span></label>
        <input id="g-nom" type="text" name="nom" value={form.nom} onChange={handleChange}
          placeholder="Ex : G1"
          className={`form-input ${errors.nom ? 'form-input-error' : ''}`} />
        {errors.nom && <p className="form-error">{errors.nom}</p>}
      </div>

      <div>
        <label htmlFor="g-type" className="form-label">Type <span className="text-red-500">*</span></label>
        <select id="g-type" name="type" value={form.type} onChange={handleChange}
          className={`form-input ${errors.type ? 'form-input-error' : ''}`}>
          <option value="TD">TD (Travaux dirigés)</option>
          <option value="TP">TP (Travaux pratiques)</option>
        </select>
        {errors.type && <p className="form-error">{errors.type}</p>}
      </div>

      <div>
        <label htmlFor="g-filiere" className="form-label">Filière <span className="text-red-500">*</span></label>
        <select id="g-filiere" name="filiere_id" value={form.filiere_id} onChange={handleChange}
          disabled={loadingFilieres}
          className={`form-input ${errors.filiere_id ? 'form-input-error' : ''}`}>
          <option value="">— Sélectionner une filière —</option>
          {filieres.map((f) => (
            <option key={f.id} value={f.id}>{f.code ? `${f.code} — ${f.nom}` : f.nom}</option>
          ))}
        </select>
        {errors.filiere_id && <p className="form-error">{errors.filiere_id}</p>}
      </div>

      <div className="flex justify-end gap-3 pt-2">
        <button type="button" onClick={onCancel} className="btn-secondary" disabled={loading}>Annuler</button>
        <button type="submit" className="btn-primary" disabled={loading || loadingFilieres}>
          {loading ? 'Enregistrement…' : (isEdit ? 'Mettre à jour' : 'Enregistrer')}
        </button>
      </div>
    </form>
  );
}
