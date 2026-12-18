import { reactive } from 'vue';
import { authApi } from '../services/api';

export const authState = reactive({
  account: null,
  loaded: false,
});

export async function fetchSession(force = false) {
  if (authState.loaded && !force) {
    return authState.account;
  }

  try {
    const data = await authApi.me();
    authState.account = data?.authenticated ? data.account : null;
  } catch {
    authState.account = null;
  } finally {
    authState.loaded = true;
  }
  return authState.account;
}

export function setAccount(account) {
  authState.account = account;
  authState.loaded = true;
}

export async function logoutAccount() {
  try {
    await authApi.logout();
  } finally {
    authState.account = null;
    authState.loaded = true;
  }
}
