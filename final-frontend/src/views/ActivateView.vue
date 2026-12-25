<script setup>
import { onMounted, ref } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { authApi } from '../services/api';

const route = useRoute();
const loading = ref(true);
const status = ref('invalid');
const message = ref('');

onMounted(async () => {
  const token = typeof route.query.token === 'string' ? route.query.token.trim() : '';
  if (!token) {
    status.value = 'invalid';
    message.value = 'Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.';
    loading.value = false;
    return;
  }

  try {
    const res = await authApi.activate(token);
    status.value = res.data?.status || 'invalid';
    message.value = res.message || 'Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.';
  } catch (error) {
    status.value = 'invalid';
    message.value = error?.message || 'Không thể kích hoạt tài khoản, vui lòng thử lại.';
  } finally {
    loading.value = false;
  }
});
</script>

<template>
  <div class="blk">
    <template v-if="loading">
      <h3>USER &gt; KÍCH HOẠT EMAIL</h3>
      <p class="msg">Đang kiểm tra liên kết kích hoạt...</p>
    </template>

    <template v-else-if="status === 'success'">
      <h3>1) THÀNH CÔNG</h3>
      <p class="msg">{{ message }}</p>
      <p class="center">
        <RouterLink to="/login">Đăng nhập</RouterLink>
      </p>
    </template>

    <template v-else-if="status === 'expired'">
      <h3>3) LIÊN KẾT HẾT HẠN</h3>
      <p class="msg">{{ message }}</p>
      <p class="center">
        <RouterLink to="/register">Đăng ký</RouterLink>
      </p>
    </template>

    <template v-else>
      <h3>2) LIÊN KẾT KHÔNG HỢP LỆ</h3>
      <p class="msg">{{ message }}</p>
      <p class="center">
        <RouterLink to="/login">Đăng nhập</RouterLink>
      </p>
    </template>
  </div>
</template>
