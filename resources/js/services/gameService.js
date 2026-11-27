import http from './http';

export const getOverview = () => http.get('/game/overview').then((r) => r.data);
export const createRoom = (payload) => http.post('/game/rooms', payload).then((r) => r.data);
export const lookupRoom = (code) => http.post('/game/rooms/lookup', { code }).then((r) => r.data);
export const joinRoom = (code) => http.post('/game/rooms/join', { code }).then((r) => r.data);
export const getRoom = (code) => http.get(`/game/rooms/${code}`).then((r) => r.data);
export const setReady = (code, ready) => http.post(`/game/rooms/${code}/ready`, { ready }).then((r) => r.data);
export const leaveRoom = (code) => http.post(`/game/rooms/${code}/leave`).then((r) => r.data);
export const cancelRoom = (code) => http.delete(`/game/rooms/${code}`).then((r) => r.data);

export const startMatch = (code) => http.post(`/game/rooms/${code}/start`).then((r) => r.data);
export const getMatch = (code) => http.get(`/game/rooms/${code}/match`).then((r) => r.data);
export const submitAnswer = (code, payload) => http.post(`/game/rooms/${code}/answer`, payload).then((r) => r.data);
export const sendHeartbeat = (code) => http.post(`/game/rooms/${code}/heartbeat`).then((r) => r.data);