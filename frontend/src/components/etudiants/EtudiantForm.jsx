import { useState, useEffect } from 'react';
import { etudiantService } from '../../services/etudiantService';
import { filiereService } from '../../services/filiereService';
import { useNotification } from '../../contexts/NotificationContext';

const initialForm = { cne: '', nom: '', prenom: '', email: '', filiere_id: '' };
const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

export default function EtudiantForm({ etudiant, onSuccess, onCancel }) {
  const [form, setForm] = useState(initialForm);
  const [errors, setErrors] = useState({});
  const [loading, setLoading] = useState(false);
  const [filieres, setFilieres] = useState([]);
  const [loadingFilieres, setLoadingFilieres] = useState(true);

  const { success, error: notifError } = useNotification();
  const isEdit = !!etudiant;

  // Charger les filières pour la liste déroulante
  useEffect(() => {
    filiereService.getList()
      .then(setFilieres)
      .catch(() => notifError('Impossible de charger les filières.'))
      .finally(() => setLoadingFilieres(false));
  }, []);

  // Pré-remplir le formulaire en modification
  useEffect(() => {
    if (etudiant) {
      setForm({
        cne: etudiant.cne || '',
        nom: etudiant.nom || '',
        prenom: etudiant.prenom || '',
        email: etudiant.email || '',
        filiere_id: etudiant.filiere_id ? String(etudiant.filiere_id) : '',
      });
    } else {
      setForm(initialForm);
    }
    setErrors({});
  }, [etudiant]);

  const handleChange = (e) => {
    const { name, value } = e.target;
    setForm((prev) => ({ ...prev, [name]: value }));
    if (errors[name]) setErrors((prev) => ({ ...prev, [name]: '' }));
  };

  // Validation côté navigateur (l'email est facultatif)
  const validate = () => {
    const errs = {};
    if (!form.cne.trim()) errs.cne = 'Le CNE est obligatoire.';
    if (!form.nom.trim()) errs.nom = 'Le nom est obligatoire.';
    if (!form.prenom.trim()) errs.prenom = 'Le prénom est obligatoire.';
    if (form.email.trim() && !EMAIL_REGEX.test(form.email.trim())) errs.email = 'L\'email n\'est pas valide.';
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
        cne: form.cne.trim(),
        nom: form.nom.trim(),
        prenom: form.prenom.trim(),
        email: form.email.trim().toLowerCase() || null,
        filiere_id: parseInt(form.filiere_id, 10),   // le département est déduit côté serveur
      };
      if (isEdit) {
        await etudiantService.update(etudiant.id, payload);
        success('Étudiant mis à jour avec succès.');
      } else {
        await etudiantService.create(payload);
        success('Étudiant créé avec succès.');
      }
      onSuccess();
    } catch (err) {
      const data = err.response?.data;
      if (data?.errors) {               // erreurs de validation Laravel (422)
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
        <label htmlFor="et-cne" className="form-label">CNE <span className="text-red-500">*</span></label>
        <input id="et-cne" type="text" name="cne" value={form.cne} onChange={handleChange}
          placeholder="Ex : R123456789"
          className={`form-input ${errors.cne ? 'form-input-error' : ''}`} />
        {errors.cne && <p className="form-error">{errors.cne}</p>}
      </div>

      <div>
        <label htmlFor="et-nom" className="form-label">Nom <span className="text-red-500">*</span></label>
        <input id="et-nom" type="text" name="nom" value={form.nom} onChange={handleChange}
          placeholder="Ex : Alami"
          className={`form-input ${errors.nom ? 'form-input-error' : ''}`} />
        {errors.nom && <p className="form-error">{errors.nom}</p>}
      </div>

      <div>
        <label htmlFor="et-prenom" className="form-label">Prénom <span className="text-red-500">*</span></label>
        <input id="et-prenom" type="text" name="prenom" value={form.prenom} onChange={handleChange}
          placeholder="Ex : Sara"
          className={`form-input ${errors.prenom ? 'form-input-error' : ''}`} />
        {errors.prenom && <p className="form-error">{errors.prenom}</p>}
      </div>

      <div>
        <label htmlFor="et-email" className="form-label">Email</label>
        <input id="et-email" type="email" name="email" value={form.email} onChange={handleChange}
          placeholder="Ex : s.alami@ecole.ma"
          className={`form-input ${errors.email ? 'form-input-error' : ''}`} />
        {errors.email && <p className="form-error">{errors.email}</p>}
      </div>

      <div>
        <label htmlFor="et-filiere" className="form-label">Filière <span className="text-red-500">*</span></label>
        <select id="et-filiere" name="filiere_id" value={form.filiere_id} onChange={handleChange}
          disabled={loadingFilieres}
          className={`form-input ${errors.filiere_id ? 'form-input-error' : ''}`}>
          <option value="">— Sélectionner une filière —</option>
          {filieres.map((f) => (
            <option key={f.id} value={f.id}>{f.code ? `${f.code} — ${f.nom}` : f.nom}</option>
          ))}
        </select>
        {errors.filiere_id && <p className="form-error">{errors.filiere_id}</p>}
        {loadingFilieres && <p className="text-xs text-gray-400 mt-1">Chargement des filières…</p>}
        <p className="text-xs text-gray-400 mt-1">Le département est rattaché automatiquement selon la filière.</p>
      </div>

      <div className="flex justify-end gap-3 pt-2">
        <button type="button" onClick={onCancel} className="btn-secondary" disabled={loading}>Annuler</button>
        <button type="submit" className="btn-primary" disabled={loading || loadingFilieres}>
          {loading ? (
            <span className="flex items-center gap-2">
              <span className="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" />
              Enregistrement…
            </span>
          ) : (isEdit ? 'Mettre à jour' : 'Enregistrer')}
        </button>
      </div>
    </form>
  );
}
