<script setup>
import { onMounted, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import AccountHeader from '../components/AccountHeader.vue';
import { ApiError, homeApi } from '../services/api';
import { authState, setAccount } from '../stores/auth';

const router = useRouter();
const loading = ref(true);
const errorMessage = ref('');
const sections = ref([]);

onMounted(async () => {
  try {
    const data = await homeApi.adminHome();
    setAccount(data.account);
    sections.value = data.sections || [];
  } catch (error) {
    if (error instanceof ApiError && (error.status === 401 || error.status === 403)) {
      if (error.status === 401) {
        setAccount(null);
        await router.replace('/login');
        return;
      }
      await router.replace('/user');
      return;
    }
    errorMessage.value = error?.message || 'Không thể tải trang chủ quản trị.';
  } finally {
    loading.value = false;
  }
});
</script>

<template>
  <div class="blk">
    <h3>TRANG CHỦ (ADMIN)</h3>

    <AccountHeader v-if="authState.account" :account="authState.account" />

    <p v-if="loading" class="msg">Đang tải...</p>
    <div v-else-if="errorMessage" class="form-err">{{ errorMessage }}</div>
    <div v-else class="menu">
      <div v-for="section in sections" :key="section.title">
        <h4>{{ section.title }}</h4>
        <RouterLink
          v-for="link in section.links"
          :key="link.to"
          :to="link.to"
        >
          {{ link.label }}
        </RouterLink>
      </div>
    </div>
  </div>
</template>
