import * as React from 'react';
import { create } from 'zustand';
import { api, tokenStorage } from '../services/api';
import type { AuthCredentials, User } from '../types';

interface AppState {
  // Sidebar
  sidebarOpen: boolean;
  toggleSidebar: () => void;
  setSidebarOpen: (open: boolean) => void;
  
  // Authentification
  isAuthenticated: boolean;
  user: User | null;
  isLoading: boolean;
  login: (credentials: AuthCredentials) => Promise<void>;
  logout: () => void;
  checkAuth: () => void;
}

// Fonction pour décoder le token JWT (sans validation, juste pour récupérer les infos)
const decodeToken = (token: string): User | null => {
  try {
    const base64Url = token.split('.')[1];
    const base64 = base64Url.replace(/-/g, '+').replace(/_/g, '/');
    const jsonPayload = decodeURIComponent(atob(base64).split('').map(function(c) {
      return '%' + ('00' + c.charCodeAt(0).toString(16)).slice(-2);
    }).join(''));
    
    const payload = JSON.parse(jsonPayload);
    return {
      id: payload.user_id,
      email: payload.email,
      roles: payload.roles || [],
    };
  } catch (e) {
    return null;
  }
};

export const useAppStore = create<AppState>((set, get) => {
  // Vérifie l'authentification à l'initialisation
  const checkAuth = () => {
    const token = tokenStorage.getToken();
    if (token) {
      const user = decodeToken(token);
      if (user) {
        set({ isAuthenticated: true, user });
        return;
      }
    }
    set({ isAuthenticated: false, user: null });
  };

  return {
    // Sidebar
    sidebarOpen: true,
    toggleSidebar: () => set((state) => ({ sidebarOpen: !state.sidebarOpen })),
    setSidebarOpen: (open: boolean) => set({ sidebarOpen: open }),
    
    // Authentification
    isAuthenticated: false,
    user: null,
    isLoading: false,
    
    login: async (credentials: AuthCredentials) => {
      set({ isLoading: true });
      try {
        const response = await api.login(credentials);
        tokenStorage.setToken(response.token);
        const user = decodeToken(response.token);
        set({ isAuthenticated: true, user, isLoading: false });
      } catch (error) {
        set({ isLoading: false });
        throw error;
      }
    },
    
    logout: () => {
      tokenStorage.removeToken();
      set({ isAuthenticated: false, user: null });
    },
    
    checkAuth,
  };
});
