<script setup>
import { reactive, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { ApiError, authApi } from '../services/api';
import { setAccount } from '../stores/auth';

const router = useRouter();

const form = reactive({
  loginId: '',
  password: '',
});

const fieldErrors = reactive({
  login_id: '',
  password: '',
});

const generalError = ref('');
const submitting = ref(false);

function validateClient() {
  fieldErrors.login_id = '';
  fieldErrors.password = '';
  generalError.value = '';

  const trimmedLogin = form.loginId.trim();
  let valid = true;

  if (trimmedLogin === '') {
    fieldErrors.login_id = 'Hãy nhập login id';
    valid = false;
  } else if (trimmedLogin.length < 4) {
    fieldErrors.login_id = 'Hãy nhập login id tối thiểu 4 ký tự';
    valid = false;
  }

  if (form.password === '') {
    fieldErrors.password = 'Hãy nhập password';
    valid = false;
  } else if (form.password.length < 6) {
    fieldErrors.password = 'Hãy nhập mật khẩu tối thiểu 6 ký tự';
    valid = false;
  }

  return valid;
}

async function handleSubmit() {
  if (!validateClient() || submitting.value) {
    return;
  }

  submitting.value = true;
  try {
    const data = await authApi.login(form.loginId.trim(), form.password);
    const account = data.account;
    setAccount(account);

    if (account.role === 'admin') {
      await router.push('/admin');
    } else {
      await router.push('/user');
    }
  } catch (error) {
    if (error instanceof ApiError) {
      fieldErrors.login_id = error.errors?.login_id || '';
      fieldErrors.password = error.errors?.password || '';
      if (!fieldErrors.login_id && !fieldErrors.password) {
        generalError.value = error.message;
      }
    } else {
      generalError.value = 'Đã xảy ra lỗi không xác định.';
    }
  } finally {
    submitting.value = false;
  }
}
</script>

<template>
  <form class="blk" @submit.prevent="handleSubmit" novalidate>
    <h3>ĐĂNG NHẬP</h3>

    <div v-if="generalError" class="form-err" role="alert">
      {{ generalError }}
    </div>

    <div class="fr">
      <label for="login_id">Người dùng</label>
      <div class="ctl">
        <div v-if="fieldErrors.login_id" class="field-err">
          {{ fieldErrors.login_id }}
        </div>
        <input
          id="login_id"
          v-model="form.loginId"
          type="text"
          name="f1"
          autocomplete="username"
        />
      </div>
    </div>

    <div class="fr">
      <label for="password">Mật khẩu</label>
      <div class="ctl">
        <div v-if="fieldErrors.password" class="field-err">
          {{ fieldErrors.password }}
        </div>
        <input
          id="password"
          v-model="form.password"
          type="password"
          name="f2"
          autocomplete="current-password"
        />
      </div>
    </div>

    <div class="btns lg">
      <RouterLink class="fg" to="/forgot-password">Quên mật khẩu</RouterLink>
      <button type="submit" class="btn pri" :disabled="submitting">
        {{ submitting ? 'Đang xử lý...' : 'Đăng nhập' }}
      </button>
      <RouterLink class="rg" to="/register">Đăng ký tài khoản</RouterLink>
    </div>
  </form>
</template>
