import * as React from 'react';
import { Navigate } from 'react-router-dom';
import { useAppStore } from '../../store/useAppStore';
import { usePermissions } from '../../hooks/usePermissions';

interface ProtectedRouteProps {
  children: React.ReactNode;
  minimumRole?: 'ROLE_USER' | 'ROLE_SUPPORT' | 'ROLE_AGENT' | 'ROLE_MANAGER' | 'ROLE_ADMIN';
}

export const ProtectedRoute = ({
  children,
  minimumRole = 'ROLE_USER',
}: ProtectedRouteProps) => {
  const { isAuthenticated, checkAuth } = useAppStore();
  const { hasMinimumRole } = usePermissions();
  const [isChecking, setIsChecking] = React.useState(true);

  React.useEffect(() => {
    checkAuth();
    // Small timeout to avoid flashing of login screen
    const timer = setTimeout(() => {
      setIsChecking(false);
    }, 300);
    return () => clearTimeout(timer);
  }, [checkAuth]);

  if (isChecking) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-gray-950">
        <div className="animate-spin rounded-full h-12 w-12 border-4 border-emerald-500 border-t-transparent"></div>
      </div>
    );
  }

  if (!isAuthenticated) {
    return <Navigate to="/login" replace />;
  }

  if (minimumRole && !hasMinimumRole(minimumRole)) {
    return <Navigate to="/" replace />;
  }

  return <>{children}</>;
};
