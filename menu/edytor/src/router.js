import { createRouter, createWebHistory } from 'vue-router'
import { useAuth } from './stores/auth'
import LoginView from './views/LoginView.vue'
import AppShell from './components/AppShell.vue'
import ScreensView from './views/ScreensView.vue'
import SlidesView from './views/SlidesView.vue'
import DishesView from './views/DishesView.vue'
import UsersView from './views/UsersView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/login',
      name: 'login',
      component: LoginView,
      meta: { guestOnly: true },
    },
    {
      path: '/',
      component: AppShell,
      meta: { requiresAuth: true },
      children: [
        { path: '', redirect: '/ekrany' },
        { path: 'ekrany', name: 'screens', component: ScreensView },
        { path: 'slajdy', name: 'slides', component: SlidesView },
        { path: 'katalog', name: 'dishes', component: DishesView },
        { path: 'uzytkownicy', name: 'users', component: UsersView, meta: { adminOnly: true } },
      ],
    },
    {
      path: '/:pathMatch(.*)*',
      redirect: '/ekrany',
    },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuth()
  if (!auth.initialized.value) {
    await auth.fetchMe()
  }

  if (to.meta.requiresAuth && !auth.isAuthenticated.value) {
    return { name: 'login' }
  }

  if (to.meta.guestOnly && auth.isAuthenticated.value) {
    return { name: 'screens' }
  }

  if (to.meta.adminOnly && !auth.isAdmin.value) {
    return { name: 'screens' }
  }

  return true
})

export default router
