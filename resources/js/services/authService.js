import http from './http';

export const fetchUser = () => http.get('/user').then((r) => r.data);
export const login = (payload) => http.post('/login', payload).then((r) => r.data);
export const register = (payload) => http.post('/register', payload).then((r) => r.data);
export const logout = () => http.post('/logout').then((r) => r.data);
export const forgotPassword = (payload) => http.post('/forgot-password', payload).then((r) => r.data);
export const resetPassword = (payload) => http.post('/reset-password', payload).then((r) => r.data);

export const updateProfile = (payload) => http.put('/account/profile', payload).then((r) => r.data);
export const updatePassword = (payload) => http.put('/account/password', payload).then((r) => r.data);
export const deleteAvatar = () => http.delete('/account/avatar').then((r) => r.data);

export const uploadAvatar = (file) => {
    const formData = new FormData();
    formData.append('avatar', file);

    return http.post('/account/avatar', formData).then((r) => r.data);
};