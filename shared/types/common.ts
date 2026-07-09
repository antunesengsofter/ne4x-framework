export interface User {
  id: string;
  name: string;
  email: string;
  role: 'admin' | 'user' | 'developer';
  createdAt: string;
}

export interface ApiResponse<T = any> {
  success: boolean;
  data?: T;
  error?: string;
  message?: string;
}

export interface PaginatedResponse<T = any> {
  items: T[];
  total: number;
  page: number;
  pageSize: number;
}

export interface Project {
  id: string;
  name: string;
  description: string;
  stack: string[];
  status: 'active' | 'inactive' | 'development' | 'archived';
  createdAt: string;
  updatedAt: string;
}
