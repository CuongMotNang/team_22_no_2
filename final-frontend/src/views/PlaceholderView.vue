<script setup>
import { computed } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import AccountHeader from '../components/AccountHeader.vue';
import { authState } from '../stores/auth';

const route = useRoute();

const title = computed(() => route.meta?.screenTitle || 'Chức năng đang phát triển');
const note = computed(
  () =>
    route.meta?.note ||
    'Màn hình này thuộc mốc nộp sau hoặc phần của thành viên khác trong nhóm.'
);
const backTo = computed(() => {
  if (authState.account?.role === 'admin') return '/admin';
  if (authState.account?.role === 'user') return '/user';
  return '/login';
});
const backLabel = computed(() =>
  authState.account ? 'Trở về trang chủ' : 'Quay lại đăng nhập'
);
</script>

<template>
  <div class="blk">
    <h3>{{ title }}</h3>

    <AccountHeader v-if="authState.account" :account="authState.account" />

    <p class="msg">
      <span class="info">{{ note }}</span>
    </p>
    <p class="center">
      <RouterLink :to="backTo">{{ backLabel }}</RouterLink>
    </p>
  </div>
</template>
