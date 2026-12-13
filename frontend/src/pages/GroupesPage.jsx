import { useState, useEffect, useCallback, useRef } from 'react';
import { Plus, Search, Pencil, Trash2, Boxes, X, Filter, Users, Shuffle } from 'lucide-react';
import { groupeService } from '../services/groupeService';
import { filiereService } from '../services/filiereService';
import { useNotification } from '../contexts/NotificationContext';
import Modal from '../components/ui/Modal';
import ConfirmDialog from '../components/ui/ConfirmDialog';
import Pagination from '../components/ui/Pagination';
import EmptyState from '../components/ui/EmptyState';
import { PageSpinner } from '../components/ui/Spinner';
import GroupeForm from '../components/groupes/GroupeForm';
import GroupeEtudiants from '../components/groupes/GroupeEtudiants';
import RepartirForm from '../components/groupes/RepartirForm';

export default function GroupesPage() {
  const [data, setData]                   = useState({ data: [], meta: null });
  const [loading, setLoading]             = useState(true);
  const [search, setSearch]               = useState('');
  const [filterType, setFilterType]       = useState('');
  const [filterFiliere, setFilterFiliere] = useState('');
  const [page, setPage]                   = useState(1);
  const [filieres, setFilieres]           = useState([]);
  const [modal, setModal]                 = useState({ type: null, item: null });
  const [deleteTarget, setDeleteTarget]   = useState(null);
  const [deleteLoading, setDeleteLoading] = useState(false);

  const { error: notifError, success } = useNotification();
  const searchTimeout = useRef(null);

  useEffect(() => {
    filiereService.getList().then(setFilieres).catch(() => {});
  }, []);

  const fetchData = useCallback(async (p = page, s = search, t = filterType, f = filterFiliere) => {
    setLoading(true);
    try {
      const params = { page: p, per_page: 10 };
      if (s) params.search = s;
      if (t) params.type = t;
      if (f) params.filiere_id = f;
      const result = await groupeService.getAll(params);
      setData({
        data: result.data,
        meta: {
          current_page: result.current_page,
          last_page: result.last_page,
          from: result.from,
          to: result.to,
          total: result.total,
        },
      });
    } catch {
      notifError('Impossible de charger les groupes.');
    } finally {
      setLoading(false);
    }
  }, [page, search, filterType, filterFiliere, notifError]);

  useEffect(() => { fetchData(page, search, filterType, filterFiliere); }, [page]);

  const handleSearchChange = (e) => {
    const val = e.target.value;
    setSearch(val);
    clearTimeout(searchTimeout.current);
    searchTimeout.current = setTimeout(() => {
      setPage(1);
      fetchData(1, val, filterType, filterFiliere);
    }, 400);
  };

  const handleTypeChange = (e) => {
    setFilterType(e.target.value);
    setPage(1);
    fetchData(1, search, e.target.value, filterFiliere);
  };

  const handleFiliereChange = (e) => {
    setFilterFiliere(e.target.value);
    setPage(1);
    fetchData(1, search, filterType, e.target.value);
  };

  const clearFilters = () => {
    setSearch(''); setFilterType(''); setFilterFiliere('');
    setPage(1);
    fetchData(1, '', '', '');
  };

  const openCreate   = () => setModal({ type: 'create', item: null });
  const openEdit     = (item) => setModal({ type: 'edit', item });
  const openMembres  = (item) => setModal({ type: 'membres', item });
  const openRepartir = () => setModal({ type: 'repartir', item: null });
  const closeModal   = () => setModal({ type: null, item: null });
  const refresh      = () => fetchData(page, search, filterType, filterFiliere);

  const handleFormSuccess = () => { closeModal(); refresh(); };

  const handleDelete = async () => {
    if (!deleteTarget) return;
    setDeleteLoading(true);
    try {
      await groupeService.delete(deleteTarget.id);
      success(`Le groupe "${deleteTarget.nom}" a été supprimé.`);
      setDeleteTarget(null);
      refresh();
    } catch (err) {
      notifError(err.response?.data?.message || 'Erreur lors de la suppression.');
      setDeleteTarget(null);
    } finally {
      setDeleteLoading(false);
    }
  };

  const hasActiveFilters = search || filterType || filterFiliere;

  return (
    <div className="space-y-4 animate-fade-in">
      {/* En-tête */}
      <div className="card">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <div className="flex items-center gap-2 mb-1">
              <Boxes size={18} className="text-[#62B6CB]" />
              <h2 className="font-semibold text-[#1B4965]">Groupes TD / TP</h2>
            </div>
            <p className="text-sm text-gray-500">
              Créez les groupes par filière et répartissez-y les étudiants.
            </p>
          </div>
          <div className="flex gap-2 shrink-0">
            <button onClick={openRepartir} className="btn-secondary">
              <Shuffle size={16} /> Répartir automatiquement
            </button>
            <button onClick={openCreate} className="btn-primary">
              <Plus size={16} /> Ajouter un groupe
            </button>
          </div>
        </div>
      </div>

      {/* Tableau */}
      <div className="card p-0 overflow-hidden">
        <div className="px-5 py-4 border-b border-gray-100 flex flex-wrap gap-3 items-center">
          <div className="relative flex-1 min-w-48">
            <Search size={15} className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
            <input type="text" value={search} onChange={handleSearchChange}
              placeholder="Rechercher un groupe…" className="form-input pl-9 pr-8 py-2 w-full" />
            {search && (
              <button onClick={() => { setSearch(''); setPage(1); fetchData(1, '', filterType, filterFiliere); }}
                className="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                <X size={14} />
              </button>
            )}
          </div>

          <select value={filterType} onChange={handleTypeChange} className="form-input py-2 min-w-32">
            <option value="">Tous les types</option>
            <option value="TD">TD</option>
            <option value="TP">TP</option>
          </select>

          <div className="relative">
            <Filter size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
            <select value={filterFiliere} onChange={handleFiliereChange} className="form-input pl-8 py-2 pr-8 min-w-48">
              <option value="">Toutes les filières</option>
              {filieres.map((f) => (
                <option key={f.id} value={f.id}>{f.code ? `${f.code} — ${f.nom}` : f.nom}</option>
              ))}
            </select>
          </div>

          {hasActiveFilters && (
            <button onClick={clearFilters} className="btn-secondary py-2 text-xs">
              <X size={13} /> Effacer les filtres
            </button>
          )}
        </div>

        {loading ? (
          <div className="py-8"><PageSpinner /></div>
        ) : data.data.length === 0 ? (
          <EmptyState
            title="Aucun groupe trouvé"
            description={hasActiveFilters ? 'Aucun résultat pour ces critères.' : 'Créez votre premier groupe pour commencer.'}
            action={
              !hasActiveFilters && (
                <button onClick={openCreate} className="btn-primary"><Plus size={16} /> Ajouter un groupe</button>
              )
            }
          />
        ) : (
          <>
            <div className="overflow-x-auto">
              <table className="w-full">
                <thead>
                  <tr>
                    <th className="table-header">Groupe</th>
                    <th className="table-header w-24">Type</th>
                    <th className="table-header hidden sm:table-cell">Filière</th>
                    <th className="table-header w-28 text-center">Étudiants</th>
                    <th className="table-header w-36 text-center">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  {data.data.map((g) => (
                    <tr key={g.id} className="hover:bg-gray-50 transition-colors">
                      <td className="table-cell"><span className="font-medium text-gray-800">{g.nom}</span></td>
                      <td className="table-cell">
                        <span className={`px-2 py-0.5 rounded text-xs font-medium text-[#1B4965] ${
                          g.type === 'TD' ? 'bg-[#CAE9FF]' : 'bg-[#BEE9E8]'
                        }`}>{g.type}</span>
                      </td>
                      <td className="table-cell hidden sm:table-cell text-sm text-gray-600">
                        {g.filiere?.code ? `${g.filiere.code} — ${g.filiere.nom}` : g.filiere?.nom || '—'}
                      </td>
                      <td className="table-cell text-center text-sm text-gray-700">{g.etudiants_count}</td>
                      <td className="table-cell">
                        <div className="flex items-center justify-center gap-1">
                          <button onClick={() => openMembres(g)} title="Gérer les étudiants"
                            className="p-1.5 rounded-lg text-[#5FA8D3] hover:bg-[#CAE9FF] transition-colors">
                            <Users size={15} />
                          </button>
                          <button onClick={() => openEdit(g)} title="Modifier"
                            className="p-1.5 rounded-lg text-[#62B6CB] hover:bg-[#BEE9E8] transition-colors">
                            <Pencil size={15} />
                          </button>
                          <button onClick={() => setDeleteTarget(g)} title="Supprimer"
                            className="p-1.5 rounded-lg text-red-400 hover:bg-red-50 transition-colors">
                            <Trash2 size={15} />
                          </button>
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>

            <div className="px-4 border-t border-gray-100">
              <Pagination
                meta={data.meta}
                onPageChange={(p) => { setPage(p); fetchData(p, search, filterType, filterFiliere); }}
              />
            </div>
          </>
        )}
      </div>

      <Modal isOpen={modal.type === 'create'} onClose={closeModal} title="Ajouter un groupe">
        <GroupeForm onSuccess={handleFormSuccess} onCancel={closeModal} />
      </Modal>

      <Modal isOpen={modal.type === 'edit'} onClose={closeModal} title="Modifier le groupe">
        <GroupeForm groupe={modal.item} onSuccess={handleFormSuccess} onCancel={closeModal} />
      </Modal>

      <Modal isOpen={modal.type === 'membres'} onClose={() => { closeModal(); refresh(); }}
        title={`Étudiants du groupe ${modal.item?.nom || ''} (${modal.item?.type || ''})`}>
        {modal.item && <GroupeEtudiants key={modal.item.id} groupe={modal.item} onChanged={refresh} />}
        <div className="flex justify-end mt-4">
          <button onClick={() => { closeModal(); refresh(); }} className="btn-secondary">Fermer</button>
        </div>
      </Modal>

      <Modal isOpen={modal.type === 'repartir'} onClose={closeModal} title="Répartition automatique">
        <RepartirForm onSuccess={handleFormSuccess} onCancel={closeModal} />
      </Modal>

      <ConfirmDialog
        isOpen={!!deleteTarget}
        onClose={() => setDeleteTarget(null)}
        onConfirm={handleDelete}
        loading={deleteLoading}
        title="Supprimer le groupe"
        message={`Êtes-vous sûr de vouloir supprimer le groupe "${deleteTarget?.nom}" ? Les étudiants ne seront pas supprimés, seulement retirés du groupe.`}
        confirmLabel="Supprimer"
      />
    </div>
  );
}
