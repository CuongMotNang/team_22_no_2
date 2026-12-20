<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import AccountHeader from '../components/AccountHeader.vue';
import { ApiError } from '../services/api';
import { buildingApi } from '../services/building';
import { authState, setAccount } from '../stores/auth';

const router = useRouter();

const filters = reactive({ q: '', page: 1, per_page: 10 });
const result = ref({
  items: [],
  pagination: { page: 1, per_page: 10, total: 0, total_pages: 1 },
});
const loading = ref(false);
const errorMessage = ref('');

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

function shortNote(note) {
  const text = note || '';
  const chars = Array.from(text);
  return chars.length > 50 ? `${chars.slice(0, 50).join('')}…` : text;
}

function handleError(error) {
  if (error instanceof ApiError && (error.status === 401 || error.status === 403)) {
    if (error.status === 401) {
      setAccount(null);
      router.replace('/login');
    } else {
      router.replace('/user');
    }
    return;
  }
  errorMessage.value = error?.message || 'Không thể tải danh sách giảng đường.';
}

async function load() {
  loading.value = true;
  errorMessage.value = '';
  try {
    result.value = await buildingApi.search(filters);
  } catch (error) {
    handleError(error);
  } finally {
    loading.value = false;
  }
}

function submitSearch() {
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

async function removeBuilding(building) {
  const confirmed = window.confirm(
    `Bạn có chắc chắn muốn xóa giảng đường ${building.code} – ${building.name}?`
  );
  if (!confirmed || loading.value) return;

  loading.value = true;
  errorMessage.value = '';
  try {
    await buildingApi.remove(building.id);
    if (result.value.items.length === 1 && filters.page > 1) {
      filters.page -= 1;
    }
    await load();
  } catch (error) {
    handleError(error);
    loading.value = false;
  }
}

onMounted(load);
</script>

<template>
  <div class="blk">
    <h3>GIẢNG ĐƯỜNG &gt; TÌM KIẾM</h3>

    <AccountHeader v-if="authState.account" :account="authState.account" />

    <form class="fr" @submit.prevent="submitSearch">
      <label for="building-q">Từ khóa</label>
      <div class="ctl">
        <input id="building-q" v-model="filters.q" type="text" name="q" />
      </div>
    </form>

    <div class="btns">
      <button type="button" class="btn pri" :disabled="loading" @click="submitSearch">
        Tìm kiếm
      </button>
      <RouterLink class="btn" to="/admin/buildings/create">Thêm mới</RouterLink>
    </div>

    <div v-if="errorMessage" class="form-err" role="alert">{{ errorMessage }}</div>

    <div class="cnt-row">
      <p class="count">Số giảng đường tìm thấy: {{ total }}</p>
      <label for="building-per-page">
        Số dòng / trang
        <select
          id="building-per-page"
          v-model.number="filters.per_page"
          @change="changePageSize"
        >
          <option :value="10">10</option>
          <option :value="20">20</option>
        </select>
      </label>
    </div>

    <p v-if="loading" class="msg">Đang tải...</p>
    <table v-else class="lst">
      <thead>
        <tr>
          <th>STT</th>
          <th>Mã</th>
          <th>Tên giảng đường</th>
          <th>Số tầng</th>
          <th>Số phòng</th>
          <th>Ghi chú</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(building, index) in result.items" :key="building.id">
          <td>{{ (currentPage - 1) * filters.per_page + index + 1 }}</td>
          <td>{{ building.code }}</td>
          <td>{{ building.name }}</td>
          <td>{{ building.floors }}</td>
          <td>{{ building.room_count }}</td>
          <td :title="building.note">{{ shortNote(building.note) }}</td>
          <td class="act">
            <button type="button" class="btn" :disabled="loading" @click="removeBuilding(building)">
              Xóa
            </button>
          </td>
        </tr>
        <tr v-if="result.items.length === 0">
          <td colspan="7" class="center">Không có giảng đường nào.</td>
        </tr>
      </tbody>
    </table>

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
        <button type="button" :disabled="currentPage >= totalPages" @click="goTo(currentPage + 1)">
          ›
        </button>
      </div>
    </div>
  </div>
</template>
