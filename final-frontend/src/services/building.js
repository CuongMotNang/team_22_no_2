import { request } from './api';

export const buildingApi = {
  search({ q = '', page = 1, per_page = 10 } = {}) {
    const params = new URLSearchParams({
      q,
      page: String(page),
      per_page: String(per_page),
    });
    return request(`/app/controller/building.php?${params.toString()}`);
  },
  create(data) {
    return request('/app/controller/building.php', {
      method: 'POST',
      body: data,
    });
  },
  remove(id) {
    return request(`/app/controller/building.php?id=${encodeURIComponent(id)}`, {
      method: 'DELETE',
    });
  },
};
