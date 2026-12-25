<script setup>
import { onBeforeUnmount, reactive, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { ApiError, authApi } from '../services/api';

const step = ref(1);
const submitting = ref(false);
const generalError = ref('');
const registeredEmail = ref('');

const form = reactive({
  email: '',
  password: '',
  passwordConfirm: '',
  name: '',
});

const fieldErrors = reactive({
  email: '',
  password: '',
  password_confirm: '',
  name: '',
  avatar: '',
});

const avatarFile = ref(null);
const avatarPreviewUrl = ref('');
const fileInputRef = ref(null);

function clearErrors() {
  Object.keys(fieldErrors).forEach((key) => {
    fieldErrors[key] = '';
  });
  generalError.value = '';
}

function revokePreview() {
  if (avatarPreviewUrl.value) {
    URL.revokeObjectURL(avatarPreviewUrl.value);
    avatarPreviewUrl.value = '';
  }
}

function handleFileChange(event) {
  fieldErrors.avatar = '';
  const files = event.target?.files;
  const file = files && files.length > 0 ? files[0] : null;
  revokePreview();
  avatarFile.value = file;
  if (file) {
    avatarPreviewUrl.value = URL.createObjectURL(file);
  }
}

function clearAvatar() {
  revokePreview();
  avatarFile.value = null;
  fieldErrors.avatar = '';
  if (fileInputRef.value) {
    fileInputRef.value.value = '';
  }
}

function buildFormData() {
  const data = new FormData();
  data.append('email', form.email.trim());
  data.append('password', form.password);
  data.append('password_confirm', form.passwordConfirm);
  data.append('name', form.name.trim());
  if (avatarFile.value) {
    data.append('avatar', avatarFile.value);
  }
  return data;
}

function applyApiError(error) {
  if (error instanceof ApiError) {
    Object.keys(fieldErrors).forEach((key) => {
      fieldErrors[key] = error.errors?.[key] || '';
    });
    const hasFieldError = Object.values(fieldErrors).some((msg) => msg !== '');
    if (!hasFieldError) {
      generalError.value = error.message;
    }
    return hasFieldError;
  }
  generalError.value = 'Đã xảy ra lỗi không xác định.';
  return false;
}

async function handleConfirm() {
  if (submitting.value) return;
  clearErrors();
  submitting.value = true;
  try {
    await authApi.validateRegister(buildFormData());
    form.email = form.email.trim();
    form.name = form.name.trim();
    step.value = 2;
  } catch (error) {
    applyApiError(error);
  } finally {
    submitting.value = false;
  }
}

function handleEditAgain() {
  clearErrors();
  step.value = 1;
}

async function handleRegister() {
  if (submitting.value) return;
  clearErrors();
  submitting.value = true;
  try {
    const res = await authApi.submitRegister(buildFormData());
    registeredEmail.value = res.data?.email || form.email;
    step.value = 3;
  } catch (error) {
    const hasFieldError = applyApiError(error);
    if (hasFieldError) {
      step.value = 1;
    }
  } finally {
    submitting.value = false;
  }
}

onBeforeUnmount(() => {
  revokePreview();
});
</script>

<template>
  <div class="blk">
    <h3>USER &gt; ĐĂNG KÝ TÀI KHOẢN</h3>

    <form v-if="step === 1" novalidate @submit.prevent="handleConfirm">
      <h4 class="sub">1) NHẬP THÔNG TIN</h4>

      <div v-if="generalError" class="form-err" role="alert">
        {{ generalError }}
      </div>

      <div class="fr">
        <label for="reg-email">Email</label>
        <div class="ctl">
          <div v-if="fieldErrors.email" class="field-err">{{ fieldErrors.email }}</div>
          <input
            id="reg-email"
            v-model="form.email"
            type="text"
            name="email"
            autocomplete="email"
          />
        </div>
      </div>

      <div class="fr">
        <label for="reg-password">Mật khẩu</label>
        <div class="ctl">
          <div v-if="fieldErrors.password" class="field-err">{{ fieldErrors.password }}</div>
          <input
            id="reg-password"
            v-model="form.password"
            type="password"
            name="password"
            autocomplete="new-password"
          />
          <span class="hint">Từ 8 đến 32 ký tự, gồm cả chữ và số.</span>
        </div>
      </div>

      <div class="fr">
        <label for="reg-password-confirm">Nhập lại mật khẩu</label>
        <div class="ctl">
          <div v-if="fieldErrors.password_confirm" class="field-err">
            {{ fieldErrors.password_confirm }}
          </div>
          <input
            id="reg-password-confirm"
            v-model="form.passwordConfirm"
            type="password"
            name="password_confirm"
            autocomplete="new-password"
          />
        </div>
      </div>

      <div class="fr">
        <label for="reg-name">Tên hiển thị</label>
        <div class="ctl">
          <div v-if="fieldErrors.name" class="field-err">{{ fieldErrors.name }}</div>
          <input id="reg-name" v-model="form.name" type="text" name="name" />
        </div>
      </div>

      <div class="fr">
        <label for="reg-avatar">Avatar</label>
        <div class="ctl">
          <div v-if="fieldErrors.avatar" class="field-err">{{ fieldErrors.avatar }}</div>
          <input
            id="reg-avatar"
            ref="fileInputRef"
            type="file"
            name="avatar"
            accept=".jpg,.jpeg,.png,.gif,image/jpeg,image/png,image/gif"
            @change="handleFileChange"
          />
          <span class="hint">Không bắt buộc. Định dạng jpg, jpeg, png, gif; tối đa 2MB.</span>
          <div v-if="avatarFile" style="display: flex; align-items: center; gap: 10px; margin-top: 4px">
            <div class="img">
              <img :src="avatarPreviewUrl" :alt="avatarFile.name" />
            </div>
            <div>
              <div class="hint">{{ avatarFile.name }}</div>
              <button type="button" class="btn" style="margin-top: 4px" @click="clearAvatar">
                Bỏ chọn ảnh
              </button>
            </div>
          </div>
        </div>
      </div>

      <div class="btns">
        <button type="submit" class="btn pri" :disabled="submitting">
          {{ submitting ? 'Đang kiểm tra...' : 'Xác nhận' }}
        </button>
      </div>

      <p class="center">
        <RouterLink to="/login">Đăng nhập</RouterLink>
      </p>
    </form>

    <div v-else-if="step === 2">
      <h4 class="sub">2) XÁC NHẬN THÔNG TIN</h4>

      <div v-if="generalError" class="form-err" role="alert">
        {{ generalError }}
      </div>

      <div class="fr">
        <label for="confirm-email">Email</label>
        <div class="ctl">
          <input id="confirm-email" type="text" :value="form.email" readonly />
        </div>
      </div>

      <div class="fr">
        <label for="confirm-password">Mật khẩu</label>
        <div class="ctl">
          <input id="confirm-password" type="password" value="********" readonly />
        </div>
      </div>

      <div class="fr">
        <label for="confirm-password-2">Nhập lại mật khẩu</label>
        <div class="ctl">
          <input id="confirm-password-2" type="password" value="********" readonly />
        </div>
      </div>

      <div class="fr">
        <label for="confirm-name">Tên hiển thị</label>
        <div class="ctl">
          <input id="confirm-name" type="text" :value="form.name" readonly />
        </div>
      </div>

      <div class="fr">
        <label for="confirm-avatar">Avatar</label>
        <div id="confirm-avatar" class="ctl">
          <div v-if="avatarPreviewUrl" class="img">
            <img :src="avatarPreviewUrl" alt="Avatar xem trước" />
          </div>
          <span v-else class="hint">Không chọn (dùng ảnh mặc định)</span>
        </div>
      </div>

      <div class="btns">
        <button type="button" class="btn" :disabled="submitting" @click="handleEditAgain">
          Sửa lại
        </button>
        <button type="button" class="btn pri" :disabled="submitting" @click="handleRegister">
          {{ submitting ? 'Đang đăng ký...' : 'Đăng ký' }}
        </button>
      </div>
    </div>

    <div v-else>
      <h4 class="sub">3) HOÀN TẤT</h4>
      <p class="msg">
        Đăng ký thành công. Email kích hoạt đã được gửi tới <b>{{ registeredEmail }}</b>.
      </p>
      <p class="msg">
        Vui lòng bấm vào liên kết trong email trong vòng 24 giờ để kích hoạt tài khoản.
      </p>
      <p class="center">
        <RouterLink to="/login">Đến trang đăng nhập</RouterLink>
      </p>
    </div>
  </div>
</template>
