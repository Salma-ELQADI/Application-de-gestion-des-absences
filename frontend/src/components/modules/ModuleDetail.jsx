import { useState, useEffect } from 'react';
import { BookOpen, Calendar, FileText, Hash, Layers, Tag } from 'lucide-react';
import { moduleService } from '../../services/moduleService';

function formatDate(dateStr) {
  if (!dateStr) return '—';
  return new Date(dateStr).toLocaleDateString('fr-FR', {
    day: '2-digit', month: 'long', year: 'numeric',
    hour: '2-digit', minute: '2-digit',
  });
}

function Row({ icon: Icon, label, children }) {
  return (
    <div className="flex items-start gap-3 p-3 bg-gray-50 rounded-lg">
      <Icon size={16} className="text-[#5FA8D3] mt-0.5 shrink-0" />
      <div className="min-w-0">
        <p className="text-xs text-gray-500 mb-0.5">{label}</p>
        {children}
      </div>
    </div>
  );
}

export default function ModuleDetail({ module }) {
  const [elements, setElements] = useState([]);
  const [loadingElements, setLoadingElements] = useState(false);

  // Charge les éléments du module (la liste paginée ne les contient pas)
  useEffect(() => {
    if (!module) return;
    setLoadingElements(true);
    moduleService.getById(module.id)
      .then((m) => setElements(m.elements || []))
      .catch(() => setElements([]))
      .finally(() => setLoadingElements(false));
  }, [module]);

  if (!module) return null;

  return (
    <div className="space-y-3">
      <Row icon={Hash} label="Identifiant">
        <p className="text-sm font-medium text-gray-800">#{module.id}</p>
      </Row>

      <Row icon={FileText} label="Nom">
        <p className="text-sm font-medium text-gray-800">{module.nom}</p>
      </Row>

      <Row icon={Tag} label="Code">
        <span className="text-sm font-mono font-bold bg-[#BEE9E8] text-[#1B4965] px-2 py-0.5 rounded">
          {module.code}
        </span>
      </Row>

      <Row icon={Layers} label="Semestre">
        <p className="text-sm font-medium text-gray-800">Semestre {module.semestre}</p>
      </Row>

      <Row icon={BookOpen} label="Filière">
        <p className="text-sm font-medium text-gray-800">
          {module.filiere?.nom || '—'}
          {module.filiere?.code && (
            <span className="ml-2 font-mono text-xs text-gray-500">({module.filiere.code})</span>
          )}
        </p>
      </Row>

      <Row icon={Layers} label={`Éléments de module (${elements.length})`}>
        {loadingElements ? (
          <p className="text-xs text-gray-400">Chargement…</p>
        ) : elements.length === 0 ? (
          <p className="text-sm text-gray-500">Aucun élément rattaché à ce module.</p>
        ) : (
          <ul className="space-y-1 mt-1">
            {elements.map((el) => (
              <li key={el.id} className="text-sm text-gray-700 flex items-center gap-2">
                <span className="font-mono text-xs bg-[#CAE9FF] text-[#1B4965] px-1.5 py-0.5 rounded">
                  {el.code}
                </span>
                <span>{el.nom}</span>
                {el.volume_horaire && (
                  <span className="text-xs text-gray-400">· {el.volume_horaire} h</span>
                )}
              </li>
            ))}
          </ul>
        )}
      </Row>

      <Row icon={Calendar} label="Date de création">
        <p className="text-sm text-gray-700">{formatDate(module.created_at)}</p>
      </Row>
    </div>
  );
}
