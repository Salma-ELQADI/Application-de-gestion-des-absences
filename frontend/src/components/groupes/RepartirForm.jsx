import { useState, useEffect } from 'react';
import { Shuffle } from 'lucide-react';
import { groupeService } from '../../services/groupeService';
import { filiereService } from '../../services/filiereService';
import { useNotification } from '../../contexts/NotificationContext';

export default function RepartirForm({ onSuccess, onCancel }) {
  const [filiereId, setFiliereId] = useState('');
  const [type, setType] = useState('TD');
  const [filieres, setFilieres] = useState([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const { success, error: notifError } = useNotification();

  useEffect(() => {
    filiereService.getList().then(setFilieres).catch(() => notifError('Impossible de charger les filières.'));
  }, []);

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!filiereId) { setError('La filière est obligatoire.'); return; }

    setLoading(true);
    try {
      const res = await groupeService.repartir({ filiere_id: parseInt(filiereId, 10), type });
      success(res.message);
      onSuccess();
    } catch (err) {
      notifError(err.response?.data?.message || 'Erreur lors de la répartition.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <form onSubmit={handleSubmit} className="space-y-4">
      <div className="p-3 bg-amber-50 text-amber-700 rounded-lg text-xs">
        Les étudiants de la filière seront répartis équitablement entre les groupes du type choisi.
        Les affectations actuelles de ces groupes seront remplacées.
      </div>

      <div>
        <label className="form-label">Filière <span className="text-red-500">*</span></label>
        <select value={filiereId} onChange={(e) => { setFiliereId(e.target.value); setError(''); }}
          className={`form-input ${error ? 'form-input-error' : ''}`}>
          <option value="">— Sélectionner une filière —</option>
          {filieres.map((f) => (
            <option key={f.id} value={f.id}>{f.code ? `${f.code} — ${f.nom}` : f.nom}</option>
          ))}
        </select>
        {error && <p className="form-error">{error}</p>}
      </div>

      <div>
        <label className="form-label">Type de groupes</label>
        <select value={type} onChange={(e) => setType(e.target.value)} className="form-input">
          <option value="TD">TD</option>
          <option value="TP">TP</option>
        </select>
      </div>

      <div className="flex justify-end gap-3 pt-2">
        <button type="button" onClick={onCancel} className="btn-secondary" disabled={loading}>Annuler</button>
        <button type="submit" className="btn-primary" disabled={loading}>
          <Shuffle size={16} /> {loading ? 'Répartition…' : 'Répartir'}
        </button>
      </div>
    </form>
  );
}
