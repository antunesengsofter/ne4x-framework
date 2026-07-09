import { ApiResponse } from '../types/common';

export async function request<T>(url: string, options: RequestInit = {}): Promise<ApiResponse<T>> {
  try {
    const response = await fetch(url, options);
    const data = await response.json();
    if (!response.ok) {
      return {
        success: false,
        error: data.message || `Erro ${response.status}: ${response.statusText}`
      };
    }
    return {
      success: true,
      data: data as T
    };
  } catch (error: any) {
    return {
      success: false,
      error: error.message || 'Erro de rede desconhecido'
    };
  }
}
