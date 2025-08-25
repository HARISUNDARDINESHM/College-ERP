import React, { createContext, useState, useContext, useEffect } from 'react';
import { authAPI, getCsrfCookie } from '../services/api';

const AuthContext = createContext();

export const useAuth = () => {
  return useContext(AuthContext);
};

export const AuthProvider = ({ children }) => {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);
  const [csrfReady, setCsrfReady] = useState(false);

  // Initialize CSRF token and auth status
  useEffect(() => {
    const initializeApp = async () => {
      try {
        console.log('Initializing app and getting CSRF token...');
        
        // First get CSRF token
        const csrfSuccess = await getCsrfCookie();
        setCsrfReady(csrfSuccess);
        
        if (csrfSuccess) {
          // Check if user is already logged in
          const token = localStorage.getItem('auth_token');
          if (token) {
            try {
              const response = await authAPI.getUser();
              setUser(response.data);
              console.log('User authenticated:', response.data);
            } catch (error) {
              console.error('Auth check failed:', error);
              localStorage.removeItem('auth_token');
            }
          }
        } else {
          console.error('Failed to initialize CSRF token');
        }
      } catch (error) {
        console.error('App initialization error:', error);
      } finally {
        setLoading(false);
      }
    };

    initializeApp();
  }, []);

  const login = async (email, password) => {
    try {
      console.log('Attempting login...');
      const response = await authAPI.login(email, password);
      const { access_token, user: userData } = response.data;
      
      localStorage.setItem('auth_token', access_token);
      setUser(userData);
      console.log('Login successful:', userData);
      
      return { success: true };
    } catch (error) {
      console.error('Login error:', error);
      const message = error.response?.data?.message || 
                     error.response?.data?.error || 
                     'Login failed. Please try again.';
      
      return { 
        success: false, 
        message 
      };
    }
  };

  const register = async (userData) => {
    try {
      console.log('Attempting registration...');
      const response = await authAPI.register(userData);
      console.log('Registration successful:', response.data);
      
      return { 
        success: true, 
        data: response.data 
      };
    } catch (error) {
      console.error('Registration error:', error);
      const message = error.response?.data?.message || 
                     error.response?.data?.error || 
                     'Registration failed. Please try again.';
      
      return { 
        success: false, 
        message 
      };
    }
  };

  const logout = async () => {
    try {
      await authAPI.logout();
    } catch (error) {
      console.error('Logout error:', error);
    } finally {
      localStorage.removeItem('auth_token');
      setUser(null);
    }
  };

  const value = {
    user,
    login,
    register,
    logout,
    loading,
    csrfReady
  };

  return (
    <AuthContext.Provider value={value}>
      {!loading && children}
    </AuthContext.Provider>
  );
};