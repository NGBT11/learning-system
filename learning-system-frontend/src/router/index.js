import { createRouter, createWebHistory } from 'vue-router'
import LoginView from '../views/LoginView.vue'
import NotificationView from '../views/NotificationView.vue'
import OrganizationView from '../views/OrganizationView.vue'
import EmployeeView from '../views/EmployeeView.vue'
import ProgramView from '../views/ProgramView.vue'
import AppLayout from '../components/AppLayout.vue'
import GroupView from '../views/GroupView.vue'

const routes = [
  { path: '/login', name: 'Login', component: LoginView },
  {
    path: '/',
    component: AppLayout,
    meta: { requiresAuth: true },
    children: [
      { path: '', redirect: '/notifications' },
      { path: 'notifications', name: 'Notifications', component: NotificationView },
      { path: 'organizations', name: 'Organizations', component: OrganizationView },
	  { path: 'programs', name: 'Programs', component: ProgramView },
      { path: 'employees', name: 'Employees', component: EmployeeView },
	  { path: 'groups', name: 'Groups', component: GroupView },
    ]
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.beforeEach((to, from, next) => {
  const token = localStorage.getItem('auth_token')
  if (to.meta.requiresAuth && !token) {
    next('/login')
  } else {
    next()
  }
})

export default router