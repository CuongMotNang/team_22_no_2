<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { avatarUrl } from '../services/api';
import { logoutAccount } from '../stores/auth';

const props = defineProps({
  account: {
    type: Object,
    required: true,
  },
});

const router = useRouter();
const isOpen = ref(false);
const avatarFailed = ref(false);
const containerRef = ref(null);
const loggingOut = ref(false);

const displayName = computed(() =>
  props.account.role === 'admin' ? props.account.login_id : props.account.name
);

const avatarSrc = computed(() => {
  if (props.account.role !== 'user' || !props.account.avatar || avatarFailed.value) {
    return '';
  }
  return avatarUrl(props.account.avatar);
});

function toggleDropdown() {
  isOpen.value = !isOpen.value;
}

function closeDropdown() {
  isOpen.value = false;
}

function handleDocumentClick(event) {
  if (containerRef.value && !containerRef.value.contains(event.target)) {
    isOpen.value = false;
  }
}

async function handleLogout() {
  if (loggingOut.value) return;
  loggingOut.value = true;
  try {
    await logoutAccount();
    closeDropdown();
    await router.push('/login');
  } finally {
    loggingOut.value = false;
  }
}

onMounted(() => {
  document.addEventListener('click', handleDocumentClick);
});

onBeforeUnmount(() => {
  document.removeEventListener('click', handleDocumentClick);
});
</script>

<template>
  <div ref="containerRef" class="acc" :class="{ open: isOpen }">
    <span class="av">
      <img
        v-if="avatarSrc"
        :src="avatarSrc"
        :alt="displayName"
        @error="avatarFailed = true"
      />
      <svg v-else viewBox="0 0 40 40" aria-hidden="true">
        <rect width="40" height="40" fill="#C9CED6" />
        <circle cx="20" cy="15.5" r="7.5" fill="#fff" fill-opacity=".85" />
        <path
          d="M5 40c1.2-9 7.6-13.5 15-13.5S33.8 31 35 40z"
          fill="#fff"
          fill-opacity=".85"
        />
      </svg>
    </span>

    <button type="button" class="nm" @click.stop="toggleDropdown">
      {{ displayName }}
    </button>

    <div class="dd">
      <div class="dd-t">Đăng nhập lúc: {{ account.logged_in_at || '-' }}</div>
      <RouterLink
        v-if="account.role === 'user'"
        to="/user/profile"
        @click="closeDropdown"
      >
        My Profile
      </RouterLink>
      <button
        type="button"
        class="dd-item"
        :disabled="loggingOut"
        @click="handleLogout"
      >
        {{ loggingOut ? 'Đang đăng xuất...' : 'Logout' }}
      </button>
    </div>
  </div>
</template>
