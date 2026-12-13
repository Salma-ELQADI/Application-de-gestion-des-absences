import { useState, useEffect, useCallback } from 'react';
import api from '../services/api';
import { useAuth } from '../contexts/AuthContext';
import { useNotification } from '../contexts/NotificationContext';

const NIVEAUX = [
  { value: 'filiere', label: 'Par filière' },
  { value: 'module', label: 'Par module' },
  { value: 'element', label: 'Par élément de module' },
];

const aujourdhui = new Date();
const pad = (n) => String(n).padStart(2, '0');
const moisCourant = `${aujourdhui.getFullYear()}-${pad(aujourdhui.getMonth() + 1)}`;

// premier et dernier jour d'un mois "YYYY-MM"
const bornesMois = (mois) => {
  const [a, m] = mois.split('-').map(Number);
  const dernier = new Date(a, m, 0).getDate();
  return { debut: `${mois}-01`, fin: `${mois}-${pad(dernier)}` };
};

export default function EtatsPage() {
  const { user } = useAuth();
  const estChef = user?.role === 'chef_departement';
  const { error } = useNotification();

  const [niveau, setNiveau] = useState('filiere');
  const [mois, setMois] = useState(moisCourant);
  const [debut, setDebut] = useState(`${aujourdhui.getFullYear()}-09-01`);
  const [fin, setFin] = useState(aujourdhui.toLocaleDateString('en-CA'));
  const [seuil, setSeuil] = useState(3);
  const [lignes, setLignes] = useState([]);
  const [annee, setAnnee] = useState(aujourdhui.getFullYear());

  const periode = useCallback(
    () => (estChef ? bornesMois(mois) : { debut, fin }),
    [estChef, mois, debut, fin]
  );

  const charger = useCallback(() => {
    api.get('/etats', { params: { niveau, seuil, ...periode() } })
      .then((r) => setLignes(r.data.data))
      .catch((err) => error(err.response?.data?.message || "Impossible de charger l'état."));
  }, [niveau, seuil, periode]);

  useEffect(() => { charger(); }, [charger]);

  const telecharger = async (url, params, nom) => {
    try {
      const r = await api.get(url, { params, responseType: 'blob' });
      const lien = document.createElement('a');
      lien.href = URL.createObjectURL(r.data);
      lien.download = nom;
      lien.click();
      URL.revokeObjectURL(lien.href);
    } catch {
      error('Téléchargement impossible.');
    }
  };

  return (
    <div className="space-y-4">
      <div className="card grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <select value={niveau} onChange={(e) => setNiveau(e.target.value)} className="form-input">
          {NIVEAUX.map((n) => <option key={n.value} value={n.value}>{n.label}</option>)}
        </select>

        {estChef ? (
          <input type="month" value={mois} onChange={(e) => setMois(e.target.value)} className="form-input" />
        ) : (
          <>
            <input type="date" value={debut} onChange={(e) => setDebut(e.target.value)} className="form-input" />
            <input type="date" value={fin} onChange={(e) => setFin(e.target.value)} className="form-input" />
          </>
        )}

        <label className="flex items-center gap-2 text-sm">
          Seuil
          <input type="number" min="1" value={seuil}
            onChange={(e) => setSeuil(Math.max(1, Number(e.target.value) || 1))}
            className="form-input w-20" />
        </label>

        <button className="btn-primary"
          onClick={() => telecharger('/etats/export', { niveau, seuil, ...periode() }, 'etat-absences.csv')}>
          Export CSV
        </button>
      </div>

      {user?.role === 'admin' && (
        <div className="card flex items-center justify-between">
          <span className="text-sm flex items-center gap-2">Backup annuel des absences (fichier CSV), année :<input type="number" min="2000" max="2100" value={annee} onChange={(e) => setAnnee(Number(e.target.value) || aujourdhui.getFullYear())} className="form-input w-24" /></span>
          <button className="btn-primary"
            onClick={() => telecharger('/backup/absences',
              { annee }, 'backup-absences.csv')}>
            Télécharger le backup
          </button>
        </div>
      )}

      <div className="card p-0 overflow-x-auto">
        <table className="w-full">
          <thead>
            <tr>
              <th className="table-header">Libellé</th>
              <th className="table-header">Total</th>
              <th className="table-header">Justifiées</th>
              <th className="table-header">Non justifiées</th>
              <th className="table-header">Étudiants ≥ seuil</th>
            </tr>
          </thead>
          <tbody>
            {lignes.length === 0 && (
              <tr><td className="table-cell" colSpan={5}>Aucune absence sur cette période.</td></tr>
            )}
            {lignes.map((l) => (
              <tr key={l.libelle} className={l.depasse ? 'bg-red-50 text-red-700 font-semibold' : ''}>
                <td className="table-cell">{l.libelle}</td>
                <td className="table-cell">{l.total}</td>
                <td className="table-cell">{l.justifiees}</td>
                <td className="table-cell">{l.non_justifiees}</td>
                <td className="table-cell">{l.etudiants_depassant_seuil}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}