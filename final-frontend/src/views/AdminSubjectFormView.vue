<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import AccountHeader from '../components/AccountHeader.vue';
import { ApiError } from '../services/api';
import { subjectApi } from '../services/subject';
import { authState, fetchSession, setAccount } from '../stores/auth';

const route = useRoute();
const router = useRouter();
const subjectId = route.params.id ? String(route.params.id) : null;
const isEdit = computed(() => subjectId !== null);
const pageTitle = computed(() => (isEdit.value ? 'MÔN HỌC > SỬA' : 'MÔN HỌC > ĐĂNG KÝ'));
const actionLabel = computed(() => (isEdit.value ? 'Cập nhật' : 'Đăng ký'));
const completionMessage = computed(() =>
  isEdit.value ? 'Bạn đã cập nhật thành công môn học.' : 'Bạn đã đăng ký thành công môn học.'
);
const options = ref({ school_years: [], semesters: [], devices: [] });
const step = ref(1);
const loading = ref(true);
const submitting = ref(false);
const generalError = ref('');
const form = reactive({
  school_year_code: '',
  semester_code: '',
  name: '',
  teacher_name: '',
  credits: '',
  student_count: '',
  exam_type: '',
  description: '',
  device_codes: [],
});
const fieldErrors = reactive({
  school_year_code: '',
  semester_code: '',
  name: '',
  teacher_name: '',
  credits: '',
  student_count: '',
  exam_type: '',
  description: '',
  device_codes: '',
});
const examTypes = [
  { value: 1, label: 'Tự luận' },
  { value: 2, label: 'Trắc nghiệm' },
  { value: 3, label: 'Vấn đáp' },
  { value: 4, label: 'Thực hành' },
  { value: 5, label: 'Đồ án / Bài tập lớn' },
];

const schoolYearName = computed(
  () => options.value.school_years.find((year) => year.code === form.school_year_code)?.name || ''
);
const semesterName = computed(
  () => options.value.semesters.find((semester) => semester.code === form.semester_code)?.name || ''
);
const examTypeName = computed(
  () => examTypes.find((type) => type.value === Number(form.exam_type))?.label || ''
);
const deviceNames = computed(() =>
  options.value.devices
    .filter((device) => form.device_codes.includes(device.code))
    .map((device) => device.name)
);

function clearErrors() {
  Object.keys(fieldErrors).forEach((key) => {
    fieldErrors[key] = '';
  });
  generalError.value = '';
}

function handleError(error) {
  if (error instanceof ApiError && error.status === 404 && isEdit.value) {
    router.replace('/admin/subjects');
    return;
  }
  if (error instanceof ApiError && (error.status === 401 || error.status === 403)) {
    if (error.status === 401) {
      setAccount(null);
      router.replace('/login');
    } else {
      router.replace('/user');
    }
    return;
  }
  if (error instanceof ApiError && error.errors) {
    Object.keys(fieldErrors).forEach((key) => {
      fieldErrors[key] = error.errors[key] || '';
    });
  }
  generalError.value = error?.message || 'Đã xảy ra lỗi khi lưu thông tin môn học.';
}

function validateClient() {
  clearErrors();
  let valid = true;
  const requiredText = [
    ['school_year_code', 'Hãy chọn năm học.'],
    ['semester_code', 'Hãy chọn kỳ học.'],
    ['name', 'Hãy nhập tên môn học.'],
    ['teacher_name', 'Hãy nhập giáo viên phụ trách.'],
    ['credits', 'Hãy chọn số tín chỉ.'],
    ['student_count', 'Hãy nhập số sinh viên.'],
    ['exam_type', 'Hãy chọn hình thức thi.'],
    ['description', 'Hãy nhập thông tin ngắn gọn.'],
  ];
  requiredText.forEach(([field, message]) => {
    if (String(form[field]).trim() === '') {
      fieldErrors[field] = message;
      valid = false;
    }
  });
  if (Array.from(form.name.trim()).length > 100) {
    fieldErrors.name = 'Không nhập quá 100 ký tự.';
    valid = false;
  }
  if (Array.from(form.teacher_name.trim()).length > 100) {
    fieldErrors.teacher_name = 'Không nhập quá 100 ký tự.';
    valid = false;
  }
  if (form.credits && ![1, 2, 3, 4, 5, 6].includes(Number(form.credits))) {
    fieldErrors.credits = 'Hãy chọn số tín chỉ.';
    valid = false;
  }
  const studentCount = String(form.student_count).trim();
  if (
    studentCount
    && (!/^\d+$/.test(studentCount) || Number(studentCount) < 1 || Number(studentCount) > 1000)
  ) {
    fieldErrors.student_count = 'Số sinh viên phải là số nguyên từ 1 đến 1000.';
    valid = false;
  }
  if (form.exam_type && !examTypes.some((type) => type.value === Number(form.exam_type))) {
    fieldErrors.exam_type = 'Hãy chọn hình thức thi.';
    valid = false;
  }
  if (Array.from(form.description.trim()).length > 500) {
    fieldErrors.description = 'Không nhập quá 500 ký tự.';
    valid = false;
  }
  return valid;
}

