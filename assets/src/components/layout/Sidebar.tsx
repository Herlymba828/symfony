import * as React from 'react';
import { NavLink, useNavigate } from 'react-router-dom';
import {
  LayoutDashboard,
  Package,
  TrendingUp,
  Ticket,
  Settings,
  LogOut,
  Boxes,
  Activity,
  ShieldCheck,
  Bell,
  Tag
} from 'lucide-react';
import { cn } from '../../lib/utils';
import { PermissionGate } from '../auth/PermissionGate';
import { useAppStore } from '../../store/useAppStore';

const Sidebar = () => {
  const navigate = useNavigate();
  const { logout } = useAppStore();

  const navItems = [
    { icon: LayoutDashboard, label: 'Dashboard', to: '/', minimumRole: 'ROLE_USER' },
    { icon: Package, label: 'Produits', to: '/products', minimumRole: 'ROLE_USER' },
    { icon: Tag, label: 'Catégories', to: '/categories', minimumRole: 'ROLE_USER' },
    { icon: TrendingUp, label: 'Mouvements', to: '/movements', minimumRole: 'ROLE_USER' },
    { icon: Ticket, label: 'Tickets', to: '/tickets', minimumRole: 'ROLE_USER' },
    { icon: Activity, label: 'Activité', to: '/activity', minimumRole: 'ROLE_MANAGER' },
    { icon: ShieldCheck, label: 'Admin Panel', to: '/admin', minimumRole: 'ROLE_ADMIN' },
  ];

  const handleLogout = () => {
    logout();
    navigate('/login');
  };

  return (
    <aside className="fixed left-0 top-0 h-screen w-64 glass border-r border-gray-700/50 z-40">
      <div className="flex flex-col h-full">
        <div className="p-6 border-b border-gray-700/50">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-600 flex items-center justify-center shadow-[0_0_20px_rgba(16,185,129,0.4)]">
              <Boxes className="w-6 h-6 text-white" />
            </div>
            <div>
              <h1 className="text-xl font-bold text-white">Symphony Stock</h1>
              <p className="text-xs text-gray-400">Gestion de stock</p>
            </div>
          </div>
        </div>

        <nav className="flex-1 p-4 space-y-1">
          {navItems.map((item) => (
            <PermissionGate key={item.to} minimumRole={item.minimumRole as any}>
              <NavLink
                to={item.to}
                className={({ isActive }) =>
                  cn(
                    'flex items-center gap-3 px-4 py-3 rounded-lg text-sm font-medium transition-all duration-200',
                    isActive
                      ? 'bg-emerald-600/20 text-emerald-400 border border-emerald-500/30'
                      : 'text-gray-400 hover:bg-gray-800 hover:text-gray-200'
                  )
                }
              >
                <item.icon className="w-5 h-5" />
                <span>{item.label}</span>
              </NavLink>
            </PermissionGate>
          ))}
        </nav>

        <div className="p-4 border-t border-gray-700/50 space-y-1">
          <button className="w-full flex items-center gap-3 px-4 py-3 rounded-lg text-sm font-medium text-gray-400 hover:bg-gray-800 hover:text-gray-200 transition-all duration-200">
            <Settings className="w-5 h-5" />
            <span>Paramètres</span>
          </button>
          <button 
            onClick={handleLogout}
            className="w-full flex items-center gap-3 px-4 py-3 rounded-lg text-sm font-medium text-red-400 hover:bg-red-500/10 transition-all duration-200"
          >
            <LogOut className="w-5 h-5" />
            <span>Déconnexion</span>
          </button>
        </div>
      </div>
    </aside>
  );
};

export { Sidebar };
