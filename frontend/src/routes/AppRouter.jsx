import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom';
import { AuthProvider } from '../contexts/AuthContext';
import { NotificationProvider } from '../contexts/NotificationContext';
import AppLayout from '../components/layout/AppLayout';
import LoginPage from '../pages/LoginPage';
import DashboardPage from '../pages/DashboardPage';
import DepartementsPage from '../pages/DepartementsPage';
import FilieresPage from '../pages/FilieresPage';
import ModulesPage from '../pages/ModulesPage';
import ElementModulesPage from '../pages/ElementModulesPage';
import EnseignantsPage from '../pages/EnseignantsPage';
import EtudiantsPage from '../pages/EtudiantsPage';
import GroupesPage from '../pages/GroupesPage';
import AbsencesPage from '../pages/AbsencesPage';
import EtatsPage from '../pages/EtatsPage';

export default function AppRouter() {
  return (
    <BrowserRouter>
      <NotificationProvider>
        <AuthProvider>
          <Routes>
            {/* Page publique */}
            <Route path="/login" element={<LoginPage />} />

            {/* Pages protégées */}
            <Route element={<AppLayout />}>
              <Route path="/dashboard" element={<DashboardPage />} />
              <Route path="/departements" element={<DepartementsPage />} />
              <Route path="/filieres" element={<FilieresPage />} />
              <Route path="/modules" element={<ModulesPage />} />
              <Route path="/element-modules" element={<ElementModulesPage />} />
              <Route path="/enseignants" element={<EnseignantsPage />} />
              <Route path="/etudiants" element={<EtudiantsPage />} />
              <Route path="/groupes" element={<GroupesPage />} />
              <Route path="/absences" element={<AbsencesPage />} />
              <Route path="/etats" element={<EtatsPage />} />
            </Route>

            {/* Redirection par défaut */}
            <Route path="/" element={<Navigate to="/dashboard" replace />} />
            <Route path="*" element={<Navigate to="/dashboard" replace />} />
          </Routes>
        </AuthProvider>
      </NotificationProvider>
    </BrowserRouter>
  );
}
