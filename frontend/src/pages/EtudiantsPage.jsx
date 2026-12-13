import { useState, useEffect, useCallback, useRef } from 'react';
import { Plus, Search, Eye, Pencil, Trash2, UserCheck, X, Filter, Upload } from 'lucide-react';
import { etudiantService } from '../services/etudiantService';
import { filiereService } from '../services/filiereService';
import { useNotification } from '../contexts/NotificationContext';
import Modal from '../components/ui/Modal';
import ConfirmDialog from '../components/ui/ConfirmDialog';
import Pagination from '../components/ui/Pagination';
import EmptyState from '../components/ui/EmptyState';
import { PageSpinner } from '../components/ui/Spinner';
import EtudiantForm from '../components/etudiants/EtudiantForm';
import EtudiantDetail from '../components/etudiants/EtudiantDetail';
import ImportModal from '../components/etudiants/ImportModal';

export default function EtudiantsPage() {
  const [data, setData]                   = useState({ data: [], meta: null });
  const [loading, setLoading]             = useState(true);
  const [search, setSearch]               = useState('');
  const [filterFiliere, setFilterFiliere] = useState('');
  const [page, setPage]                   = useState(1);
  const [filieres, setFilieres]           = useState([]);
  const [modal, setModal]                 = useState({ type: null, item: null });
  const [deleteTarget, setDeleteTarget]   = useState(null);
  const [deleteLoading, setDeleteLoading] = useState(false);

  const { error: notifError, success } = useNotification();
  const searchTimeout = useRef(null);

  // Filières pour le filtre
  useEffect(() => {
    filiereService.getList().then(setFilieres).catch(() => {});
  }, []);

  const fetchData = useCallback(async (p = page, s = search, f = filterFiliere) => {
    setLoading(true);
    try {
      const params = { page: p, per_page: 10 };
      if (s) params.search = s;
      if (f) params.filiere_id = f;
      const result = await etudiantService.getAll(params);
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
      notifError('Impossible de charger les étudiants.');
    } finally {
      setLoading(false);
    }
  }, [page, search, filterFiliere, notifError]);

  useEffect(() => { fetchData(page, search, filterFiliere); }, [page]);

  // Recherche avec délai (évite un appel à chaque lettre)
  const handleSearchChange = (e) => {
    const val = e.target.value;
    setSearch(val);
    clearTimeout(searchTimeout.current);
    searchTimeout.current = setTimeout(() => {
      setPage(1);
      fetchData(1, val, filterFiliere);
    }, 400);
  };

  const handleFiliereChange = (e) => {
    const val = e.target.value;
    setFilterFiliere(val);
    setPage(1);
    fetchData(1, search, val);
  };

  const clearFilters = () => {
    setSearch('');
    setFilterFiliere('');
    setPage(1);
    fetchData(1, '', '');
  };

  const openCreate = () => setModal({ type: 'create', item: null });
  const openEdit   = (item) => setModal({ type: 'edit', item });
  const openView   = (item) => setModal({ type: 'view', item });
  const openImport = () => setModal({ type: 'import', item: null });
  const closeModal = () => setModal({ type: null, item: null });

  const handleFormSuccess = () => {
    closeModal();
    fetchData(page, search, filterFiliere);
  };

  // À la fermeture de l'import, on recharge la liste
  const handleImportClose = () => {
    closeModal();
    setPage(1);
    fetchData(1, search, filterFiliere);
  };

  const handleDelete = async () => {
    if (!deleteTarget) return;
    setDeleteLoading(true);
    try {
      await etudiantService.delete(deleteTarget.id);
      success(`L'étudiant "${deleteTarget.prenom} ${deleteTarget.nom}" a été supprimé.`);
      setDeleteTarget(null);
      fetchData(page, search, filterFiliere);
    } catch (err) {
      notifError(err.response?.data?.message || 'Erreur lors de la suppression.');
      setDeleteTarget(null);
    } finally {
      setDeleteLoading(false);
    }
  };

  const hasActiveFilters = search || filterFiliere;

  return (
    <div className="space-y-4 animate-fade-in">
      {/* En-tête */}
      <div className="card">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <div className="flex items-center gap-2 mb-1">
              <UserCheck size={18} className="text-[#62B6CB]" />
              <h2 className="font-semibold text-[#1B4965]">Gestion des étudiants</h2>
            </div>
            <p className="text-sm text-gray-500">
              Gérez les étudiants ou importez-les en masse depuis un fichier Excel.
            </p>
          </div>
          <div className="flex gap-2 shrink-0">
            <button onClick={openImport} className="btn-secondary">
              <Upload size={16} /> Importer Excel
            </button>
            <button onClick={openCreate} className="btn-primary">
              <Plus size={16} /> Ajouter un étudiant
            </button>
          </div>
        </div>
      </div>

      {/* Tableau */}
      <div className="card p-0 overflow-hidden">
        <div className="px-5 py-4 border-b border-gray-100 flex flex-wrap gap-3 items-center">
          <div className="relative flex-1 min-w-48">
            <Search size={15} className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
            <input
              type="text"
              value={search}
              onChange={handleSearchChange}
              placeholder="Rechercher (nom, prénom, CNE, email)…"
              className="form-input pl-9 pr-8 py-2 w-full"
            />
            {search && (
              <button
                onClick={() => { setSearch(''); setPage(1); fetchData(1, '', filterFiliere); }}
                className="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
              >
                <X size={14} />
              </button>
            )}
          </div>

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
            title="Aucun étudiant trouvé"
            description={hasActiveFilters ? 'Aucun résultat pour ces critères.' : 'Ajoutez un étudiant ou importez un fichier Excel.'}
            action={
              !hasActiveFilters && (
                <button onClick={openImport} className="btn-primary">
                  <Upload size={16} /> Importer Excel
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
                    <th className="table-header">CNE</th>
                    <th className="table-header">Nom</th>
                    <th className="table-header hidden sm:table-cell">Prénom</th>
                    <th className="table-header hidden md:table-cell">Email</th>
                    <th className="table-header hidden lg:table-cell">Filière</th>
                    <th className="table-header hidden xl:table-cell">Département</th>
                    <th className="table-header w-32 text-center">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  {data.data.map((et) => (
                    <tr key={et.id} className="hover:bg-gray-50 transition-colors">
                      <td className="table-cell font-mono text-xs text-gray-500">{et.cne}</td>
                      <td className="table-cell"><span className="font-medium text-gray-800">{et.nom}</span></td>
                      <td className="table-cell hidden sm:table-cell text-sm text-gray-700">{et.prenom}</td>
                      <td className="table-cell hidden md:table-cell text-sm text-gray-600">{et.email || '—'}</td>
                      <td className="table-cell hidden lg:table-cell">
                        <span className="text-gray-600 bg-[#CAE9FF] px-2 py-0.5 rounded text-xs">
                          {et.filiere?.code || et.filiere?.nom || '—'}
                        </span>
                      </td>
                      <td className="table-cell hidden xl:table-cell text-sm text-gray-600">
                        {et.departement?.nom || '—'}
                      </td>
                      <td className="table-cell">
                        <div className="flex items-center justify-center gap-1">
                          <button onClick={() => openView(et)} title="Consulter"
                            className="p-1.5 rounded-lg text-[#5FA8D3] hover:bg-[#CAE9FF] transition-colors">
                            <Eye size={15} />
                          </button>
                          <button onClick={() => openEdit(et)} title="Modifier"
                            className="p-1.5 rounded-lg text-[#62B6CB] hover:bg-[#BEE9E8] transition-colors">
                            <Pencil size={15} />
                          </button>
                          <button onClick={() => setDeleteTarget(et)} title="Supprimer"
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
                onPageChange={(p) => { setPage(p); fetchData(p, search, filterFiliere); }}
              />
            </div>
          </>
        )}
      </div>

      <Modal isOpen={modal.type === 'create'} onClose={closeModal} title="Ajouter un étudiant">
        <EtudiantForm onSuccess={handleFormSuccess} onCancel={closeModal} />
      </Modal>

      <Modal isOpen={modal.type === 'edit'} onClose={closeModal} title="Modifier l'étudiant">
        <EtudiantForm etudiant={modal.item} onSuccess={handleFormSuccess} onCancel={closeModal} />
      </Modal>

      <Modal isOpen={modal.type === 'view'} onClose={closeModal} title="Détails de l'étudiant">
        <EtudiantDetail etudiant={modal.item} />
        <div className="flex justify-end mt-4">
          <button onClick={closeModal} className="btn-secondary">Fermer</button>
        </div>
      </Modal>

      <Modal isOpen={modal.type === 'import'} onClose={handleImportClose} title="Importer des étudiants (Excel)">
        <ImportModal onClose={handleImportClose} />
      </Modal>

      <ConfirmDialog
        isOpen={!!deleteTarget}
        onClose={() => setDeleteTarget(null)}
        onConfirm={handleDelete}
        loading={deleteLoading}
        title="Supprimer l'étudiant"
        message={`Êtes-vous sûr de vouloir supprimer l'étudiant "${deleteTarget?.prenom} ${deleteTarget?.nom}" ? Cette action est irréversible.`}
        confirmLabel="Supprimer"
      />
    </div>
  );
}
