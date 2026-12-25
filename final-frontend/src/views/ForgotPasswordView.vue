<script setup>
import { ref } from 'vue';
import { RouterLink } from 'vue-router';
import { ApiError, authApi } from '../services/api';

const email = ref('');
const emailError = ref('');
const generalError = ref('');
const submitting = ref(false);
const submittedMessage = ref('');

function validateClient() {
  emailError.value = '';
  generalError.value = '';

  const trimmed = email.value.trim();
  if (trimmed === '') {
    emailError.value = 'Hãy nhập email.';
    return false;
  }
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(trimmed)) {
    emailError.value = 'Email không đúng định dạng.';
    return false;
  }
  return true;
}

async function handleSubmit() {
  if (!validateClient() || submitting.value) {
    return;
  }

  submitting.value = true;
  try {
    const res = await authApi.forgotPassword(email.value.trim());
    submittedMessage.value =
      res.message ||
      'Đã ghi nhận yêu cầu. Nếu email đã đăng ký, mật khẩu mới sẽ được gửi tới email sau khi quản trị viên xác nhận.';
  } catch (error) {
    if (error instanceof ApiError) {
      emailError.value = error.errors?.email || '';
      if (!emailError.value) {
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
  <div v-if="submittedMessage" class="blk">
    <h3>QUÊN MẬT KHẨU — ĐÃ GHI NHẬN</h3>
    <p class="msg">{{ submittedMessage }}</p>
    <p class="center">
      <RouterLink to="/login">Đăng nhập</RouterLink>
    </p>
  </div>

  <form v-else class="blk" novalidate @submit.prevent="handleSubmit">
    <h3>QUÊN MẬT KHẨU (USER)</h3>

    <div v-if="generalError" class="form-err" role="alert">
      {{ generalError }}
    </div>

    <div class="fr">
      <label for="forgot-email">Email</label>
      <div class="ctl">
        <div v-if="emailError" class="field-err">{{ emailError }}</div>
        <input
          id="forgot-email"
          v-model="email"
          type="text"
          name="email"
          autocomplete="email"
        />
      </div>
    </div>

    <div class="btns">
      <button type="submit" class="btn pri" :disabled="submitting">
        {{ submitting ? 'Đang gửi...' : 'Gửi yêu cầu' }}
      </button>
    </div>

    <p class="center">
      <RouterLink to="/login">Đăng nhập</RouterLink>
    </p>
  </form>
</template>
