import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router'
import FeedsPage from '@/pages/FeedsPage.vue'
import FireDetailPage from '@/pages/FireDetailPage.vue'
import HomePage from '@/pages/HomePage.vue'
import NotFoundPage from '@/pages/NotFoundPage.vue'
import { caseCode } from '@/helpers/caseCode'

export const routes: RouteRecordRaw[] = [
  {
    path: '/',
    name: 'home',
    component: HomePage,
    meta: { title: 'Natuurbranden', fullscreen: true },
  },
  {
    // De brandpagina, bv. /brand/WF000042. Hetzelfde adres geeft Turtle of JSON-LD aan wie daarom vraagt
    // (zie vite.config.ts en BrandController in de backend). Enkel WF met zes cijfers past.
    path: '/brand/:code(WF\\d{6})',
    name: 'fire-detail',
    component: FireDetailPage,
    meta: { title: 'Brand' },
  },
  {
    // Het oude adres, bv. /branden/42, blijft werken.
    path: '/branden/:id(\\d+)',
    redirect: (to) => ({ name: 'fire-detail', params: { code: caseCode(Number(to.params.id)) } }),
  },
  {
    path: '/feeds',
    name: 'feeds',
    component: FeedsPage,
    meta: { title: 'RSS-feeds' },
  },
  {
    path: '/:pathMatch(.*)*',
    name: 'not-found',
    component: NotFoundPage,
    meta: { title: 'Pagina niet gevonden' },
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior: (_to, _from, savedPosition) => savedPosition ?? { top: 0 },
})

router.afterEach((to) => {
  document.title = `${to.meta.title} | Wildfire Cases Linked`
})

export default router
