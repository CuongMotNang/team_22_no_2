import { request, requestEnvelope } from './api';

export const userApi = {
  search({ status = '', q = '', reset_requested = false, page = 1, per_page = 10 } = {}) {
    const params = new URLSearchParams({
      page: String(page),
      per_page: String(per_page),
    });
    if (status !== '' && status !== null && status !== undefined) {
      params.set('status', String(status));
    }
    if (q !== '') {
      params.set('q', q);
    }
    if (reset_requested) {
      params.set('reset_requested', '1');
    }
    return request(`/app/controller/user.php?${params.toString()}`);
  },
  lock(id) {
    return requestEnvelope(`/app/controller/user.php?id=${encodeURIComponent(id)}&action=lock`, {
      method: 'POST',
      body: {},
    });
  },
  unlock(id) {
    return requestEnvelope(`/app/controller/user.php?id=${encodeURIComponent(id)}&action=unlock`, {
      method: 'POST',
      body: {},
    });
  },
  resetPassword(id) {
    return requestEnvelope(
      `/app/controller/user.php?id=${encodeURIComponent(id)}&action=reset_password`,
      {
        method: 'POST',
        body: {},
      }
    );
  },
  remove(id) {
    return requestEnvelope(`/app/controller/user.php?id=${encodeURIComponent(id)}`, {
      method: 'DELETE',
    });
  },
};
