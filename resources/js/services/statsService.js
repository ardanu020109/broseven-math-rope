import http from './http';

export const getHistory = (params) => http.get('/game/history', { params }).then((r) => r.data);
export const getLeaderboard = (params) => http.get('/game/leaderboard', { params }).then((r) => r.data);
export const getGameStats = (days) => http.get('/admin/game-stats', { params: { days } }).then((r) => r.data);