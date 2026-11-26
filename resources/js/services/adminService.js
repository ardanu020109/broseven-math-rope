import http from './http';

export const getDashboard = () => http.get('/admin/dashboard').then((r) => r.data);

export const getUsers = (params) => http.get('/admin/users', { params }).then((r) => r.data);
export const getUser = (id) => http.get(`/admin/users/${id}`).then((r) => r.data);
export const setUserStatus = (id, isActive) =>
    http.patch(`/admin/users/${id}/status`, { is_active: isActive }).then((r) => r.data);

export const getSettings = () => http.get('/admin/website-settings').then((r) => r.data);
export const saveSettings = (payload) => http.put('/admin/website-settings', payload).then((r) => r.data);
export const uploadSettingImage = (key, file) => {
    const formData = new FormData();
    formData.append('image', file);

    return http.post(`/admin/website-settings/images/${key}`, formData).then((r) => r.data);
};
export const deleteSettingImage = (key) => http.delete(`/admin/website-settings/images/${key}`).then((r) => r.data);

export const getFaqs = () => http.get('/admin/faqs').then((r) => r.data);
export const createFaq = (payload) => http.post('/admin/faqs', payload).then((r) => r.data);
export const updateFaq = (id, payload) => http.put(`/admin/faqs/${id}`, payload).then((r) => r.data);
export const deleteFaq = (id) => http.delete(`/admin/faqs/${id}`).then((r) => r.data);
export const reorderFaqs = (ids) => http.put('/admin/faqs/reorder', { ids }).then((r) => r.data);