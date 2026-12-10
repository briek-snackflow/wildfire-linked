import { createRouter, createWebHistory } from 'vue-router'
import FeedsPage from '@/pages/FeedsPage.vue'
import FireDetailPage from '@/pages/FireDetailPage.vue'
import HomePage from '@/pages/HomePage.vue'
import NotFoundPage from '@/pages/NotFoundPage.vue'

export const routes = [
  {
    path: '/',
    name: 'home',
    component: HomePage,
    meta: { title: 'Natuurbranden', fullscreen: true },
  },
  {
    // Enkel een nummer past, bv. /branden/12. Al de rest gaat naar de 404-pagina.
    path: '/branden/:id(\\d+)',
    name: 'fire-detail',
    component: FireDetailPage,
    meta: { title: 'Brand' },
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
