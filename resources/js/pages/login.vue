<script setup>
import { useGenerateImageVariant } from "@core/composable/useGenerateImageVariant"
import authV2LoginIllustrationBorderedDark from "@images/pages/auth-v2-login-illustration-bordered-dark.png"
import authV2LoginIllustrationBorderedLight from "@images/pages/auth-v2-login-illustration-bordered-light.png"
import authV2LoginIllustrationDark from "@images/pages/auth-v2-login-illustration-dark.png"
import authV2LoginIllustrationLight from "@images/pages/auth-v2-login-illustration-light.png"
import authV2MaskDark from "@images/pages/misc-mask-dark.png"
import authV2MaskLight from "@images/pages/misc-mask-light.png"
import { VNodeRenderer } from "@layouts/components/VNodeRenderer"
import { themeConfig } from "@themeConfig"
import { useAuthStore } from "@/stores/auth"

definePage({
  meta: {
    layout: "blank",
    public: true,
  },
})

const router    = useRouter()
const authStore = useAuthStore()

const form = ref({ email: "admin@lab.com", password: "password", remember: false })
const isPasswordVisible = ref(false)
const loading = ref(false)
const errorMsg = ref("")

const authThemeImg = useGenerateImageVariant(
  authV2LoginIllustrationLight, authV2LoginIllustrationDark,
  authV2LoginIllustrationBorderedLight, authV2LoginIllustrationBorderedDark, true
)
const authThemeMask = useGenerateImageVariant(authV2MaskLight, authV2MaskDark)

async function handleLogin() {
  errorMsg.value = ""
  loading.value  = true
  try {
    await authStore.login(form.value.email, form.value.password)
    router.push("/")
  } catch (e) {
    errorMsg.value = e?.data?.message || "Invalid credentials. Please try again."
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <a href="javascript:void(0)">
    <div class="auth-logo d-flex align-center gap-x-3">
      <VNodeRenderer :nodes="themeConfig.app.logo" />
      <h1 class="auth-title">
        🔬 Lab Management
      </h1>
    </div>
  </a>

  <VRow no-gutters class="auth-wrapper bg-surface">
    <VCol md="8" class="d-none d-md-flex">
      <div class="position-relative bg-background w-100 me-0">
        <div
          class="d-flex align-center justify-center w-100 h-100"
          style="padding-inline: 150px;"
        >
          <VImg max-width="468" :src="authThemeImg" class="auth-illustration mt-16 mb-2" />
        </div>
        <img class="auth-footer-mask flip-in-rtl" :src="authThemeMask" alt="auth-mask" height="280" />
      </div>
    </VCol>

    <VCol cols="12" md="4" class="auth-card-v2 d-flex align-center justify-center">
      <VCard flat :max-width="500" class="mt-12 mt-sm-0 pa-6">
        <VCardText>
          <h4 class="text-h4 mb-1">Welcome to Lab Management! 🔬</h4>
          <p class="mb-0">Sign in with your lab credentials</p>
        </VCardText>

        <VCardText>
          <VAlert v-if="errorMsg" type="error" variant="tonal" class="mb-4">{{ errorMsg }}</VAlert>

          <VForm @submit.prevent="handleLogin">
            <VRow>
              <VCol cols="12">
                <VTextField
                  v-model="form.email"
                  autofocus
                  label="Email"
                  type="email"
                  placeholder="admin@lab.com"
                />
              </VCol>

              <VCol cols="12">
                <VTextField
                  v-model="form.password"
                  label="Password"
                  placeholder="············"
                  :type="isPasswordVisible ? 'text' : 'password'"
                  :append-inner-icon="isPasswordVisible ? 'tabler-eye-off' : 'tabler-eye'"
                  @click:append-inner="isPasswordVisible = !isPasswordVisible"
                />
              </VCol>

              <VCol cols="12">
                <VBtn block type="submit" :loading="loading">
                  Login
                </VBtn>
              </VCol>
            </VRow>
          </VForm>
        </VCardText>
      </VCard>
    </VCol>
  </VRow>
</template>
