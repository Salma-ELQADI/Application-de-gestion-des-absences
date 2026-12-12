import { useState, useEffect } from 'react';
import { Pencil, Trash2 } from 'lucide-react';
import { affectationService } from '../../services/affectationService';
import { elementModuleService } from '../../services/elementModuleService';
import { useNotification } from '../../contexts/NotificationContext';

export default function AffectationsSection({ enseignantId }) {
  const [affectations, setAffectations] = useState([]);
  const [elements, setElements] = useState([]);
  const [elementId, setElementId] = useState('');
  const [editing, setEditing] = useState(null);
  const [toDelete, setToDelete] = useState(null);
  const [loading, setLoading] = useState(false);
  const { success, error: notifError } = useNotification();

  const load = () =>
    affectationService.getByEnseignant(enseignantId)
      .then(setAffectations)
      .catch(() => notifError('Impossible de charger les affectations.'));

  useEffect(() => {
    load();
    elementModuleService.getAll({ per_page: 1000 })
      .then((result) => setElements(result.data))
      .catch(() => notifError('Impossible de charger les éléments de module.'));
  }, [enseignantId]);

  const reset = () => { setEditing(null); setElementId(''); setToDelete(null); };

  const run = async (action, message) => {
    setLoading(true);
    try {
      await action();
      success(message);
      reset();
      await load();
    } catch (err) {
      const data = err.response?.data;
      notifError(data?.errors?.element_module_id?.[0] || data?.message || 'Une erreur est survenue.');
    } finally {
      setLoading(false);
    }
  };

  const handleSave = () => {
    const payload = { enseignant_id: enseignantId, element_module_id: parseInt(elementId, 10) };
    if (editing) run(() => affectationService.update(editing, payload), 'Affectation modifiée.');
    else run(() => affectationService.create(payload), 'Affectation ajoutée.');
  };

  return (
    <div className="mt-4 pt-4 border-t border-gray-100 space-y-3">
      <h3 className="font-semibold text-[#1B4965] text-sm">Affectations</h3>

      {affectations.length === 0 && <p className="text-sm text-gray-500">Aucune affectation.</p>}

      {affectations.map((a) => (
        <div key={a.id} className="flex items-center justify-between gap-2 p-2 bg-gray-50 rounded-lg">
          <span className="text-sm text-gray-800">
            {a.element_module?.nom} <span className="text-xs text-gray-500">({a.element_module?.module?.nom})</span>
          </span>
          {toDelete === a.id ? (
            <span className="flex gap-2 shrink-0">
              <button type="button" className="btn-danger text-xs" disabled={loading}
                onClick={() => run(() => affectationService.delete(a.id), 'Affectation supprimée.')}>
                Confirmer
              </button>
              <button type="button" className="btn-secondary text-xs" onClick={() => setToDelete(null)}>
                Annuler
              </button>
            </span>
          ) : (
            <span className="flex gap-1 shrink-0">
              <button type="button" title="Modifier" className="p-1.5 rounded-lg text-[#62B6CB] hover:bg-[#BEE9E8]"
                onClick={() => { setEditing(a.id); setElementId(String(a.element_module_id)); }}>
                <Pencil size={14} />
              </button>
              <button type="button" title="Supprimer" className="p-1.5 rounded-lg text-red-400 hover:bg-red-50"
                onClick={() => setToDelete(a.id)}>
                <Trash2 size={14} />
              </button>
            </span>
          )}
        </div>
      ))}

      <div className="flex flex-wrap gap-2">
        <select value={elementId} onChange={(e) => setElementId(e.target.value)} className="form-input flex-1 min-w-48">
          <option value="">— Élément de module —</option>
          {elements.map((el) => (
            <option key={el.id} value={el.id}>{el.nom} ({el.code})</option>
          ))}
        </select>
        <button type="button" className="btn-primary" disabled={!elementId || loading} onClick={handleSave}>
          {editing ? 'Mettre à jour' : 'Affecter'}
        </button>
        {editing && <button type="button" className="btn-secondary" onClick={reset}>Annuler</button>}
      </div>
    </div>
  );
}
