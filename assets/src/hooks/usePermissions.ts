import { useAppStore } from '../store/useAppStore';

type Role = 'ROLE_USER' | 'ROLE_SUPPORT' | 'ROLE_AGENT' | 'ROLE_MANAGER' | 'ROLE_ADMIN';

const ROLE_HIERARCHY: Record<Role, number> = {
  ROLE_USER: 0,
  ROLE_SUPPORT: 1,
  ROLE_AGENT: 2,
  ROLE_MANAGER: 3,
  ROLE_ADMIN: 4,
};

export const usePermissions = () => {
  const user = useAppStore((state) => state.user);

  const hasRole = (role: Role): boolean => {
    if (!user) return false;
    return user.roles.includes(role);
  };

  const hasMinimumRole = (role: Role): boolean => {
    if (!user) return false;
    const userRoleLevels = user.roles.map((r) => ROLE_HIERARCHY[r as Role] ?? 0);
    const maxUserRoleLevel = Math.max(...userRoleLevels);
    const requiredLevel = ROLE_HIERARCHY[role];
    return maxUserRoleLevel >= requiredLevel;
  };

  const hasAnyRole = (roles: Role[]): boolean => {
    if (!user) return false;
    return roles.some((role) => user.roles.includes(role));
  };

  return {
    user,
    hasRole,
    hasMinimumRole,
    hasAnyRole,
  };
};
