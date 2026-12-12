import { useState, useEffect, useCallback, useRef } from 'react';
import { Plus, Search, Eye, Pencil, Trash2, ListTree, X, Filter } from 'lucide-react';
import { elementModuleService } from '../services/elementModuleService';
import { moduleService } from '../services/moduleService';
import { filiereService } from '../services/filiereService';
import { useNotification } from '../contexts/NotificationContext';
import Modal from '../components/ui/Modal';
import ConfirmDialog from '../components/ui/ConfirmDialog';
import Pagination from '../components/ui/Pagination';
import EmptyState from '../components/ui/EmptyState';
import { PageSpinner } from '../components/ui/Spinner';
import ElementModuleForm from '../components/element-modules/ElementModuleForm';
import ElementModuleDetail from '../components/element-modules/ElementModuleDetail';

export default function ElementModulesPage() {
  const [data, setData]                   = useState({ data: [], meta: null });
  const [loading, setLoading]             = useState(true);
  const [search, setSearch]               = useState('');
  const [filterFiliere, setFilterFiliere] = useState('');
  const [filterModule, setFilterModule]   = useState('');
  const [page, setPage]                   = useState(1);
  const [filieres, setFilieres]           = useState([]);
  const [modules, setModules]             = useState([]);
  const [modal, setModal]                 = useState({ type: null, item: null });
  const [deleteTarget, setDeleteTarget]   = useState(null);
  const [deleteLoading, setDeleteLoading] = useState(false);

  const { error: notifError, success } = useNotification();
  const searchTimeout = useRef(null);

  // Charger les filières pour le filtre
  useEffect(() => {
    filiereService.getList().then(setFilieres).catch(() => {});
  }, []);

  // Les modules proposés dans le filtre dépendent de la filière choisie
  useEffect(() => {
    const params = filterFiliere ? { filiere_id: filterFiliere } : {};
    moduleService.getList(params).then(setModules).catch(() => {});
  }, [filterFiliere]);

  const fetchData = useCallback(async (p = page, s = search, f = filterFiliere, m = filterModule) => {
    setLoading(true);
    try {
      const params = { page: p, per_page: 10 };
      if (s) params.search = s;
      if (f) params.filiere_id = f;
      if (m) params.module_id = m;
      const result = await elementModuleService.getAll(params);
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
      notifError('Impossible de charger les éléments de module.');
    } finally {
      setLoading(false);
    }
  }, [page, search, filterFiliere, filterModule, notifError]);

  useEffect(() => { fetchData(page, search, filterFiliere, filterModule); }, [page]);

  const handleSearchChange = (e) => {
    const val = e.target.value;
    setSearch(val);
    clearTimeout(searchTimeout.current);
    searchTimeout.current = setTimeout(() => {
      setPage(1);
      fetchData(1, val, filterFiliere, filterModule);
    }, 400);
  };

  const handleFiliereChange = (e) => {
    const val = e.target.value;
    setFilterFiliere(val);
    setFilterModule(''); // le module choisi n'appartient peut-être plus à la filière
    setPage(1);
    fetchData(1, search, val, '');
  };

  const handleModuleChange = (e) => {
    const val = e.target.value;
    setFilterModule(val);
    setPage(1);
    fetchData(1, search, filterFiliere, val);
  };

  const clearFilters = () => {
    setSearch('');
    setFilterFiliere('');
    setFilterModule('');
    setPage(1);
    fetchData(1, '', '', '');
  };

  const openCreate = () => setModal({ type: 'create', item: null });
  const openEdit   = (item) => setModal({ type: 'edit', item });
  const openView   = (item) => setModal({ type: 'view', item });
  const closeModal = () => setModal({ type: null, item: null });

  const handleFormSuccess = () => {
    closeModal();
    fetchData(page, search, filterFiliere, filterModule);
  };

  const handleDelete = async () => {
    if (!deleteTarget) return;
    setDeleteLoading(true);
    try {
      await elementModuleService.delete(deleteTarget.id);
      success(`L'élément "${deleteTarget.nom}" a été supprimé.`);
      setDeleteTarget(null);
      fetchData(page, search, filterFiliere, filterModule);
    } catch (err) {
      notifError(err.response?.data?.message || 'Erreur lors de la suppression.');
      setDeleteTarget(null);
    } finally {
      setDeleteLoading(false);
    }
  };

  const hasActiveFilters = search || filterFiliere || filterModule;

  return (
    <div className="space-y-4 animate-fade-in">
      {/* En-tête */}
      <div className="card">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <div className="flex items-center gap-2 mb-1">
              <ListTree size={18} className="text-[#62B6CB]" />
              <h2 className="font-semibold text-[#1B4965]">Gestion des éléments de module</h2>
            </div>
            <p className="text-sm text-gray-500">
              Créez et gérez les éléments rattachés aux modules.
            </p>
          </div>
          <button onClick={openCreate} className="btn-primary shrink-0">
            <Plus size={16} />
            Ajouter un élément
          </button>
        </div>
      </div>

      {/* Tableau */}
      <div className="card p-0 overflow-hidden">
        {/* Filtres */}
        <div className="px-5 py-4 border-b border-gray-100 flex flex-wrap gap-3 items-center">
          {/* Recherche */}
          <div className="relative flex-1 min-w-48">
            <Search size={15} className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
            <input
              type="text"
              value={search}
              onChange={handleSearchChange}
              placeholder="Rechercher un élément…"
              className="form-input pl-9 pr-8 py-2 w-full"
            />
            {search && (
              <button
                onClick={() => { setSearch(''); setPage(1); fetchData(1, '', filterFiliere, filterModule); }}
                className="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
              >
                <X size={14} />
              </button>
            )}
          </div>

          {/* Filtre filière */}
          <div className="relative">
            <Filter size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
            <select
              value={filterFiliere}
              onChange={handleFiliereChange}
              className="form-input pl-8 py-2 pr-8 min-w-48"
            >
              <option value="">Toutes les filières</option>
              {filieres.map((f) => (
                <option key={f.id} value={f.id}>{f.nom}</option>
              ))}
            </select>
          </div>

          {/* Filtre module */}
          <select
            value={filterModule}
            onChange={handleModuleChange}
            className="form-input py-2 pr-8 min-w-48"
          >
            <option value="">Tous les modules</option>
            {modules.map((m) => (
              <option key={m.id} value={m.id}>{m.code} — {m.nom}</option>
            ))}
          </select>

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
            title="Aucun élément de module trouvé"
            description={hasActiveFilters ? 'Aucun résultat pour ces critères.' : 'Créez votre premier élément de module pour commencer.'}
            action={
              !hasActiveFilters && (
                <button onClick={openCreate} className="btn-primary">
                  <Plus size={16} /> Ajouter un élément
                </button>
              )
            }
          />
        ) : (
          <>
            <div className="overflow-x-auto">
              <table className="w-full">
                <thead>
                  <tr>
                    <th className="table-header w-14">ID</th>
                    <th className="table-header">Nom</th>
                    <th className="table-header w-32">Code</th>
                    <th className="table-header w-24 hidden sm:table-cell">Volume</th>
                    <th className="table-header hidden md:table-cell">Module</th>
                    <th className="table-header hidden lg:table-cell">Filière</th>
                    <th className="table-header w-32 text-center">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  {data.data.map((el) => (
                    <tr key={el.id} className="hover:bg-gray-50 transition-colors">
                      <td className="table-cell font-mono text-xs text-gray-500">#{el.id}</td>
                      <td className="table-cell">
                        <span className="font-medium text-gray-800">{el.nom}</span>
                      </td>
                      <td className="table-cell">
                        <span className="font-mono text-xs bg-[#BEE9E8] text-[#1B4965] px-2 py-0.5 rounded font-bold">
                          {el.code}
                        </span>
                      </td>
                      <td className="table-cell hidden sm:table-cell text-sm text-gray-600">
                        {el.volume_horaire ? `${el.volume_horaire} h` : '—'}
                      </td>
                      <td className="table-cell hidden md:table-cell">
                        <span className="text-gray-600 bg-[#CAE9FF] px-2 py-0.5 rounded text-xs">
                          {el.module?.nom || '—'}
                        </span>
                      </td>
                      <td className="table-cell hidden lg:table-cell text-sm text-gray-600">
                        {el.module?.filiere?.nom || '—'}
                      </td>
                      <td className="table-cell">
                        <div className="flex items-center justify-center gap-1">
                          <button
                            onClick={() => openView(el)}
                            title="Consulter"
                            className="p-1.5 rounded-lg text-[#5FA8D3] hover:bg-[#CAE9FF] transition-colors"
                          >
                            <Eye size={15} />
                          </button>
                          <button
                            onClick={() => openEdit(el)}
                            title="Modifier"
                            className="p-1.5 rounded-lg text-[#62B6CB] hover:bg-[#BEE9E8] transition-colors"
                          >
                            <Pencil size={15} />
                          </button>
                          <button
                            onClick={() => setDeleteTarget(el)}
                            title="Supprimer"
                            className="p-1.5 rounded-lg text-red-400 hover:bg-red-50 transition-colors"
                          >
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
                onPageChange={(p) => { setPage(p); fetchData(p, search, filterFiliere, filterModule); }}
              />
            </div>
          </>
        )}
      </div>

      {/* Modal Création */}
      <Modal isOpen={modal.type === 'create'} onClose={closeModal} title="Ajouter un élément de module">
        <ElementModuleForm onSuccess={handleFormSuccess} onCancel={closeModal} />
      </Modal>

      {/* Modal Modification */}
      <Modal isOpen={modal.type === 'edit'} onClose={closeModal} title="Modifier l'élément de module">
        <ElementModuleForm element={modal.item} onSuccess={handleFormSuccess} onCancel={closeModal} />
      </Modal>

      {/* Modal Consultation */}
      <Modal isOpen={modal.type === 'view'} onClose={closeModal} title="Détails de l'élément de module">
        <ElementModuleDetail element={modal.item} />
        <div className="flex justify-end mt-4">
          <button onClick={closeModal} className="btn-secondary">Fermer</button>
        </div>
      </Modal>

      {/* Confirmation suppression */}
      <ConfirmDialog
        isOpen={!!deleteTarget}
        onClose={() => setDeleteTarget(null)}
        onConfirm={handleDelete}
        loading={deleteLoading}
        title="Supprimer l'élément de module"
        message={`Êtes-vous sûr de vouloir supprimer l'élément "${deleteTarget?.nom}" (${deleteTarget?.code}) ? Cette action est irréversible.`}
        confirmLabel="Supprimer"
      />
    </div>
  );
}
