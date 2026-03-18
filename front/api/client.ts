import axios from 'axios';

const API_URL = process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8080/api';

const apiClient = axios.create({
  baseURL: API_URL,
  headers: { 'Content-Type': 'application/json' },
});

export interface SortedListSummary {
  name: string;
  valueType: 'int' | 'string';
  itemCount: number;
}

export interface SortedListDetail {
  name: string;
  valueType: 'int' | 'string';
  items: (number | string)[];
}

interface ApiResponse<T> {
  success: boolean;
  data: T;
  error?: string;
}

export const sortedListApi = {
  getAll: async (): Promise<SortedListSummary[]> => {
    const res = await apiClient.get<ApiResponse<SortedListSummary[]>>('/lists');
    return res.data.data;
  },

  getOne: async (name: string): Promise<SortedListDetail> => {
    const res = await apiClient.get<ApiResponse<SortedListDetail>>(`/lists/${name}`);
    return res.data.data;
  },

  create: async (name: string, valueType: 'int' | 'string'): Promise<void> => {
    await apiClient.post('/lists', { name, valueType });
  },

  addItem: async (name: string, value: number | string): Promise<(number | string)[]> => {
    const res = await apiClient.post<ApiResponse<{ items: (number | string)[] }>>(
      `/lists/${name}/items`,
      { value }
    );
    return res.data.data.items;
  },

  removeItem: async (name: string, value: number | string): Promise<(number | string)[]> => {
    const res = await apiClient.delete<ApiResponse<{ items: (number | string)[] }>>(
      `/lists/${name}/items/${value}`
    );
    return res.data.data.items;
  },

  deleteList: async (name: string): Promise<void> => {
    await apiClient.delete(`/lists/${name}`);
  },
};
