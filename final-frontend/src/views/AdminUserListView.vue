<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import AccountHeader from '../components/AccountHeader.vue';
import { ApiError, avatarUrl } from '../services/api';
import { userApi } from '../services/user';
import { authState, setAccount } from '../stores/auth';

const router = useRouter();

const filters = reactive({
  status: '',
  q: '',
  reset_requested: false,
  page: 1,
  per_page: 10,
});

const result = ref({
  items: [],
  pagination: { page: 1, per_page: 10, total: 0, total_pages: 1 },
});

const loading = ref(false);
const actionBusyId = ref(null);
const errorMessage = ref('');
const successMessage = ref('');
const lightboxUser = ref(null);

const total = computed(() => result.value.pagination.total);
const totalPages = computed(() => result.value.pagination.total_pages);
const currentPage = computed(() => result.value.pagination.page);
const pages = computed(() => {
  const start = Math.max(1, currentPage.value - 2);
  const end = Math.min(totalPages.value, currentPage.value + 2);
  const list = [];
  for (let page = start; page <= end; page += 1) {
    list.push(page);
  }
  return list;
});

function handleError(error, fallback) {
  if (error instanceof ApiError && (error.status === 401 || error.status === 403)) {
    if (error.status === 401) {
      setAccount(null);
      router.replace('/login');
    } else {
      router.replace('/user');
    }
    return;
  }
  errorMessage.value = error?.message || fallback;
}

async function load() {
  loading.value = true;
  errorMessage.value = '';
  try {
    result.value = await userApi.search(filters);
  } catch (error) {
    handleError(error, 'Không thể tải danh sách user.');
  } finally {
    loading.value = false;
  }
}

function submitSearch() {
  successMessage.value = '';
  filters.page = 1;
  void load();
}

function changePageSize() {
  filters.page = 1;
  void load();
}

function goTo(page) {
  if (page < 1 || page > totalPages.value || page === filters.page) return;
  filters.page = page;
  void load();
}

async function lockUser(user) {
  if (actionBusyId.value !== null) return;
  const confirmed = window.confirm(`Bạn có chắc chắn muốn khóa tài khoản ${user.email}?`);
  if (!confirmed) return;

  actionBusyId.value = user.id;
  errorMessage.value = '';
  successMessage.value = '';
  try {
    const res = await userApi.lock(user.id);
    successMessage.value = res.message || `Đã khóa tài khoản ${user.email}.`;
    await load();
  } catch (error) {
    handleError(error, 'Không thể khóa tài khoản.');
  } finally {
    actionBusyId.value = null;
  }
}

async function unlockUser(user) {
  if (actionBusyId.value !== null) return;
  const confirmed = window.confirm(`Mở khóa tài khoản ${user.email}?`);
  if (!confirmed) return;

  actionBusyId.value = user.id;
  errorMessage.value = '';
  successMessage.value = '';
  try {
    const res = await userApi.unlock(user.id);
    successMessage.value = res.message || `Đã mở khóa tài khoản ${user.email}.`;
    await load();
  } catch (error) {
    handleError(error, 'Không thể mở khóa tài khoản.');
  } finally {
    actionBusyId.value = null;
  }
}

async function resetUserPassword(user) {
  if (actionBusyId.value !== null) return;
  const confirmed = window.confirm(
    `Cấp lại mật khẩu cho ${user.email}? Mật khẩu mới sẽ được gửi qua email.`
  );
  if (!confirmed) return;

  actionBusyId.value = user.id;
  errorMessage.value = '';
  successMessage.value = '';
  try {
    const res = await userApi.resetPassword(user.id);
    successMessage.value = res.message || `Đã gửi mật khẩu mới tới ${user.email}.`;
    await load();
  } catch (error) {
    handleError(error, 'Không gửi được email, vui lòng thử lại.');
  } finally {
    actionBusyId.value = null;
  }
}

async function removeUser(user) {
  if (actionBusyId.value !== null) return;
  const confirmed = window.confirm(`Bạn có chắc chắn muốn xóa tài khoản ${user.email}?`);
  if (!confirmed) return;

  actionBusyId.value = user.id;
  errorMessage.value = '';
  successMessage.value = '';
  try {
    const res = await userApi.remove(user.id);
    successMessage.value = res.message || `Đã xóa tài khoản ${user.email}.`;
    if (result.value.items.length === 1 && filters.page > 1) {
      filters.page -= 1;
    }
    await load();
  } catch (error) {
    handleError(error, 'Không thể xóa tài khoản.');
  } finally {
    actionBusyId.value = null;
  }
}

function openLightbox(user) {
  if (!user.avatar) return;
  lightboxUser.value = user;
}

function closeLightbox() {
  lightboxUser.value = null;
}

function handleKeydown(event) {
  if (event.key === 'Escape' && lightboxUser.value) {
    closeLightbox();
  }
}

onMounted(() => {
  document.addEventListener('keydown', handleKeydown);
  void load();
});