function payload() {
  return {
    school_year_code: form.school_year_code,
    semester_code: form.semester_code,
    name: form.name,
    teacher_name: form.teacher_name,
    credits: Number(form.credits),
    student_count: Number(form.student_count),
    exam_type: Number(form.exam_type),
    description: form.description,
    device_codes: form.device_codes,
  };
}

async function confirmInfo() {
  if (!validateClient() || submitting.value) return;
  submitting.value = true;
  try {
    await subjectApi.validate(payload());
    step.value = 2;
  } catch (error) {
    handleError(error);
  } finally {
    submitting.value = false;
  }
}

function editAgain() {
  clearErrors();
  step.value = 1;
}

async function submit() {
  if (submitting.value) return;
  submitting.value = true;
  clearErrors();
  try {
    if (isEdit.value) {
      await subjectApi.update(subjectId, payload());
    } else {
      await subjectApi.create(payload());
    }
    step.value = 3;
  } catch (error) {
    handleError(error);
    if (Object.values(fieldErrors).some((message) => message !== '')) {
      step.value = 1;
    }
  } finally {
    submitting.value = false;
  }
}

async function initialize() {
  try {
    options.value = await subjectApi.options();
    if (isEdit.value) {
      const subject = await subjectApi.get(subjectId);
      form.school_year_code = subject.school_year_code;
      form.semester_code = subject.semester_code;
      form.name = subject.name;
      form.teacher_name = subject.teacher_name;
      form.credits = String(subject.credits);
      form.student_count = String(subject.student_count);
      form.exam_type = String(subject.exam_type);
      form.description = subject.description;
      form.device_codes = subject.device_codes;
    }
  } catch (error) {
    handleError(error);
  } finally {
    loading.value = false;
  }
}

onMounted(async () => {
  if (!authState.account) {
    await fetchSession(true);
  }
  await initialize();
});
</script>

