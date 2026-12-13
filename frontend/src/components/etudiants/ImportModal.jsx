import { useState, useRef } from 'react';
import { Upload, FileSpreadsheet, CheckCircle2, AlertTriangle, Download } from 'lucide-react';
import { etudiantService } from '../../services/etudiantService';
import { useNotification } from '../../contexts/NotificationContext';

export default function ImportModal({ onClose }) {
  const [file, setFile] = useState(null);
  const [loading, setLoading] = useState(false);
  const [result, setResult] = useState(null);   // { imported, errors, message }
  const [fileError, setFileError] = useState('');
  const inputRef = useRef(null);
  const { error: notifError } = useNotification();

  const handleFile = (e) => {
    setFile(e.target.files[0] || null);
    setFileError('');
    setResult(null);
  };

  // Génère un fichier CSV modèle (colonnes attendues + 1 exemple)
  const downloadTemplate = () => {
    const csv = 'cne,nom,prenom,email,filiere_code\nR123456789,Alami,Sara,s.alami@ecole.ma,CODE_FILIERE\n';
    const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8;' }));
    const a = document.createElement('a');
    a.href = url;
    a.download = 'modele_etudiants.csv';
    a.click();
    URL.revokeObjectURL(url);
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!file) { setFileError('Veuillez choisir un fichier.'); return; }

    setLoading(true);
    try {
      const res = await etudiantService.import(file);
      setResult(res);                      // affiche le rapport (importés + lignes en erreur)
    } catch (err) {
      const data = err.response?.data;
      if (data?.errors?.file) setFileError(data.errors.file[0]);
      else notifError(data?.message || 'Erreur lors de l\'import.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="space-y-4">
      {/* Consignes */}
      <div className="p-3 bg-[#CAE9FF]/40 rounded-lg text-sm text-[#1B4965]">
        <p className="font-medium mb-1">Format du fichier (xlsx, xls ou csv, 5 Mo max)</p>
        <p className="text-xs">
          1ère ligne = en-têtes : <b>cne, nom, prenom, email, filiere_code</b> (l'email est facultatif).
          Le département est rattaché automatiquement selon la filière.
        </p>
        <button type="button" onClick={downloadTemplate}
          className="mt-2 inline-flex items-center gap-1 text-xs text-[#5FA8D3] hover:underline">
          <Download size={13} /> Télécharger un modèle
        </button>
      </div>

      <form onSubmit={handleSubmit} className="space-y-3">
        <div>
          <input ref={inputRef} type="file" accept=".xlsx,.xls,.csv" onChange={handleFile} className="hidden" />
          <button type="button" onClick={() => inputRef.current?.click()}
            className="w-full border-2 border-dashed border-[#5FA8D3]/50 rounded-lg p-5 text-center
                       hover:bg-[#CAE9FF]/30 transition-colors">
            <FileSpreadsheet size={26} className="mx-auto text-[#5FA8D3] mb-1" />
            <p className="text-sm text-gray-700">{file ? file.name : 'Cliquez pour choisir un fichier'}</p>
          </button>
          {fileError && <p className="form-error">{fileError}</p>}
        </div>

        <div className="flex justify-end gap-3">
          <button type="button" onClick={onClose} className="btn-secondary" disabled={loading}>
            {result ? 'Fermer' : 'Annuler'}
          </button>
          <button type="submit" className="btn-primary" disabled={loading || !file}>
            {loading ? (
              <span className="flex items-center gap-2">
                <span className="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" />
                Import…
              </span>
            ) : (<><Upload size={16} /> Importer</>)}
          </button>
        </div>
      </form>

      {/* Rapport d'import */}
      {result && (
        <div className="space-y-3">
          <div className="flex items-center gap-2 p-3 bg-green-50 text-green-700 rounded-lg text-sm">
            <CheckCircle2 size={16} /> {result.message}
          </div>

          {result.errors?.length > 0 && (
            <div className="border border-amber-200 rounded-lg overflow-hidden">
              <div className="flex items-center gap-2 px-3 py-2 bg-amber-50 text-amber-700 text-sm font-medium">
                <AlertTriangle size={15} /> {result.errors.length} ligne(s) en erreur
              </div>
              <div className="max-h-52 overflow-y-auto">
                <table className="w-full">
                  <thead>
                    <tr>
                      <th className="table-header w-20">Ligne</th>
                      <th className="table-header">Erreur</th>
                    </tr>
                  </thead>
                  <tbody>
                    {result.errors.map((er, i) => (
                      <tr key={i}>
                        <td className="table-cell font-mono text-xs">{er.ligne}</td>
                        <td className="table-cell text-sm text-gray-700">{er.erreur}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>
          )}
        </div>
      )}
    </div>
  );
}
