<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import AccountHeader from '../components/AccountHeader.vue';
import { ApiError } from '../services/api';
import { classroomApi } from '../services/classroom';
import { authState, fetchSession, setAccount } from '../stores/auth';

const router = useRouter();

const options = ref({ buildings: [], devices: [] });
const step = ref(1);
const submitting = ref(false);
const generalError = ref('');
const form = reactive({
  room_no: '',
  building_id: '',
  seats: '',
  device_codes: [],
  available_flag: true,
});
const fieldErrors = reactive({
  room_no: '',
  building_id: '',
  seats: '',
  device_codes: '',
  available_flag: '',
});

const buildingName = computed(
  () => options.value.buildings.find((item) => item.id === Number(form.building_id))?.name || ''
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
  generalError.value = error?.message || 'Đã xảy ra lỗi khi đăng ký phòng học.';
}

function validateClient() {
  clearErrors();
  let valid = true;
  const roomNumber = form.room_no.trim();
  if (!roomNumber) {
    fieldErrors.room_no = 'Hãy nhập số phòng.';
    valid = false;
  } else if (Array.from(roomNumber).length > 20) {
    fieldErrors.room_no = 'Không nhập quá 20 ký tự.';
    valid = false;
  } else if (!/^[A-Za-z0-9-]+$/.test(roomNumber)) {
    fieldErrors.room_no = 'Số phòng chỉ gồm chữ, số và dấu gạch ngang.';
    valid = false;
  }

  if (!form.building_id) {
    fieldErrors.building_id = 'Hãy chọn giảng đường.';
    valid = false;
  }

  const seats = form.seats.trim();
  if (!seats) {
    fieldErrors.seats = 'Hãy nhập số chỗ ngồi.';
    valid = false;
  } else if (!/^\d+$/.test(seats) || Number(seats) < 1 || Number(seats) > 500) {
    fieldErrors.seats = 'Số chỗ ngồi phải là số nguyên từ 1 đến 500.';
    valid = false;
  }
  return valid;
}

function payload() {
  return {
    room_no: form.room_no,
    building_id: Number(form.building_id),
    seats: Number(form.seats),
    device_codes: form.device_codes,
    available_flag: form.available_flag ? 1 : 0,
  };
}

async function confirmInfo() {
  if (!validateClient() || submitting.value) return;
  submitting.value = true;
  try {
    await classroomApi.validate(payload());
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
    await classroomApi.create(payload());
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
    options.value = await classroomApi.options();
  } catch (error) {
    handleError(error);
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
    <h3>PHÒNG HỌC &gt; ĐĂNG KÝ</h3>
    <AccountHeader v-if="authState.account" :account="authState.account" />

    <form v-if="step === 1" @submit.prevent="confirmInfo">
      <h4 class="sub">1) NHẬP THÔNG TIN</h4>
      <div v-if="generalError" class="form-err" role="alert">{{ generalError }}</div>

      <div class="fr">
        <label for="classroom-room-no">Số phòng</label>
        <div class="ctl">
          <div v-if="fieldErrors.room_no" class="field-err">{{ fieldErrors.room_no }}</div>
          <input id="classroom-room-no" v-model="form.room_no" type="text" maxlength="20" />
        </div>
      </div>

      <div class="fr">
        <label for="classroom-building">Giảng đường</label>
        <div class="ctl">
          <div v-if="fieldErrors.building_id" class="field-err">{{ fieldErrors.building_id }}</div>
          <select id="classroom-building" v-model="form.building_id">
            <option value="">Chọn giảng đường</option>
            <option
              v-for="building in options.buildings"
              :key="building.id"
              :value="String(building.id)"
            >
              {{ building.name }}
            </option>
          </select>
        </div>
      </div>

      <div class="fr">
        <label for="classroom-seats">Số chỗ ngồi</label>
        <div class="ctl">
          <div v-if="fieldErrors.seats" class="field-err">{{ fieldErrors.seats }}</div>
          <input
            id="classroom-seats"
            v-model="form.seats"
            type="text"
            inputmode="numeric"
            maxlength="3"
          />
        </div>
      </div>

      <div class="fr">
        <label>Thiết bị đi kèm</label>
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

      <div class="fr">
        <label for="classroom-available">Khả dụng</label>
        <div class="ctl">
          <label class="opt">
            <input id="classroom-available" v-model="form.available_flag" type="checkbox" />
            Đang khả dụng
          </label>
        </div>
      </div>

      <div class="btns">
        <button type="submit" class="btn pri" :disabled="submitting || options.buildings.length === 0">
          {{ submitting ? 'Đang kiểm tra...' : 'Xác nhận' }}
        </button>
      </div>
    </form>

    <div v-else-if="step === 2">
      <h4 class="sub">2) XÁC NHẬN THÔNG TIN</h4>
      <div v-if="generalError" class="form-err" role="alert">{{ generalError }}</div>

      <div class="fr">
        <label>Số phòng</label>
        <div class="ctl"><span>{{ form.room_no }}</span></div>
      </div>
      <div class="fr">
        <label>Giảng đường</label>
        <div class="ctl"><span>{{ buildingName }}</span></div>
      </div>
      <div class="fr">
        <label>Số chỗ ngồi</label>
        <div class="ctl"><span>{{ form.seats }}</span></div>
      </div>
      <div class="fr">
        <label>Thiết bị đi kèm</label>
        <div class="ctl"><span>{{ deviceNames.join(', ') || 'Không có' }}</span></div>
      </div>
      <div class="fr">
        <label>Khả dụng</label>
        <div class="ctl"><span>{{ form.available_flag ? 'Đang khả dụng' : 'Không khả dụng' }}</span></div>
      </div>

      <div class="btns">
        <button type="button" class="btn" :disabled="submitting" @click="editAgain">Sửa lại</button>
        <button type="button" class="btn pri" :disabled="submitting" @click="submit">
          {{ submitting ? 'Đang xử lý...' : 'Đăng ký' }}
        </button>
      </div>
    </div>

    <div v-else>
      <h4 class="sub">3) HOÀN TẤT</h4>
      <p class="msg">Bạn đã đăng ký thành công phòng học.</p>
      <p class="center"><RouterLink to="/admin">Trở về trang chủ</RouterLink></p>
    </div>
  </div>
</template>