<template>
  <div class="blk">
    <h3>{{ pageTitle }}</h3>
    <AccountHeader v-if="authState.account" :account="authState.account" />
    <p v-if="loading" class="msg">Đang tải thông tin môn học...</p>

    <form v-else-if="step === 1" @submit.prevent="confirmInfo">
      <h4 class="sub">1) NHẬP THÔNG TIN</h4>
      <div v-if="generalError" class="form-err" role="alert">{{ generalError }}</div>

      <div class="fr">
        <label for="subject-form-year">Năm học</label>
        <div class="ctl">
          <div v-if="fieldErrors.school_year_code" class="field-err">{{ fieldErrors.school_year_code }}</div>
          <select id="subject-form-year" v-model="form.school_year_code">
            <option value="">Chọn năm học</option>
            <option v-for="year in options.school_years" :key="year.code" :value="year.code">
              {{ year.name }}
            </option>
          </select>
        </div>
      </div>
      <div class="fr">
        <label for="subject-form-semester">Kỳ học</label>
        <div class="ctl">
          <div v-if="fieldErrors.semester_code" class="field-err">{{ fieldErrors.semester_code }}</div>
          <select id="subject-form-semester" v-model="form.semester_code">
            <option value="">Chọn kỳ học</option>
            <option
              v-for="semester in options.semesters"
              :key="semester.code"
              :value="semester.code"
            >
              {{ semester.name }}
            </option>
          </select>
        </div>
      </div>
      <div class="fr">
        <label for="subject-form-name">Tên môn học</label>
        <div class="ctl">
          <div v-if="fieldErrors.name" class="field-err">{{ fieldErrors.name }}</div>
          <input id="subject-form-name" v-model="form.name" type="text" maxlength="100" />
        </div>
      </div>
      <div class="fr">
        <label for="subject-form-teacher">Giáo viên phụ trách</label>
        <div class="ctl">
          <div v-if="fieldErrors.teacher_name" class="field-err">{{ fieldErrors.teacher_name }}</div>
          <input id="subject-form-teacher" v-model="form.teacher_name" type="text" maxlength="100" />
        </div>
      </div>
      <div class="fr">
        <label for="subject-form-credits">Số tín chỉ</label>
        <div class="ctl">
          <div v-if="fieldErrors.credits" class="field-err">{{ fieldErrors.credits }}</div>
          <select id="subject-form-credits" v-model="form.credits">
            <option value="">Chọn số tín chỉ</option>
            <option v-for="credit in [1, 2, 3, 4, 5, 6]" :key="credit" :value="String(credit)">
              {{ credit }}
            </option>
          </select>
        </div>
      </div>
      <div class="fr">
        <label for="subject-form-students">Số sinh viên</label>
        <div class="ctl">
          <div v-if="fieldErrors.student_count" class="field-err">{{ fieldErrors.student_count }}</div>
          <input
            id="subject-form-students"
            v-model="form.student_count"
            type="text"
            inputmode="numeric"
            maxlength="4"
          />
        </div>
      </div>
      <div class="fr">
        <label for="subject-form-exam">Hình thức thi</label>
        <div class="ctl">
          <div v-if="fieldErrors.exam_type" class="field-err">{{ fieldErrors.exam_type }}</div>
          <select id="subject-form-exam" v-model="form.exam_type">
            <option value="">Chọn hình thức thi</option>
            <option v-for="type in examTypes" :key="type.value" :value="String(type.value)">
              {{ type.label }}
            </option>
          </select>
        </div>
      </div>
      <div class="fr">
        <label for="subject-form-description">Thông tin ngắn gọn</label>
        <div class="ctl">
          <div v-if="fieldErrors.description" class="field-err">{{ fieldErrors.description }}</div>
          <textarea
            id="subject-form-description"
            v-model="form.description"
            rows="4"
            maxlength="500"
          ></textarea>
        </div>
      </div>
      <div class="fr">
        <label>Thiết bị yêu cầu</label>
        <div class="ctl">
          <div v-if="fieldErrors.device_codes" class="field-err">{{ fieldErrors.device_codes }}</div>
          <div class="check-list check-list-column">
            <label v-for="device in options.devices" :key="device.code" class="opt">
              <input v-model="form.device_codes" type="checkbox" :value="device.code" />
              {{ device.name }}
            </label>
            <span v-if="options.devices.length === 0" class="hint">Chưa có thiết bị trong danh mục.</span>
          </div>
        </div>
      </div>
      <div class="btns">
        <button type="submit" class="btn pri" :disabled="submitting || options.school_years.length === 0 || options.semesters.length === 0">
          {{ submitting ? 'Đang kiểm tra...' : 'Xác nhận' }}
        </button>
        <RouterLink class="btn" to="/admin/subjects">Hủy</RouterLink>
      </div>
    </form>

    <div v-else-if="step === 2">
      <h4 class="sub">2) XÁC NHẬN THÔNG TIN</h4>
      <div v-if="generalError" class="form-err" role="alert">{{ generalError }}</div>
      <div class="fr"><label>Năm học</label><div class="ctl">{{ schoolYearName }}</div></div>
      <div class="fr"><label>Kỳ học</label><div class="ctl">{{ semesterName }}</div></div>
      <div class="fr"><label>Tên môn học</label><div class="ctl">{{ form.name }}</div></div>
      <div class="fr"><label>Giáo viên phụ trách</label><div class="ctl">{{ form.teacher_name }}</div></div>
      <div class="fr"><label>Số tín chỉ</label><div class="ctl">{{ form.credits }}</div></div>
      <div class="fr"><label>Số sinh viên</label><div class="ctl">{{ form.student_count }}</div></div>
      <div class="fr"><label>Hình thức thi</label><div class="ctl">{{ examTypeName }}</div></div>
      <div class="fr"><label>Thông tin ngắn gọn</label><div class="ctl">{{ form.description }}</div></div>
      <div class="fr"><label>Thiết bị yêu cầu</label><div class="ctl">{{ deviceNames.join(', ') || 'Không có' }}</div></div>
      <div class="btns">
        <button type="button" class="btn" :disabled="submitting" @click="editAgain">Sửa lại</button>
        <button type="button" class="btn pri" :disabled="submitting" @click="submit">
          {{ submitting ? 'Đang xử lý...' : actionLabel }}
        </button>
      </div>
    </div>

    <div v-else>
      <h4 class="sub">3) HOÀN TẤT</h4>
      <p class="msg">{{ completionMessage }}</p>
      <p class="center"><RouterLink to="/admin">Trở về trang chủ</RouterLink></p>
      <p class="center"><RouterLink to="/admin/subjects">Trở về danh sách môn học</RouterLink></p>
    </div>
  </div>
</template>
