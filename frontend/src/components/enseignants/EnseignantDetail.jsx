import { Building2, Calendar, Hash, Mail, Phone, User } from 'lucide-react';
import AffectationsSection from './AffectationsSection';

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

export default function EnseignantDetail({ enseignant }) {
  if (!enseignant) return null;

  return (
    <div className="space-y-3 max-h-[65vh] overflow-y-auto">
      <Row icon={Hash} label="Identifiant">
        <p className="text-sm font-medium text-gray-800">#{enseignant.id}</p>
      </Row>

      <Row icon={User} label="Nom complet">
        <p className="text-sm font-medium text-gray-800">
          {enseignant.prenom} {enseignant.nom}
        </p>
      </Row>

      <Row icon={Mail} label="Email">
        <p className="text-sm text-gray-800 break-all">{enseignant.email}</p>
      </Row>

      <Row icon={Phone} label="Téléphone">
        <p className="text-sm text-gray-800">{enseignant.telephone || '—'}</p>
      </Row>

      <Row icon={Building2} label="Département">
        <p className="text-sm font-medium text-gray-800">
          {enseignant.departement?.nom || '—'}
        </p>
      </Row>

      <Row icon={Calendar} label="Date de création">
        <p className="text-sm text-gray-700">{formatDate(enseignant.created_at)}</p>
      </Row>

      <AffectationsSection key={enseignant.id} enseignantId={enseignant.id} />
    </div>
  );
}
