import { useState, useEffect, useCallback } from 'react';
import { UserMinus, UserPlus } from 'lucide-react';
import { groupeService } from '../../services/groupeService';
import { etudiantService } from '../../services/etudiantService';
import { useNotification } from '../../contexts/NotificationContext';
import { PageSpinner } from '../ui/Spinner';

export default function GroupeEtudiants({ groupe, onChanged }) {
  const [membres, setMembres] = useState([]);         // étudiants déjà dans le groupe
  const [disponibles, setDisponibles] = useState([]); // étudiants de la filière hors groupe
  const [selection, setSelection] = useState([]);     // ids cochés
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const { success, error: notifError } = useNotification();

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const [g, liste] = await Promise.all([
        groupeService.getById(groupe.id),
        etudiantService.getAll({ filiere_id: groupe.filiere_id, per_page: 500 }),
      ]);
      const ids = new Set(g.etudiants.map((e) => e.id));
      setMembres(g.etudiants);
      setDisponibles(liste.data.filter((e) => !ids.has(e.id)));
      setSelection([]);
    } catch {
      notifError('Impossible de charger les étudiants du groupe.');
    } finally {
      setLoading(false);
    }
  }, [groupe.id, groupe.filiere_id]);

  useEffect(() => { load(); }, [load]);

  const toggle = (id) =>
    setSelection((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]));

  const affecter = async () => {
    if (selection.length === 0) return;
    setSaving(true);
    try {
      const res = await groupeService.affecter(groupe.id, selection);
      success(res.message);
      await load();
      onChanged();
    } catch (err) {
      notifError(err.response?.data?.message || 'Erreur lors de l\'affectation.');
    } finally {
      setSaving(false);
    }
  };

  const retirer = async (etudiant) => {
    try {
      await groupeService.retirer(groupe.id, etudiant.id);
      success(`${etudiant.prenom} ${etudiant.nom} a été retiré du groupe.`);
      await load();
      onChanged();
    } catch (err) {
      notifError(err.response?.data?.message || 'Erreur lors du retrait.');
    }
  };

  if (loading) return <div className="py-6"><PageSpinner /></div>;

  return (
    <div className="space-y-4 max-h-[65vh] overflow-y-auto">
      {/* Membres */}
      <div>
        <h3 className="text-sm font-semibold text-[#1B4965] mb-2">
          Étudiants du groupe ({membres.length})
        </h3>
        {membres.length === 0 ? (
          <p className="text-sm text-gray-400">Aucun étudiant dans ce groupe.</p>
        ) : (
          <ul className="divide-y divide-gray-100 border border-gray-100 rounded-lg">
            {membres.map((e) => (
              <li key={e.id} className="flex items-center justify-between px-3 py-2">
                <span className="text-sm text-gray-700">
                  {e.nom} {e.prenom} <span className="text-xs text-gray-400 font-mono ml-1">{e.cne}</span>
                </span>
                <button onClick={() => retirer(e)} title="Retirer du groupe"
                  className="p-1.5 rounded-lg text-red-400 hover:bg-red-50 transition-colors">
                  <UserMinus size={15} />
                </button>
              </li>
            ))}
          </ul>
        )}
      </div>

      {/* Ajout */}
      <div>
        <h3 className="text-sm font-semibold text-[#1B4965] mb-1">Ajouter des étudiants</h3>
        <p className="text-xs text-gray-400 mb-2">
          Un étudiant déjà dans un autre groupe {groupe.type} de cette filière sera déplacé ici.
        </p>
        {disponibles.length === 0 ? (
          <p className="text-sm text-gray-400">Aucun autre étudiant dans cette filière.</p>
        ) : (
          <>
            <ul className="max-h-48 overflow-y-auto divide-y divide-gray-100 border border-gray-100 rounded-lg">
              {disponibles.map((e) => (
                <li key={e.id}>
                  <label className="flex items-center gap-3 px-3 py-2 cursor-pointer hover:bg-gray-50">
                    <input type="checkbox" checked={selection.includes(e.id)} onChange={() => toggle(e.id)} />
                    <span className="text-sm text-gray-700">
                      {e.nom} {e.prenom} <span className="text-xs text-gray-400 font-mono ml-1">{e.cne}</span>
                    </span>
                  </label>
                </li>
              ))}
            </ul>
            <div className="flex justify-end mt-3">
              <button onClick={affecter} disabled={saving || selection.length === 0} className="btn-primary">
                <UserPlus size={16} /> Affecter ({selection.length})
              </button>
            </div>
          </>
        )}
      </div>
    </div>
  );
}
