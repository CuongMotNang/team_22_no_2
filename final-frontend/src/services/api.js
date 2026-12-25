const DEFAULT_API_BASE =
  typeof window !== 'undefined'
    ? `http://${window.location.hostname}:8000`
    : 'http://127.0.0.1:8000';

export const API_BASE = import.meta.env.VITE_API_BASE_URL || DEFAULT_API_BASE;

export function avatarUrl(filename) {
  if (!filename) return '';
  return `${API_BASE}/web/avatar/${encodeURIComponent(filename)}`;
}

export class ApiError extends Error {
  constructor(status, message, errors = {}) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.errors = errors;
  }
}

export async function requestEnvelope(path, options = {}) {
  const { method = 'GET', body, headers = {} } = options;

  const fetchOptions = {
    method,
    credentials: 'include',
    headers: {
      ...headers,
    },
  };

  if (body instanceof FormData) {
    fetchOptions.body = body;
  } else if (body !== undefined) {
    fetchOptions.headers['Content-Type'] = 'application/json';
    fetchOptions.body = JSON.stringify(body);
  }

  let response;
  try {
    response = await fetch(`${API_BASE}${path}`, fetchOptions);
  } catch {
    throw new ApiError(0, 'Không thể kết nối tới máy chủ API.');
  }

  let payload = null;
  try {
    payload = await response.json();
  } catch {
    throw new ApiError(response.status, 'Phản hồi từ máy chủ không hợp lệ.');
  }

  if (!response.ok || !payload?.success) {
    throw new ApiError(
      payload?.code ?? response.status,
      payload?.message || 'Đã xảy ra lỗi.',
      payload?.errors || {}
    );
  }

  return payload;
}

export async function request(path, options = {}) {
  const payload = await requestEnvelope(path, options);
  return payload.data;
}

export const authApi = {
  me() {
    return request('/app/controller/auth.php?action=me');
  },
  login(loginId, password) {
    return request('/app/controller/auth.php?action=login', {
      method: 'POST',
      body: { login_id: loginId, password },
    });
  },
  logout() {
    return request('/app/controller/auth.php?action=logout', {
      method: 'POST',
      body: {},
    });
  },
  forgotPassword(email) {
    return requestEnvelope('/app/controller/auth.php?action=forgot_password', {
      method: 'POST',
      body: { email },
    });
  },
  validateRegister(formData) {
    return requestEnvelope('/app/controller/register.php?action=validate', {
      method: 'POST',
      body: formData,
    });
  },
  submitRegister(formData) {
    return requestEnvelope('/app/controller/register.php?action=submit', {
      method: 'POST',
      body: formData,
    });
  },
  activate(token) {
    const params = new URLSearchParams();
    if (token) {
      params.set('token', token);
    }
    const query = params.toString();
    return requestEnvelope(`/app/controller/activate.php${query ? `?${query}` : ''}`);
  },
};

export const homeApi = {
  adminHome() {
    return request('/app/controller/admin_home.php');
  },
  userHome() {
    return request('/app/controller/user_home.php');
  },
};
