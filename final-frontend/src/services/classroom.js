import { request } from './api';

export const classroomApi = {
  options() {
    return request('/app/controller/classroom.php?action=options');
  },
  get(id) {
    return request(`/app/controller/classroom.php?id=${encodeURIComponent(id)}`);
  },
  search({ building_id = '', min_seats = '', available = [], q = '', page = 1, per_page = 10 } = {}) {
    const params = new URLSearchParams({
      building_id: String(building_id),
      min_seats: String(min_seats),
      q,
      page: String(page),
      per_page: String(per_page),
    });
    params.delete('building_id');
    params.delete('min_seats');
    if (building_id !== '') params.set('building_id', String(building_id));
    if (min_seats !== '') params.set('min_seats', String(min_seats));
    available.forEach((flag) => params.append('available[]', String(flag)));
    return request(`/app/controller/classroom.php?${params.toString()}`);
  },
  validate(data, id = null) {
    const query = new URLSearchParams({ action: 'validate' });
    if (id !== null) query.set('id', String(id));
    return request(`/app/controller/classroom.php?${query.toString()}`, {
      method: 'POST',
      body: data,
    });
  },
  create(data) {
    return request('/app/controller/classroom.php?action=submit', {
      method: 'POST',
      body: data,
    });
  },
  update(id, data) {
    return request(`/app/controller/classroom.php?action=update&id=${encodeURIComponent(id)}`, {
      method: 'POST',
      body: data,
    });
  },
  remove(id) {
    return request(`/app/controller/classroom.php?id=${encodeURIComponent(id)}`, {
      method: 'DELETE',
    });
  },
};
