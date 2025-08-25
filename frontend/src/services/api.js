import axios from 'axios';

const API_BASE_URL = process.env.REACT_APP_API_BASE_URL || 'http://localhost:8000';

// Create axios instances
const api = axios.create({
  baseURL: `${API_BASE_URL}/api`,
  withCredentials: true, // This is crucial for sending cookies
});

const sanctum = axios.create({
  baseURL: API_BASE_URL,
  withCredentials: true,
});

// CSRF token management
let csrfTokenRetrieved = false;

// Function to get CSRF cookie
export const getCsrfCookie = async () => {
  try {
    console.log('Fetching CSRF cookie from:', `${API_BASE_URL}/sanctum/csrf-cookie`);
    const response = await sanctum.get('/sanctum/csrf-cookie');
    csrfTokenRetrieved = true;
    console.log('CSRF cookie retrieved successfully');
    return true;
  } catch (error) {
    console.error('Failed to get CSRF cookie:', error);
    csrfTokenRetrieved = false;
    return false;
  }
};

// Request interceptor to ensure CSRF token is available
api.interceptors.request.use(
  async (config) => {
    // For any request that's not GET, ensure we have CSRF token
    if (config.method !== 'get' && config.method !== 'head') {
      await getCsrfCookie();
    }
    
    const token = localStorage.getItem('auth_token');
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    
    // Add X-Requested-With header
    config.headers['X-Requested-With'] = 'XMLHttpRequest';
    
    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

// Response interceptor to handle token refresh and errors
api.interceptors.response.use(
  (response) => response,
  async (error) => {
    const originalRequest = error.config;

    // If CSRF token is missing or expired (419 error)
    if (error.response?.status === 419 && !originalRequest._retry) {
      console.log('CSRF token expired, refreshing...');
      originalRequest._retry = true;
      csrfTokenRetrieved = false;
      
      // Get new CSRF token
      await getCsrfCookie();
      
      // Retry the original request
      return api(originalRequest);
    }

    // If unauthorized, clear local storage
    if (error.response?.status === 401) {
      localStorage.removeItem('auth_token');
      window.location.href = '/login';
    }

    return Promise.reject(error);
  }
);

// Auth API with enhanced error handling
export const authAPI = {
  login: async (email, password) => {
    try {
      await getCsrfCookie();
      const response = await api.post('/login', { email, password });
      return response;
    } catch (error) {
      console.error('Login API error:', error);
      throw error;
    }
  },
  
  register: async (userData) => {
    try {
      await getCsrfCookie();
      const response = await api.post('/register', userData);
      return response;
    } catch (error) {
      console.error('Register API error:', error);
      throw error;
    }
  },
  
  logout: () => api.post('/logout'),
  getUser: () => api.get('/user'),
};

// Dashboard API
export const dashboardAPI = {
  getData: () => api.get('/dashboard'),
};

// Export the api instance for other uses
export default api;