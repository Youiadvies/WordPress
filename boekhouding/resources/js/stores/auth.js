import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import axios from 'axios'

axios.defaults.baseURL = '/api'
axios.defaults.headers.common['Accept'] = 'application/json'

export const useAuthStore = defineStore('auth', () => {
    const user = ref(null)
    const token = ref(localStorage.getItem('token'))

    if (token.value) {
        axios.defaults.headers.common['Authorization'] = `Bearer ${token.value}`
    }

    const isLoggedIn = computed(() => !!token.value && !!user.value)

    async function login(email, password) {
        const res = await axios.post('/login', { email, password })
        setAuth(res.data)
    }

    async function register(name, email, password, password_confirmation) {
        const res = await axios.post('/register', { name, email, password, password_confirmation })
        setAuth(res.data)
    }

    async function fetchMe() {
        if (!token.value) return
        try {
            const res = await axios.get('/me')
            user.value = res.data
        } catch {
            logout()
        }
    }

    async function logout() {
        try {
            await axios.post('/logout')
        } catch {}
        clearAuth()
    }

    function setAuth(data) {
        token.value = data.token
        user.value = data.user
        localStorage.setItem('token', data.token)
        axios.defaults.headers.common['Authorization'] = `Bearer ${data.token}`
    }

    function clearAuth() {
        token.value = null
        user.value = null
        localStorage.removeItem('token')
        delete axios.defaults.headers.common['Authorization']
    }

    return { user, token, isLoggedIn, login, register, logout, fetchMe }
})
