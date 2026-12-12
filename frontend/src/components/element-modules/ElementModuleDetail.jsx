import { BookOpen, Calendar, Clock, FileText, Hash, Layers, Tag } from 'lucide-react';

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
      <div>
        <p className="text-xs text-gray-500 mb-0.5">{label}</p>
        {children}
      </div>
    </div>
  );
}

export default function ElementModuleDetail({ element }) {
  if (!element) return null;

  return (
    <div className="space-y-3">
      <Row icon={Hash} label="Identifiant">
        <p className="text-sm font-medium text-gray-800">#{element.id}</p>
      </Row>

      <Row icon={FileText} label="Nom">
        <p className="text-sm font-medium text-gray-800">{element.nom}</p>
      </Row>

      <Row icon={Tag} label="Code">
        <span className="text-sm font-mono font-bold bg-[#BEE9E8] text-[#1B4965] px-2 py-0.5 rounded">
          {element.code}
        </span>
      </Row>

      <Row icon={Clock} label="Volume horaire">
        <p className="text-sm font-medium text-gray-800">
          {element.volume_horaire ? `${element.volume_horaire} h` : '—'}
        </p>
      </Row>

      <Row icon={Layers} label="Module">
        <p className="text-sm font-medium text-gray-800">
          {element.module?.nom || '—'}
          {element.module?.code && (
            <span className="ml-2 font-mono text-xs text-gray-500">({element.module.code})</span>
          )}
        </p>
      </Row>

      <Row icon={BookOpen} label="Filière">
        <p className="text-sm font-medium text-gray-800">
          {element.module?.filiere?.nom || '—'}
        </p>
      </Row>

      <Row icon={Calendar} label="Date de création">
        <p className="text-sm text-gray-700">{formatDate(element.created_at)}</p>
      </Row>
    </div>
  );
}
