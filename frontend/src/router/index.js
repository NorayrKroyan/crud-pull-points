import { createRouter, createWebHistory } from 'vue-router'
import PullPointsPage from '../pages/PullPointsPage.vue'

const routes = [
    { path: '/', redirect: '/pull-points' },
    { path: '/pull-points', component: PullPointsPage },
]

export default createRouter({
    history: createWebHistory(),
    routes,
})
