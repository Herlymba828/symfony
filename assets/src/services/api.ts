import type { Product, StockMovement, DashboardStats, ChartDataPoint, ApiResponse, AuthCredentials, AuthResponse, TicketStats, AdminStats, Category } from '../types';

const API_BASE = '/api';
const TOKEN_KEY = 'jwt_token';

// Gestion du token
export const tokenStorage = {
  getToken: (): string | null => localStorage.getItem(TOKEN_KEY),
  setToken: (token: string): void => localStorage.setItem(TOKEN_KEY, token),
  removeToken: (): void => localStorage.removeItem(TOKEN_KEY),
};

async function request<T>(url: string, options?: RequestInit): Promise<T> {
  const token = tokenStorage.getToken();
  const headers: Record<string, string> = {
    'Content-Type': 'application/json',
  };

  // Merge des headers supplémentaires en toute sécurité
  if (options?.headers) {
    const extraHeaders = new Headers(options.headers);
    extraHeaders.forEach((value, key) => {
      headers[key] = value;
    });
  }

  if (token) {
    headers['Authorization'] = `Bearer ${token}`;
  }

  try {
    const response = await fetch(`${API_BASE}${url}`, {
      headers,
      ...options,
    });

    if (!response.ok) {
      // Handle 401 Unauthorized
      if (response.status === 401) {
        tokenStorage.removeToken();
        window.location.href = '/login';
        throw new Error('Session expirée. Veuillez vous reconnecter.');
      }

      let errorMessage: string;
      try {
        const error = await response.json();
        errorMessage = error.message || error.detail || `Erreur ${response.status}`;
      } catch (parseError) {
        errorMessage = `Erreur ${response.status}: ${response.statusText}`;
      }

      throw new Error(errorMessage);
    }

    // Handle empty responses (like 204 No Content)
    if (response.status === 204) {
      return {} as T;
    }

    return response.json();
  } catch (error) {
    if (error instanceof Error) {
      throw error;
    }

    // Handle network errors
    throw new Error('Impossible de se connecter au serveur. Vérifiez votre connexion internet.');
  }
}

export const api = {
  // Authentification
  login: (credentials: AuthCredentials): Promise<AuthResponse> => {
    return request<AuthResponse>('/authenticate', {
      method: 'POST',
      body: JSON.stringify(credentials),
    });
  },

  // Produits
  getProducts: async (): Promise<Product[]> => {
    const result = await request<{ data: Product[] }>('/products');
    return result.data;
  },

  getProduct: (id: number): Promise<Product> => {
    return request<Product>(`/products/${id}`);
  },

  createProduct: (data: Partial<Product>): Promise<Product> => {
    return request<Product>('/products', {
      method: 'POST',
      body: JSON.stringify(data),
    });
  },

  updateProduct: (id: number, data: Partial<Product>): Promise<Product> => {
    return request<Product>(`/products/${id}`, {
      method: 'PUT',
      body: JSON.stringify(data),
    });
  },

  deleteProduct: (id: number): Promise<void> => {
    return request<void>(`/products/${id}`, {
      method: 'DELETE',
    });
  },

  // Mouvements de stock
  getMovements: async (): Promise<StockMovement[]> => {
    const result = await request<{ data: StockMovement[] }>('/stock/movements');
    return result.data;
  },

  getRecentMovements: async (): Promise<StockMovement[]> => {
    const result = await request<{ data: StockMovement[] }>('/stock/movements');
    return result.data.slice(0, 5);
  },

  addStock: (productId: number, quantity: number): Promise<StockMovement> => {
    return request<StockMovement>(`/stock/add/${productId}`, {
      method: 'POST',
      body: JSON.stringify({ quantity }),
    });
  },

  removeStock: (productId: number, quantity: number): Promise<StockMovement> => {
    return request<StockMovement>(`/stock/remove/${productId}`, {
      method: 'POST',
      body: JSON.stringify({ quantity }),
    });
  },

  // Tickets
  getTickets: async (): Promise<any[]> => {
    const result = await request<{ data: any[] }>('/tickets');
    return result.data;
  },

  createTicket: (data: Partial<any>): Promise<any> => {
    return request<any>('/tickets', {
      method: 'POST',
      body: JSON.stringify(data),
    });
  },

  // Dashboard
  getDashboardStats: async (): Promise<DashboardStats> => {
    const result = await request<DashboardStats>('/dashboard/summary');
    return result;
  },

  getDashboardCharts: async (): Promise<ChartDataPoint[]> => {
    const result = await request<ChartDataPoint[]>('/dashboard/graphs');
    return result;
  },

  // Admin
  getAdminStats: async (): Promise<AdminStats> => {
    const result = await request<AdminStats>('/admin/stats');
    return result;
  },

  // Categories
  getCategories: async (): Promise<Category[]> => {
    const result = await request<{ data: Category[] }>('/categories');
    return result.data;
  },
};
