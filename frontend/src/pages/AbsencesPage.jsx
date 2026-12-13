import { useState, useEffect, useCallback } from 'react';
import { Trash2 } from 'lucide-react';
import api from '../services/api';
import { useNotification } from '../contexts/NotificationContext';

const SEANCES = ['08:30-10:30', '10:45-12:45', '14:00-16:00', '16:15-18:15'];

export default function AbsencesPage() {
  const [elements, setElements] = useState([]);
  const [affectations, setAffectations] = useState([]);
  const [enseignants, setEnseignants] = useState([]);
  const [groupes, setGroupes] = useState([]);
  const [etudiants, setEtudiants] = useState([]);
  const [absences, setAbsences] = useState([]);
  const [coches, setCoches] = useState([]);
  const [form, setForm] = useState({
    element: '', enseignant: '', groupe: '',
    date: new Date().toLocaleDateString('en-CA'), seance: SEANCES[0],
  });
  const { success, error } = useNotification();

  useEffect(() => {
    const params = { per_page: 1000 };
    Promise.all([
      api.get('/element-modules', { params }),
      api.get('/affectations', { params }),
      api.get('/enseignants-list'),
    ]).then(([el, af, en]) => {
      setElements(el.data.data);
      setAffectations(af.data.data);
      setEnseignants(en.data.data);
    }).catch(() => error('Impossible de charger les données.'));
  }, []);

  const element = elements.find((e) => String(e.id) === form.element);
  const filiereId = element?.module?.filiere_id;

  useEffect(() => {
    setGroupes([]);
    if (!filiereId) return;
    api.get('/groupes', { params: { filiere_id: filiereId, per_page: 100 } })
      .then((r) => setGroupes(r.data.data))
      .catch(() => error('Impossible de charger les groupes.'));
  }, [filiereId]);

  useEffect(() => {
    setEtudiants([]);
    setCoches([]);
    if (!form.groupe) return;
    api.get(`/groupes/${form.groupe}`)
      .then((r) => setEtudiants(r.data.data.etudiants))
      .catch(() => error('Impossible de charger les étudiants.'));
  }, [form.groupe]);

  const charger = useCallback(() => {
    if (!form.element) return setAbsences([]);
    api.get('/absences', { params: { element_module_id: form.element, per_page: 100 } })
      .then((r) => setAbsences(r.data.data))
      .catch(() => error('Impossible de charger les absences.'));
  }, [form.element]);

  useEffect(() => { charger(); }, [charger]);

  const changer = (champ) => (e) => {
    const valeur = e.target.value;
    setForm((f) => ({
      ...f,
      [champ]: valeur,
      ...(champ === 'element' ? { enseignant: '', groupe: '' } : {}),
    }));
  };

  const cocher = (id) =>
    setCoches((c) => (c.includes(id) ? c.filter((x) => x !== id) : [...c, id]));

  const agir = async (action, message) => {
    try {
      await action();
      success(message);
      charger();
      return true;
    } catch (err) {
      error(err.response?.data?.message || "Erreur lors de l'opération.");
      return false;
    }
  };

  const enregistrer = async () => {
    const ok = await agir(() => api.post('/absences', {
      element_module_id: form.element,
      enseignant_id: form.enseignant,
      date: form.date,
      seance: form.seance,
      etudiant_ids: coches,
    }), 'Absences enregistrées.');
    if (ok) setCoches([]);
  };

  const profs = enseignants.filter((p) =>
    affectations.some((a) => a.enseignant_id === p.id && String(a.element_module_id) === form.element));

  return (
    <div className="space-y-4">
      <div className="card grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <select value={form.element} onChange={changer('element')} className="form-input">
          <option value="">Élément de module</option>
          {elements.map((e) => <option key={e.id} value={e.id}>{e.nom}</option>)}
        </select>
        <select value={form.enseignant} onChange={changer('enseignant')} className="form-input">
          <option value="">Enseignant</option>
          {profs.map((p) => <option key={p.id} value={p.id}>{p.nom} {p.prenom}</option>)}
        </select>
        <select value={form.groupe} onChange={changer('groupe')} className="form-input">
          <option value="">Groupe</option>
          {groupes.map((g) => <option key={g.id} value={g.id}>{g.nom} ({g.type})</option>)}
        </select>
        <input type="date" value={form.date} onChange={changer('date')} className="form-input" />
        <select value={form.seance} onChange={changer('seance')} className="form-input">
          {SEANCES.map((s) => <option key={s}>{s}</option>)}
        </select>
      </div>

      {etudiants.length > 0 && (
        <div className="card space-y-2">
          <h2 className="font-semibold text-[#1B4965]">Cochez les étudiants absents</h2>
          {etudiants.map((et) => (
            <label key={et.id} className="flex items-center gap-2 text-sm">
              <input type="checkbox" checked={coches.includes(et.id)} onChange={() => cocher(et.id)} />
              {et.nom} {et.prenom} ({et.cne})
            </label>
          ))}
          <button onClick={enregistrer} disabled={!form.enseignant || coches.length === 0}
            className="btn-primary disabled:opacity-50">
            Enregistrer ({coches.length})
          </button>
        </div>
      )}

      <div className="card p-0 overflow-x-auto">
        <table className="w-full">
          <thead>
            <tr>
              <th className="table-header">Étudiant</th>
              <th className="table-header">Date</th>
              <th className="table-header">Séance</th>
              <th className="table-header">Justifiée</th>
              <th className="table-header">Actions</th>
            </tr>
          </thead>
          <tbody>
            {absences.map((a) => (
              <tr key={a.id}>
                <td className="table-cell">{a.etudiant?.nom} {a.etudiant?.prenom}</td>
                <td className="table-cell">{a.date}</td>
                <td className="table-cell">{a.seance}</td>
                <td className="table-cell">
                  <input type="checkbox" checked={a.justifiee}
                    onChange={() => agir(() => api.put(`/absences/${a.id}`, { justifiee: !a.justifiee }), 'Absence modifiée.')} />
                </td>
                <td className="table-cell">
                  <button title="Supprimer" className="text-red-500"
                    onClick={() => window.confirm('Supprimer cette absence ?') &&
                      agir(() => api.delete(`/absences/${a.id}`), 'Absence supprimée.')}>
                    <Trash2 size={15} />
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}