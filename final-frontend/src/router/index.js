import { createRouter, createWebHistory } from 'vue-router';
import { fetchSession } from '../stores/auth';
import LoginView from '../views/LoginView.vue';
import ForgotPasswordView from '../views/ForgotPasswordView.vue';
import RegisterView from '../views/RegisterView.vue';
import ActivateView from '../views/ActivateView.vue';
import AdminHomeView from '../views/AdminHomeView.vue';
import AdminUserListView from '../views/AdminUserListView.vue';
import UserHomeView from '../views/UserHomeView.vue';
import PlaceholderView from '../views/PlaceholderView.vue';
import AdminBuildingListView from '../views/AdminBuildingListView.vue';
import AdminBuildingCreateView from '../views/AdminBuildingCreateView.vue';
import AdminClassroomListView from '../views/AdminClassroomListView.vue';
import AdminClassroomCreateView from '../views/AdminClassroomCreateView.vue';
import AdminClassroomEditView from '../views/AdminClassroomEditView.vue';
import AdminSubjectListView from '../views/AdminSubjectListView.vue';
import AdminSubjectFormView from '../views/AdminSubjectFormView.vue';

const routes = [
  {
    path: '/',
    redirect: '/login',
  },
  {
    path: '/login',
    name: 'login',
    component: LoginView,
    meta: {
      screenTitle: 'No1. Login + Home',
      guestOnly: true,
    },
  },
  {
    path: '/forgot-password',
    name: 'forgot-password',
    component: ForgotPasswordView,
    meta: {
      screenTitle: 'No1. QUÊN MẬT KHẨU (USER)',
      guestOnly: true,
    },
  },
  {
    path: '/register',
    name: 'register',
    component: RegisterView,
    meta: {
      screenTitle: 'No12. [User] Đăng ký',
      registerGuestOnly: true,
    },
  },
  {
    path: '/activate',
    name: 'activate',
    component: ActivateView,
    meta: {
      screenTitle: 'No13. [User] Kích hoạt email',
    },
  },
  {
    path: '/admin',
    name: 'admin-home',
    component: AdminHomeView,
    meta: {
      screenTitle: 'No1. Login + Home — TRANG CHỦ (ADMIN)',
      role: 'admin',
    },
  },
  {
    path: '/admin/users',
    name: 'admin-users',
    component: AdminUserListView,
    meta: {
      screenTitle: 'No11. [Admin] Quản lý user > tìm kiếm',
      role: 'admin',
    },
  },
  {
    path: '/admin/buildings',
    name: 'admin-buildings',
    component: AdminBuildingListView,
    meta: {
      screenTitle: 'No2. [Admin] Giảng đường > tìm kiếm',
      role: 'admin',
    },
  },
  {
    path: '/admin/buildings/create',
    name: 'admin-buildings-create',
    component: AdminBuildingCreateView,
    meta: {
      screenTitle: 'No3. [Admin] Giảng đường > Đăng ký',
      role: 'admin',
    },
  },
  {
    path: '/admin/classrooms',
    name: 'admin-classrooms',
    component: AdminClassroomListView,
    meta: {
      screenTitle: 'No5. [Admin] Phòng học > tìm kiếm',
      role: 'admin',
    },
  },
  {
    path: '/admin/classrooms/create',
    name: 'admin-classrooms-create',
    component: AdminClassroomCreateView,
    meta: {
      screenTitle: 'No6. [Admin] Phòng học > Đăng ký',
      role: 'admin',
    },
  },
  {
    path: '/admin/classrooms/:id/edit',
    name: 'admin-classrooms-edit',
    component: AdminClassroomEditView,
    meta: {
      screenTitle: 'No7. [Admin] Phòng học > Sửa',
      role: 'admin',
    },
  },
  {
    path: '/admin/subjects',
    name: 'admin-subjects',
    component: AdminSubjectListView,
    meta: {
      screenTitle: 'No8. [Admin] Môn học > tìm kiếm',
      role: 'admin',
    },
  },
  {
    path: '/admin/subjects/:id/edit',
    name: 'admin-subjects-edit',
    component: AdminSubjectFormView,
    meta: {
      screenTitle: 'No10. [Admin] Môn học > Sửa',
      role: 'admin',
    },
  },
  {
    path: '/admin/subjects/create',
    name: 'admin-subjects-create',
    component: AdminSubjectFormView,
    meta: {
      screenTitle: 'No9. [Admin] Môn học > Đăng ký',
      role: 'admin',
    },
  },
  {
    path: '/user',
    name: 'user-home',
    component: UserHomeView,
    meta: {
      screenTitle: 'No1. Login + Home — TRANG CHỦ (USER)',
      role: 'user',
    },
  },
  {
    path: '/user/timetables',
    name: 'user-timetables',
    component: PlaceholderView,
    meta: {
      screenTitle: 'No15. [User] Thời khóa biểu > tìm kiếm',
      note: 'Màn hình này do thành viên C phụ trách (mốc T4).',
      role: 'user',
    },
  },
  {
    path: '/user/timetables/create',
    name: 'user-timetables-create',
    component: PlaceholderView,
    meta: {
      screenTitle: 'No16. [User] Thời khóa biểu > Đăng ký',
      note: 'Màn hình này do thành viên C phụ trách (mốc T4).',
      role: 'user',
    },
  },
  {
    path: '/user/profile',
    name: 'user-profile',
    component: PlaceholderView,
    meta: {
      screenTitle: 'No14. [User] Hồ sơ',
      note: 'Chức năng Hồ sơ cá nhân thuộc mốc Tuần 5 (T5) của người A.',
      role: 'user',
    },
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/login',
  },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

router.beforeEach(async (to) => {
  const account = await fetchSession(true);
  const requiredRole = to.meta?.role;

  if (requiredRole) {
    if (!account) {
      return '/login';
    }
    if (account.role !== requiredRole) {
      return account.role === 'admin' ? '/admin' : '/user';
    }
    return true;
  }

  if (to.meta?.registerGuestOnly && account) {
    return account.role === 'admin' ? '/admin' : '/user/profile';
  }

  if (to.meta?.guestOnly && account) {
    return account.role === 'admin' ? '/admin' : '/user';
  }

  return true;
});

export default router;
