import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const routes = [
    {
        path: '/login',
        name: 'login',
        component: () => import('../views/LoginView.vue'),
        meta: { guest: true },
    },
    {
        path: '/register',
        name: 'register',
        component: () => import('../views/RegisterView.vue'),
        meta: { guest: true },
    },
    {
        path: '/',
        component: () => import('../views/AppLayout.vue'),
        meta: { requiresAuth: true },
        children: [
            { path: '', name: 'dashboard', component: () => import('../views/DashboardView.vue') },
            { path: 'contacten', name: 'contacten', component: () => import('../views/ContactenView.vue') },
            { path: 'contacten/:id', name: 'contact-detail', component: () => import('../views/ContactDetailView.vue') },
            { path: 'facturen', name: 'facturen', component: () => import('../views/FacturenView.vue') },
            { path: 'facturen/nieuw', name: 'factuur-nieuw', component: () => import('../views/FactuurFormView.vue') },
            { path: 'facturen/:id', name: 'factuur-detail', component: () => import('../views/FactuurDetailView.vue') },
            { path: 'facturen/:id/bewerken', name: 'factuur-bewerken', component: () => import('../views/FactuurFormView.vue') },
            { path: 'transacties', name: 'transacties', component: () => import('../views/TransactiesView.vue') },
            { path: 'btw', name: 'btw', component: () => import('../views/BtwView.vue') },
        ],
    },
]

const router = createRouter({
    history: createWebHistory(),
    routes,
})

router.beforeEach((to, from, next) => {
    const auth = useAuthStore()
    if (to.meta.requiresAuth && !auth.isLoggedIn) {
        next({ name: 'login' })
    } else if (to.meta.guest && auth.isLoggedIn) {
        next({ name: 'dashboard' })
    } else {
        next()
    }
})

export default router
