import { defineStore } from 'pinia'
import { $api } from '@/utils/api'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    token: useCookie('accessToken').value || null,
  }),

  getters: {
    isLoggedIn: state => !!state.token,
  },

  actions: {
    async login(email, password) {
      const res = await $api('/auth/login', {
        method: 'POST',
        body: { email, password },
      })

      this.token = res.access_token
      this.user  = res.user

      // Persist token in cookie (7 days)
      const cookie = useCookie('accessToken', { maxAge: 60 * 60 * 24 * 7 })
      cookie.value = res.access_token

      return res
    },

    async logout() {
      try {
        await $api('/auth/logout', { method: 'POST' })
      }
      catch {}

      this.token = null
      this.user  = null
      useCookie('accessToken').value = null
    },

    async fetchUser() {
      if (!this.token) return
      try {
        const user = await $api('/auth/me')
        this.user  = user
      }
      catch {
        this.token = null
        useCookie('accessToken').value = null
      }
    },
  },
})
