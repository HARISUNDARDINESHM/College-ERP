import { aiAPI } from './api';

export const sendMessage = (message) => {
  return aiAPI.query(message);
};

export const getChatHistory = () => {
  return aiAPI.getHistory();
};