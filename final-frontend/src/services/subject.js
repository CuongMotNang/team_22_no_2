import { request } from './api';

export const subjectApi = {
  options() {
    return request('/app/controller/subject.php?action=options');
  },
  get(id) {
    return request(`/app/controller/subject.php?id=${encodeURIComponent(id)}`);
  },
  validate(data) {
    return request('/app/controller/subject.php?action=validate', {
      method: 'POST',
      body: data,
    });
  },
  create(data) {
    return request('/app/controller/subject.php?action=submit', {
      method: 'POST',
      body: data,
    });
  },
  update(id, data) {
    return request(`/app/controller/subject.php?action=update&id=${encodeURIComponent(id)}`, {
      method: 'POST',
      body: data,
    });
  },
  search({
    school_year_code = '',
    semester_code = '',
    q = '',
    page = 1,
    per_page = 10,
  } = {}) {
    const params = new URLSearchParams({
      school_year_code,
      semester_code,
      q,
      page: String(page),
      per_page: String(per_page),
    });
    if (!school_year_code) params.delete('school_year_code');
    if (!semester_code) params.delete('semester_code');
    return request(`/app/controller/subject.php?${params.toString()}`);
  },
  remove(id) {
    return request(`/app/controller/subject.php?id=${encodeURIComponent(id)}`, {
      method: 'DELETE',
    });
  },
};
