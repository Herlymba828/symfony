export interface Product {
  id: number;
  name: string;
  sku: string;
  description?: string;
  price: number;
  quantity: number;
  minQuantity: number;
  createdAt: string;
  updatedAt: string;
}

export interface StockMovement {
  id: number;
  productId: number;
  productName?: string;
  type: 'ENTREE' | 'SORTIE';
  quantity: number;
  date: string;
  user?: string;
}

export interface DashboardStats {
  totalProducts: number;
  totalValue: number;
  lowStock: number;
  todayMovements: number;
}

export interface TicketStats {
  totalTickets: number;
  openTickets: number;
  resolvedToday: number;
  criticalOpen: number;
  byStatus: Record<string, number>;
}

export interface AdminStats {
  totalUsers: number;
  activeTickets: number;
  totalProducts: number;
}

export interface Category {
  id: number;
  name: string;
  slug: string;
  description?: string;
  color?: string;
  icon?: string;
  active: boolean;
  position: number;
}

export interface ChartDataPoint {
  name: string;
  value: number;
}

export interface ApiResponse<T> {
  data: T;
  message?: string;
}

// Types pour l'authentification
export interface AuthCredentials {
  email: string;
  password: string;
}

export interface AuthResponse {
  token: string;
  token_type: string;
  expires_in: number;
  roles: string[];
}

export interface User {
  id?: number;
  email: string;
  roles: string[];
}
