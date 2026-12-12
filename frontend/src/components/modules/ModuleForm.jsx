import { useState, useEffect } from 'react';
import { moduleService } from '../../services/moduleService';
import { filiereService } from '../../services/filiereService';
import { useNotification } from '../../contexts/NotificationContext';

const initialForm = { nom: '', code: '', semestre: '', filiere_id: '' };
const SEMESTRES = [1, 2, 3, 4, 5, 6];

export default function ModuleForm({ module, onSuccess, onCancel }) {
  const [form, setForm] = useState(initialForm);
  const [errors, setErrors] = useState({});
  const [loading, setLoading] = useState(false);
  const [filieres, setFilieres] = useState([]);
  const [loadingFilieres, setLoadingFilieres] = useState(true);

  const { success, error: notifError } = useNotification();
  const isEdit = !!module;

  useEffect(() => {
    filiereService.getList()
      .then(setFilieres)
      .catch(() => notifError('Impossible de charger les filières.'))
      .finally(() => setLoadingFilieres(false));
  }, []);

  useEffect(() => {
    if (module) {
      setForm({
        nom: module.nom || '',
        code: module.code || '',
        semestre: module.semestre ? String(module.semestre) : '',
        filiere_id: module.filiere_id ? String(module.filiere_id) : '',
      });
    } else {
      setForm(initialForm);
    }
    setErrors({});
  }, [module]);

  const handleChange = (e) => {
    const { name, value } = e.target;
    setForm((prev) => ({ ...prev, [name]: value }));
    if (errors[name]) setErrors((prev) => ({ ...prev, [name]: '' }));
  };

  const validate = () => {
    const errs = {};
    if (!form.nom.trim()) errs.nom = 'Le nom est obligatoire.';
    if (!form.code.trim()) errs.code = 'Le code est obligatoire.';
    if (!form.semestre) errs.semestre = 'Le semestre est obligatoire.';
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
        code: form.code.trim().toUpperCase(),
        semestre: parseInt(form.semestre, 10),
        filiere_id: parseInt(form.filiere_id, 10),
      };
      if (isEdit) {
        await moduleService.update(module.id, payload);
        success('Module mis à jour avec succès.');
      } else {
        await moduleService.create(payload);
        success('Module créé avec succès.');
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
        <label htmlFor="m-nom" className="form-label">
          Nom du module <span className="text-red-500">*</span>
        </label>
        <input
          id="m-nom"
          type="text"
          name="nom"
          value={form.nom}
          onChange={handleChange}
          placeholder="Ex : Programmation Orientée Objet"
          className={`form-input ${errors.nom ? 'form-input-error' : ''}`}
        />
        {errors.nom && <p className="form-error">{errors.nom}</p>}
      </div>

      {/* Code */}
      <div>
        <label htmlFor="m-code" className="form-label">
          Code <span className="text-red-500">*</span>
        </label>
        <input
          id="m-code"
          type="text"
          name="code"
          value={form.code}
          onChange={handleChange}
          placeholder="Ex : GL-M1"
          className={`form-input font-mono uppercase ${errors.code ? 'form-input-error' : ''}`}
        />
        {errors.code && <p className="form-error">{errors.code}</p>}
        <p className="text-xs text-gray-400 mt-1">Lettres, chiffres, tirets et underscores uniquement.</p>
      </div>

      {/* Semestre */}
      <div>
        <label htmlFor="m-semestre" className="form-label">
          Semestre <span className="text-red-500">*</span>
        </label>
        <select
          id="m-semestre"
          name="semestre"
          value={form.semestre}
          onChange={handleChange}
          className={`form-input ${errors.semestre ? 'form-input-error' : ''}`}
        >
          <option value="">— Sélectionner un semestre —</option>
          {SEMESTRES.map((s) => (
            <option key={s} value={s}>Semestre {s}</option>
          ))}
        </select>
        {errors.semestre && <p className="form-error">{errors.semestre}</p>}
      </div>

      {/* Filière */}
      <div>
        <label htmlFor="m-filiere" className="form-label">
          Filière <span className="text-red-500">*</span>
        </label>
        <select
          id="m-filiere"
          name="filiere_id"
          value={form.filiere_id}
          onChange={handleChange}
          disabled={loadingFilieres}
          className={`form-input ${errors.filiere_id ? 'form-input-error' : ''}`}
        >
          <option value="">— Sélectionner une filière —</option>
          {filieres.map((f) => (
            <option key={f.id} value={f.id}>{f.nom} ({f.code})</option>
          ))}
        </select>
        {errors.filiere_id && <p className="form-error">{errors.filiere_id}</p>}
        {loadingFilieres && <p className="text-xs text-gray-400 mt-1">Chargement des filières…</p>}
        {!loadingFilieres && filieres.length === 0 && (
          <p className="text-xs text-amber-600 mt-1">Aucune filière disponible. Créez d'abord une filière.</p>
        )}
      </div>

      {/* Actions */}
      <div className="flex justify-end gap-3 pt-2">
        <button type="button" onClick={onCancel} className="btn-secondary" disabled={loading}>
          Annuler
        </button>
        <button type="submit" className="btn-primary" disabled={loading || loadingFilieres}>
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
