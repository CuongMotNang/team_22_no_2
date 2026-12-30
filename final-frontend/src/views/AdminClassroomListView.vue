<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import AccountHeader from '../components/AccountHeader.vue';
import { ApiError } from '../services/api';
import { classroomApi } from '../services/classroom';
import { authState, setAccount } from '../stores/auth';

const router = useRouter();

const filters = reactive({
  building_id: '',
  min_seats: '',
  available: [],
  q: '',
  page: 1,
  per_page: 10,
});
const options = ref({ buildings: [], devices: [] });
const result = ref({
  items: [],
  pagination: { page: 1, per_page: 10, total: 0, total_pages: 1 },
});
const loading = ref(false);
const errorMessage = ref('');
const fieldErrors = reactive({ min_seats: '' });

const totalPages = computed(() => result.value.pagination.total_pages);
const currentPage = computed(() => result.value.pagination.page);
const pages = computed(() => {
  const start = Math.max(1, currentPage.value - 2);
  const end = Math.min(totalPages.value, currentPage.value + 2);
  return Array.from({ length: end - start + 1 }, (_, index) => start + index);
});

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
  fieldErrors.min_seats = error instanceof ApiError ? error.errors?.min_seats || '' : '';
  errorMessage.value = error?.message || 'Không thể tải danh sách phòng học.';
}

async function load() {
  loading.value = true;
  errorMessage.value = '';
  fieldErrors.min_seats = '';
  try {
    result.value = await classroomApi.search(filters);
  } catch (error) {
    handleError(error);
  } finally {
    loading.value = false;
  }
}

async function initialize() {
  loading.value = true;
  errorMessage.value = '';
  try {
    options.value = await classroomApi.options();
    result.value = await classroomApi.search(filters);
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

async function removeClassroom(classroom) {
  const confirmed = window.confirm(
    `Bạn có chắc chắn muốn xóa phòng học ${classroom.room_no} – ${classroom.building_name}?`
  );
  if (!confirmed || loading.value) return;

  loading.value = true;
  errorMessage.value = '';
  try {
    await classroomApi.remove(classroom.id);
    if (result.value.items.length === 1 && filters.page > 1) {
      filters.page -= 1;
    }
    await load();
  } catch (error) {
    handleError(error);
    loading.value = false;
  }
}

onMounted(initialize);
</script>

<template>
  <div class="blk">
    <h3>PHÒNG HỌC &gt; TÌM KIẾM</h3>
    <AccountHeader v-if="authState.account" :account="authState.account" />

    <form class="fr" @submit.prevent="submitSearch">
      <label for="classroom-building">Giảng đường</label>
      <div class="ctl">
        <select id="classroom-building" v-model="filters.building_id">
          <option value="">Tất cả giảng đường</option>
          <option v-for="building in options.buildings" :key="building.id" :value="String(building.id)">
            {{ building.name }}
          </option>
        </select>
      </div>

      <label for="classroom-min-seats">Số chỗ ngồi tối thiểu</label>
      <div class="ctl">
        <div v-if="fieldErrors.min_seats" class="field-err">{{ fieldErrors.min_seats }}</div>
        <input id="classroom-min-seats" v-model="filters.min_seats" type="text" inputmode="numeric" />
      </div>

      <label>Khả dụng</label>
      <div class="ctl check-list">
        <label class="opt">
          <input v-model="filters.available" type="checkbox" value="1" />
          Khả dụng
        </label>
        <label class="opt">
          <input v-model="filters.available" type="checkbox" value="0" />
          Không khả dụng
        </label>
      </div>

      <label for="classroom-q">Từ khóa</label>
      <div class="ctl">
        <input id="classroom-q" v-model="filters.q" type="text" />
      </div>
    </form>

    <div class="btns">
      <button type="button" class="btn pri" :disabled="loading" @click="submitSearch">
        Tìm kiếm
      </button>
      <RouterLink class="btn" to="/admin/classrooms/create">Thêm mới</RouterLink>
    </div>

    <div v-if="errorMessage" class="form-err" role="alert">{{ errorMessage }}</div>

    <div class="cnt-row">
      <p class="count">Số phòng học tìm thấy: {{ result.pagination.total }}</p>
      <label for="classroom-per-page">
        Số dòng / trang
        <select
          id="classroom-per-page"
          v-model.number="filters.per_page"
          :disabled="loading"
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
            <th>Số phòng</th>
            <th>Giảng đường</th>
            <th>Số chỗ ngồi</th>
            <th>Thiết bị đi kèm</th>
            <th>Khả dụng</th>
            <th>Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(classroom, index) in result.items" :key="classroom.id">
            <td>{{ (currentPage - 1) * filters.per_page + index + 1 }}</td>
            <td>{{ classroom.room_no }}</td>
            <td>{{ classroom.building_name }}</td>
            <td>{{ classroom.seats }}</td>
            <td>{{ classroom.devices || '—' }}</td>
            <td>{{ classroom.available_flag === 1 ? 'Khả dụng' : 'Không khả dụng' }}</td>
            <td class="act">
              <button
                type="button"
                class="btn"
                :disabled="loading"
                @click="removeClassroom(classroom)"
              >
                Xóa
              </button>
              <RouterLink
                class="btn"
                :to="{ name: 'admin-classrooms-edit', params: { id: classroom.id } }"
              >
                Sửa
              </RouterLink>
            </td>
          </tr>
          <tr v-if="result.items.length === 0">
            <td colspan="7" class="center">Không có phòng học nào.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="pg">
      <span>Trang {{ currentPage }} / {{ totalPages }}</span>
      <div class="pn">
        <button type="button" :disabled="currentPage <= 1 || loading" @click="goTo(currentPage - 1)">
          ‹
        </button>
        <button
          v-for="page in pages"
          :key="page"
          type="button"
          :class="{ on: page === currentPage }"
          :disabled="loading"
          @click="goTo(page)"
        >
          {{ page }}
        </button>
        <button
          type="button"
          :disabled="currentPage >= totalPages || loading"
          @click="goTo(currentPage + 1)"
        >
          ›
        </button>
      </div>
    </div>
  </div>
</template>
