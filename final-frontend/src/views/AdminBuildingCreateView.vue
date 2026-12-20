<script setup>
import { onMounted, reactive, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import AccountHeader from '../components/AccountHeader.vue';
import { ApiError } from '../services/api';
import { buildingApi } from '../services/building';
import { authState, fetchSession, setAccount } from '../stores/auth';

const router = useRouter();

const step = ref(1);
const submitting = ref(false);
const generalError = ref('');

const form = reactive({ code: '', name: '', floors: '', note: '' });
const fieldErrors = reactive({ code: '', name: '', floors: '', note: '' });

function clearErrors() {
  Object.keys(fieldErrors).forEach((key) => {
    fieldErrors[key] = '';
  });
  generalError.value = '';
}

function validateClient() {
  clearErrors();
  let valid = true;

  const code = form.code.trim();
  if (code === '') {
    fieldErrors.code = 'Hãy nhập mã giảng đường.';
    valid = false;
  } else if (Array.from(code).length > 10) {
    fieldErrors.code = 'Không nhập quá 10 ký tự.';
    valid = false;
  } else if (!/^[A-Z0-9]+$/.test(code)) {
    fieldErrors.code = 'Mã chỉ gồm chữ in hoa và số.';
    valid = false;
  }

  const name = form.name.trim();
  if (name === '') {
    fieldErrors.name = 'Hãy nhập tên giảng đường.';
    valid = false;
  } else if (Array.from(name).length > 100) {
    fieldErrors.name = 'Không nhập quá 100 ký tự.';
    valid = false;
  }

  const floors = form.floors.trim();
  if (floors === '') {
    fieldErrors.floors = 'Hãy nhập số tầng.';
    valid = false;
  } else if (!/^\d+$/.test(floors) || Number(floors) < 1 || Number(floors) > 30) {
    fieldErrors.floors = 'Số tầng phải là số nguyên từ 1 đến 30.';
    valid = false;
  }

  if (Array.from(form.note.trim()).length > 500) {
    fieldErrors.note = 'Không nhập quá 500 ký tự.';
    valid = false;
  }

  if (valid) {
    form.code = code;
    form.name = name;
    form.note = form.note.trim();
  }
  return valid;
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
      fieldErrors[key] = error.errors?.[key] || '';
    });
  }
  generalError.value = error?.message || 'Đã xảy ra lỗi khi đăng ký giảng đường.';
}

function confirmInfo() {
  if (validateClient()) {
    step.value = 2;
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
    await buildingApi.create({
      code: form.code,
      name: form.name,
      floors: Number(form.floors),
      note: form.note,
    });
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

onMounted(async () => {
  if (!authState.account) {
    await fetchSession(true);
  }
});
</script>

<template>
  <div class="blk">
    <h3>GIẢNG ĐƯỜNG &gt; ĐĂNG KÝ</h3>

    <AccountHeader v-if="authState.account" :account="authState.account" />

    <form v-if="step === 1" @submit.prevent="confirmInfo">
      <h4 class="sub">1) NHẬP THÔNG TIN</h4>

      <div v-if="generalError" class="form-err" role="alert">{{ generalError }}</div>

      <div class="fr">
        <label for="code">Mã giảng đường</label>
        <div class="ctl">
          <div v-if="fieldErrors.code" class="field-err">{{ fieldErrors.code }}</div>
          <input id="code" v-model="form.code" type="text" name="code" />
        </div>
      </div>

      <div class="fr">
        <label for="name">Tên giảng đường</label>
        <div class="ctl">
          <div v-if="fieldErrors.name" class="field-err">{{ fieldErrors.name }}</div>
          <input id="name" v-model="form.name" type="text" name="name" />
        </div>
      </div>

      <div class="fr">
        <label for="floors">Số tầng</label>
        <div class="ctl">
          <div v-if="fieldErrors.floors" class="field-err">{{ fieldErrors.floors }}</div>
          <input id="floors" v-model="form.floors" type="text" name="floors" />
        </div>
      </div>

      <div class="fr">
        <label for="note">Ghi chú</label>
        <div class="ctl">
          <div v-if="fieldErrors.note" class="field-err">{{ fieldErrors.note }}</div>
          <textarea id="note" v-model="form.note" name="note" rows="5"></textarea>
        </div>
      </div>

      <div class="btns">
        <button type="submit" class="btn pri">Xác nhận</button>
      </div>
    </form>

    <div v-else-if="step === 2">
      <h4 class="sub">2) XÁC NHẬN THÔNG TIN</h4>

      <div v-if="generalError" class="form-err" role="alert">{{ generalError }}</div>

      <div class="fr">
        <label for="confirm-code">Mã giảng đường</label>
        <div class="ctl">
          <input id="confirm-code" type="text" :value="form.code" readonly />
        </div>
      </div>
      <div class="fr">
        <label for="confirm-name">Tên giảng đường</label>
        <div class="ctl">
          <input id="confirm-name" type="text" :value="form.name" readonly />
        </div>
      </div>
      <div class="fr">
        <label for="confirm-floors">Số tầng</label>
        <div class="ctl">
          <input id="confirm-floors" type="text" :value="form.floors" readonly />
        </div>
      </div>
      <div class="fr">
        <label for="confirm-note">Ghi chú</label>
        <div class="ctl">
          <textarea id="confirm-note" :value="form.note" rows="5" readonly></textarea>
        </div>
      </div>

      <div class="btns">
        <button type="button" class="btn" @click="editAgain">Sửa lại</button>
        <button type="button" class="btn pri" :disabled="submitting" @click="submit">
          {{ submitting ? 'Đang xử lý...' : 'Đăng ký' }}
        </button>
      </div>
    </div>

    <div v-else>
      <h4 class="sub">3) HOÀN TẤT</h4>
      <p class="msg">Bạn đã đăng ký thành công giảng đường.</p>
      <p class="center"><RouterLink to="/admin">Trở về trang chủ</RouterLink></p>
    </div>
  </div>
</template>
