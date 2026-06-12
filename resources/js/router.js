import { createRouter, createWebHistory } from 'vue-router';

const routes = [
    { path: '/', name: 'home', component: () => import('./pages/Home.vue') },
    { path: '/customize', name: 'customize', component: () => import('./pages/Customizer.vue') },
    { path: '/checkout', name: 'checkout', component: () => import('./pages/Checkout.vue') },
    { path: '/order/:reference', name: 'confirmation', component: () => import('./pages/Confirmation.vue'), props: true },
    { path: '/admin', name: 'admin', component: () => import('./pages/Admin.vue') },
    { path: '/:pathMatch(.*)*', redirect: '/' },
];

export default createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior: () => ({ top: 0 }),
});
