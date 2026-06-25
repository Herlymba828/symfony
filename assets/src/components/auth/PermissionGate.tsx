import * as React from 'react';
import { usePermissions } from '../../hooks/usePermissions';

type Role = 'ROLE_USER' | 'ROLE_SUPPORT' | 'ROLE_AGENT' | 'ROLE_MANAGER' | 'ROLE_ADMIN';

interface PermissionGateProps {
  children: React.ReactNode;
  /** Require at least this role (uses hierarchy) */
  minimumRole?: Role;
  /** Require any of these exact roles */
  anyRole?: Role[];
  /** Require this exact role */
  role?: Role;
}

export const PermissionGate = ({ children, minimumRole, anyRole, role }: PermissionGateProps) => {
  const { hasRole, hasMinimumRole, hasAnyRole } = usePermissions();

  let hasAccess = false;

  if (role) {
    hasAccess = hasRole(role);
  } else if (minimumRole) {
    hasAccess = hasMinimumRole(minimumRole);
  } else if (anyRole && anyRole.length > 0) {
    hasAccess = hasAnyRole(anyRole);
  } else {
    hasAccess = true;
  }

  return hasAccess ? <>{children}</> : null;
};
