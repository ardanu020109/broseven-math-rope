import http from './http';

export const fetchSite = () => http.get('/public/site').then((r) => r.data);