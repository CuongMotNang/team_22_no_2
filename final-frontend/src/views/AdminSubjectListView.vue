<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import AccountHeader from '../components/AccountHeader.vue';
import { ApiError } from '../services/api';
import { subjectApi } from '../services/subject';
import { authState, setAccount } from '../stores/auth';

const router = useRouter();
const filters = reactive({
  school_year_code: '',
  semester_code: '',
  q: '',
  page: 1,
  per_page: 10,
});
const options = ref({ school_years: [], semesters: [] });
const result = ref({
  items: [],
  pagination: { page: 1, per_page: 10, total: 0, total_pages: 1 },
});
const loading = ref(false);
const errorMessage = ref('');

const currentPage = computed(() => result.value.pagination.page);
const totalPages = computed(() => result.value.pagination.total_pages);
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
  errorMessage.value = error?.message || 'Không thể tải danh sách môn học.';
}

async function load() {
  loading.value = true;
  errorMessage.value = '';
  try {
    result.value = await subjectApi.search(filters);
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
    options.value = await subjectApi.options();
    result.value = await subjectApi.search(filters);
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

async function removeSubject(subject) {
  const label = `${subject.name} (${subject.semester_name}, ${subject.school_year_name})`;
  if (!window.confirm(`Bạn có chắc chắn muốn xóa môn học ${label}?`) || loading.value) return;

  loading.value = true;
  errorMessage.value = '';
  try {
    await subjectApi.remove(subject.id);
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
    <h3>MÔN HỌC &gt; TÌM KIẾM</h3>
    <AccountHeader v-if="authState.account" :account="authState.account" />

    <form class="fr" @submit.prevent="submitSearch">
      <label for="subject-school-year">Năm học</label>
      <div class="ctl">
        <select id="subject-school-year" v-model="filters.school_year_code">
          <option value="">Tất cả năm học</option>
          <option v-for="year in options.school_years" :key="year.code" :value="year.code">
            {{ year.name }}
          </option>
        </select>
      </div>
      <label for="subject-semester">Kỳ học</label>
      <div class="ctl">
        <select id="subject-semester" v-model="filters.semester_code">
          <option value="">Tất cả kỳ học</option>
          <option v-for="semester in options.semesters" :key="semester.code" :value="semester.code">
            {{ semester.name }}
          </option>
        </select>
      </div>
      <label for="subject-q">Từ khóa</label>
      <div class="ctl">
        <input id="subject-q" v-model="filters.q" type="text" maxlength="100" />
      </div>
    </form>

    <div class="btns">
      <button type="button" class="btn pri" :disabled="loading" @click="submitSearch">
        Tìm kiếm
      </button>
      <RouterLink class="btn" to="/admin/subjects/create">Thêm mới</RouterLink>
    </div>

    <div v-if="errorMessage" class="form-err" role="alert">{{ errorMessage }}</div>

    <div class="cnt-row">
      <p class="count">Số môn học tìm thấy: {{ result.pagination.total }}</p>
      <label for="subject-per-page">
        Số dòng / trang
        <select
          id="subject-per-page"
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
            <th>Năm học</th>
            <th>Kỳ học</th>
            <th>Tên môn học</th>
            <th>Giáo viên phụ trách</th>
            <th>Số tín chỉ</th>
            <th>Số SV</th>
            <th>Hình thức thi</th>
            <th>Thiết bị yêu cầu</th>
            <th>Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(subject, index) in result.items" :key="subject.id">
            <td>{{ (currentPage - 1) * filters.per_page + index + 1 }}</td>
            <td>{{ subject.school_year_name }}</td>
            <td>{{ subject.semester_name }}</td>
            <td>{{ subject.name }}</td>
            <td>{{ subject.teacher_name }}</td>
            <td>{{ subject.credits }}</td>
            <td>{{ subject.student_count }}</td>
            <td>{{ subject.exam_type_name }}</td>
            <td>{{ subject.devices || '—' }}</td>
            <td class="act">
              <button
                type="button"
                class="btn"
                :disabled="loading"
                @click="removeSubject(subject)"
              >
                Xóa
              </button>
              <RouterLink
                class="btn"
                :to="{ name: 'admin-subjects-edit', params: { id: subject.id } }"
              >
                Sửa
              </RouterLink>
            </td>
          </tr>
          <tr v-if="result.items.length === 0">
            <td colspan="10" class="center">Không có môn học nào.</td>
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
