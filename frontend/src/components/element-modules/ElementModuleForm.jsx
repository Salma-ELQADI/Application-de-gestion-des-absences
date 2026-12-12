import { useState, useEffect } from 'react';
import { elementModuleService } from '../../services/elementModuleService';
import { moduleService } from '../../services/moduleService';
import { useNotification } from '../../contexts/NotificationContext';

const initialForm = { nom: '', code: '', volume_horaire: '', module_id: '' };

export default function ElementModuleForm({ element, onSuccess, onCancel }) {
  const [form, setForm] = useState(initialForm);
  const [errors, setErrors] = useState({});
  const [loading, setLoading] = useState(false);
  const [modules, setModules] = useState([]);
  const [loadingModules, setLoadingModules] = useState(true);

  const { success, error: notifError } = useNotification();
  const isEdit = !!element;

  useEffect(() => {
    moduleService.getList()
      .then(setModules)
      .catch(() => notifError('Impossible de charger les modules.'))
      .finally(() => setLoadingModules(false));
  }, []);

  useEffect(() => {
    if (element) {
      setForm({
        nom: element.nom || '',
        code: element.code || '',
        volume_horaire: element.volume_horaire ? String(element.volume_horaire) : '',
        module_id: element.module_id ? String(element.module_id) : '',
      });
    } else {
      setForm(initialForm);
    }
    setErrors({});
  }, [element]);

  const handleChange = (e) => {
    const { name, value } = e.target;
    setForm((prev) => ({ ...prev, [name]: value }));
    if (errors[name]) setErrors((prev) => ({ ...prev, [name]: '' }));
  };

  const validate = () => {
    const errs = {};
    if (!form.nom.trim()) errs.nom = 'Le nom est obligatoire.';
    if (!form.code.trim()) errs.code = 'Le code est obligatoire.';
    if (!form.module_id) errs.module_id = 'Le module est obligatoire.';
    if (form.volume_horaire !== '' && Number(form.volume_horaire) < 1) {
      errs.volume_horaire = 'Le volume horaire doit être supérieur à 0.';
    }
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
        code: form.code.trim().toUpperCase(),
        volume_horaire: form.volume_horaire === '' ? null : parseInt(form.volume_horaire, 10),
        module_id: parseInt(form.module_id, 10),
      };
      if (isEdit) {
        await elementModuleService.update(element.id, payload);
        success('Élément de module mis à jour avec succès.');
      } else {
        await elementModuleService.create(payload);
        success('Élément de module créé avec succès.');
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
          Nom de l'élément <span className="text-red-500">*</span>
        </label>
        <input
          id="e-nom"
          type="text"
          name="nom"
          value={form.nom}
          onChange={handleChange}
          placeholder="Ex : Java"
          className={`form-input ${errors.nom ? 'form-input-error' : ''}`}
        />
        {errors.nom && <p className="form-error">{errors.nom}</p>}
      </div>

      {/* Code */}
      <div>
        <label htmlFor="e-code" className="form-label">
          Code <span className="text-red-500">*</span>
        </label>
        <input
          id="e-code"
          type="text"
          name="code"
          value={form.code}
          onChange={handleChange}
          placeholder="Ex : GL-M1-E1"
          className={`form-input font-mono uppercase ${errors.code ? 'form-input-error' : ''}`}
        />
        {errors.code && <p className="form-error">{errors.code}</p>}
        <p className="text-xs text-gray-400 mt-1">Lettres, chiffres, tirets et underscores uniquement.</p>
      </div>

      {/* Volume horaire */}
      <div>
        <label htmlFor="e-vh" className="form-label">Volume horaire (heures)</label>
        <input
          id="e-vh"
          type="number"
          min="1"
          max="500"
          name="volume_horaire"
          value={form.volume_horaire}
          onChange={handleChange}
          placeholder="Ex : 30"
          className={`form-input ${errors.volume_horaire ? 'form-input-error' : ''}`}
        />
        {errors.volume_horaire && <p className="form-error">{errors.volume_horaire}</p>}
      </div>

      {/* Module */}
      <div>
        <label htmlFor="e-module" className="form-label">
          Module <span className="text-red-500">*</span>
        </label>
        <select
          id="e-module"
          name="module_id"
          value={form.module_id}
          onChange={handleChange}
          disabled={loadingModules}
          className={`form-input ${errors.module_id ? 'form-input-error' : ''}`}
        >
          <option value="">— Sélectionner un module —</option>
          {modules.map((m) => (
            <option key={m.id} value={m.id}>
              {m.code} — {m.nom}{m.filiere ? ` (${m.filiere.code})` : ''}
            </option>
          ))}
        </select>
        {errors.module_id && <p className="form-error">{errors.module_id}</p>}
        {loadingModules && <p className="text-xs text-gray-400 mt-1">Chargement des modules…</p>}
        {!loadingModules && modules.length === 0 && (
          <p className="text-xs text-amber-600 mt-1">Aucun module disponible. Créez d'abord un module.</p>
        )}
      </div>

      {/* Actions */}
      <div className="flex justify-end gap-3 pt-2">
        <button type="button" onClick={onCancel} className="btn-secondary" disabled={loading}>
          Annuler
        </button>
        <button type="submit" className="btn-primary" disabled={loading || loadingModules}>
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