onBeforeUnmount(() => {
  document.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
  <div class="blk">
    <h3>QUẢN LÝ USER &gt; TÌM KIẾM (ADMIN)</h3>

    <AccountHeader v-if="authState.account" :account="authState.account" />

    <form @submit.prevent="submitSearch">
      <div class="fr">
        <label for="user-status">Trạng thái</label>
        <div class="ctl">
          <select id="user-status" v-model="filters.status" name="status">
            <option value="">-- Chọn --</option>
            <option value="0">Chưa kích hoạt</option>
            <option value="1">Hoạt động</option>
            <option value="2">Bị khóa</option>
          </select>
        </div>
      </div>

      <div class="fr">
        <label for="user-q">Từ khóa</label>
        <div class="ctl">
          <input id="user-q" v-model="filters.q" type="text" name="q" />
        </div>
      </div>

      <div class="fr">
        <label for="user-reset-only">Yêu cầu reset</label>
        <div class="ctl">
          <label class="opt" for="user-reset-only">
            <input
              id="user-reset-only"
              v-model="filters.reset_requested"
              type="checkbox"
              name="reset_requested"
            />
            Chỉ hiển thị user đang yêu cầu reset mật khẩu
          </label>
        </div>
      </div>

      <div class="btns">
        <button type="submit" class="btn pri" :disabled="loading">Tìm kiếm</button>
        <RouterLink class="btn" to="/admin">Trang chủ</RouterLink>
      </div>
    </form>

    <div v-if="successMessage" class="form-ok" role="status">{{ successMessage }}</div>
    <div v-if="errorMessage" class="form-err" role="alert">{{ errorMessage }}</div>

    <div class="cnt-row">
      <p class="count">Số user tìm thấy: {{ total }}</p>
      <label for="user-per-page">
        Số dòng / trang
        <select
          id="user-per-page"
          v-model.number="filters.per_page"
          @change="changePageSize"
        >
          <option :value="10">10</option>
          <option :value="20">20</option>
        </select>
      </label>
    </div>

    <p v-if="loading" class="msg">Đang tải...</p>
    <div v-else class="tbl-wrap">
      <table class="lst">
        <thead>
          <tr>
            <th>STT</th>
            <th>Avatar</th>
            <th>Email</th>
            <th>Tên hiển thị</th>
            <th>Trạng thái</th>
            <th>Ngày đăng ký</th>
            <th>Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(user, index) in result.items" :key="user.id">
            <td>{{ (currentPage - 1) * filters.per_page + index + 1 }}</td>
            <td>
              <button
                v-if="user.avatar"
                type="button"
                class="avatar-btn"
                title="Bấm để xem ảnh lớn"
                @click="openLightbox(user)"
              >
                <span class="img sm">
                  <img :src="avatarUrl(user.avatar)" :alt="user.name" />
                </span>
              </button>
              <span v-else class="av" title="Ảnh mặc định">
                <svg viewBox="0 0 40 40" aria-hidden="true">
                  <rect width="40" height="40" fill="#C9CED6" />
                  <circle cx="20" cy="15.5" r="7.5" fill="#fff" fill-opacity=".85" />
                  <path
                    d="M5 40c1.2-9 7.6-13.5 15-13.5S33.8 31 35 40z"
                    fill="#fff"
                    fill-opacity=".85"
                  />
                </svg>
              </span>
            </td>
            <td>{{ user.email }}</td>
            <td>{{ user.name }}</td>
            <td>{{ user.status_label }}</td>
            <td>{{ user.created_display }}</td>
            <td class="act">
              <button
                v-if="user.reset_requested === 1"
                type="button"
                class="btn pri"
                :disabled="actionBusyId !== null"
                @click="resetUserPassword(user)"
              >
                Reset mật khẩu
              </button>
              <button
                v-if="user.status === 1"
                type="button"
                class="btn"
                :disabled="actionBusyId !== null"
                @click="lockUser(user)"
              >
                Khóa
              </button>
              <button
                v-if="user.status === 2"
                type="button"
                class="btn"
                :disabled="actionBusyId !== null"
                @click="unlockUser(user)"
              >
                Mở khóa
              </button>
              <button
                type="button"
                class="btn"
                :disabled="actionBusyId !== null"
                @click="removeUser(user)"
              >
                Xóa
              </button>
            </td>
          </tr>
          <tr v-if="result.items.length === 0">
            <td colspan="7" class="center">Không có user nào.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="pg">
      <span>Trang {{ currentPage }} / {{ totalPages }}</span>
      <div class="pn">
        <button type="button" :disabled="currentPage <= 1" @click="goTo(currentPage - 1)">
          ‹
        </button>
        <button
          v-for="page in pages"
          :key="page"
          type="button"
          :class="{ on: page === currentPage }"
          @click="goTo(page)"
        >
          {{ page }}
        </button>
        <button
          type="button"
          :disabled="currentPage >= totalPages"
          @click="goTo(currentPage + 1)"
        >
          ›
        </button>
      </div>
    </div>

    <div
      v-if="lightboxUser"
      class="modal"
      role="dialog"
      aria-modal="true"
      aria-label="Xem ảnh đại diện"
      @click.self="closeLightbox"
    >
      <div class="lb">
        <div class="dlg-h">
          <span>XEM ẢNH — {{ lightboxUser.name }} ({{ lightboxUser.email }})</span>
          <button type="button" class="x" aria-label="Đóng" @click="closeLightbox">×</button>
        </div>
        <div class="lb-img">
          <img :src="avatarUrl(lightboxUser.avatar)" :alt="lightboxUser.name" />
        </div>
        <div class="btns">
          <button type="button" class="btn" @click="closeLightbox">Đóng</button>
        </div>
      </div>
    </div>
  </div>
</template>
