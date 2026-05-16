<script setup>
import { $api } from '@/utils/api'

definePage({ meta: { layout: 'default' } })

// ─── State ─────────────────────────────────────────────────────────────────────
const preset     = ref('today')
const dateFrom   = ref(today())
const dateTo     = ref(today())
const loading    = ref(false)
const expanding  = ref(null)

const billingData  = ref([])
const grandTotal   = ref(0)
const resultCount  = ref(0)
const resolvedFrom = ref('')
const resolvedTo   = ref('')

const search = ref('')

// ─── Helpers ───────────────────────────────────────────────────────────────────
function today() {
  return new Date().toISOString().slice(0, 10)
}
function yesterday() {
  const d = new Date(); d.setDate(d.getDate() - 1)
  return d.toISOString().slice(0, 10)
}
function formatDate(d) {
  if (!d) return '-'
  return new Date(d).toLocaleDateString('fr-DZ', { day: '2-digit', month: 'short', year: 'numeric' })
}
function statusColor(s) {
  return s === 'validated' ? 'success' : s === 'completed' ? 'info' : 'warning'
}

// ─── API ───────────────────────────────────────────────────────────────────────

async function fetchBilling() {
  loading.value = true
  try {
    const params = new URLSearchParams({ date_preset: preset.value })
    if (preset.value === 'custom') {
      params.set('date_from', dateFrom.value)
      params.set('date_to', dateTo.value)
    }
    const res = await $api(`/billing?${params}`)
    billingData.value  = res.data
    grandTotal.value   = res.grand_total
    resultCount.value  = res.count
    resolvedFrom.value = res.date_from
    resolvedTo.value   = res.date_to
  } finally {
    loading.value = false
  }
}

function exportExcel() {
  const token = useCookie('accessToken').value
  const params = new URLSearchParams({ date_preset: preset.value })
  if (preset.value === 'custom') {
    params.set('date_from', dateFrom.value)
    params.set('date_to', dateTo.value)
  }
  params.set('api_token', token)
  window.open(`http://127.0.0.1:8000/api/billing/export?${params}`)
}

// ─── Computed filtered list ────────────────────────────────────────────────────
const filteredData = computed(() => {
  if (!search.value) return billingData.value
  const q = search.value.toLowerCase()
  return billingData.value.filter(p =>
    p.patient_name.toLowerCase().includes(q) ||
    (p.national_id || '').toLowerCase().includes(q) ||
    (p.phone || '').includes(q),
  )
})

const filteredTotal = computed(() =>
  filteredData.value.reduce((s, p) => s + p.total, 0),
)

// ─── Watchers ──────────────────────────────────────────────────────────────────
watch(preset, v => {
  if (v === 'yesterday') {
    dateFrom.value = yesterday()
    dateTo.value   = yesterday()
  } else if (v === 'today') {
    dateFrom.value = today()
    dateTo.value   = today()
  }
  fetchBilling()
})

onMounted(fetchBilling)
</script>

<template>
  <VRow>
    <!-- Header -->
    <VCol cols="12">
      <VCard class="pa-4">
        <div class="d-flex align-center justify-space-between flex-wrap gap-3">
          <div>
            <h4 class="text-h5 font-weight-bold mb-1">
              <VIcon icon="tabler-receipt-2" color="primary" class="me-2" />
              Billing Management
            </h4>
            <span class="text-body-2 text-medium-emphasis">
              Income report for
              <strong>{{ formatDate(resolvedFrom) }}</strong>
              <template v-if="resolvedFrom !== resolvedTo">
                → <strong>{{ formatDate(resolvedTo) }}</strong>
              </template>
            </span>
          </div>

          <div class="d-flex align-center gap-3 flex-wrap">
            <!-- Preset selector -->
            <VBtnToggle
              v-model="preset"
              density="compact"
              rounded="lg"
              color="primary"
              mandatory
            >
              <VBtn value="today" size="small">Today</VBtn>
              <VBtn value="yesterday" size="small">Yesterday</VBtn>
              <VBtn value="custom" size="small">
                <VIcon icon="tabler-calendar" size="16" class="me-1" />
                Custom
              </VBtn>
            </VBtnToggle>

            <!-- Custom date range -->
            <Transition name="slide-x">
              <div v-if="preset === 'custom'" class="d-flex align-center gap-2">
                <VTextField
                  v-model="dateFrom"
                  type="date"
                  density="compact"
                  hide-details
                  style="width:155px"
                  label="From"
                />
                <VTextField
                  v-model="dateTo"
                  type="date"
                  density="compact"
                  hide-details
                  style="width:155px"
                  label="To"
                />
                <VBtn
                  color="primary"
                  density="compact"
                  icon="tabler-search"
                  @click="fetchBilling"
                />
              </div>
            </Transition>

            <!-- Export -->
            <VBtn
              color="success"
              variant="tonal"
              prepend-icon="tabler-file-spreadsheet"
              size="small"
              :disabled="!billingData.length"
              @click="exportExcel"
            >
              Export Excel
            </VBtn>
          </div>
        </div>
      </VCard>
    </VCol>

    <!-- Summary Cards -->
    <VCol cols="12" sm="4">
      <VCard class="text-center pa-5">
        <div class="text-h4 font-weight-black text-primary">{{ grandTotal.toLocaleString() }} <span class="text-body-1">DA</span></div>
        <div class="text-body-2 text-medium-emphasis mt-1">Total Income</div>
      </VCard>
    </VCol>
    <VCol cols="12" sm="4">
      <VCard class="text-center pa-5">
        <div class="text-h4 font-weight-black text-success">{{ billingData.length }}</div>
        <div class="text-body-2 text-medium-emphasis mt-1">Patients Billed</div>
      </VCard>
    </VCol>
    <VCol cols="12" sm="4">
      <VCard class="text-center pa-5">
        <div class="text-h4 font-weight-black text-info">
          {{ billingData.reduce((s, p) => s + p.count, 0) }}
        </div>
        <div class="text-body-2 text-medium-emphasis mt-1">Analyses Performed</div>
      </VCard>
    </VCol>

    <!-- Table -->
    <VCol cols="12">
      <VCard>
        <VCardTitle class="d-flex align-center justify-space-between pa-4 pb-2">
          <span>Patient Bills</span>
          <VTextField
            v-model="search"
            placeholder="Search patient…"
            prepend-inner-icon="tabler-search"
            density="compact"
            hide-details
            clearable
            style="max-width:260px"
          />
        </VCardTitle>

        <VDivider />

        <!-- Loading -->
        <div v-if="loading" class="d-flex justify-center align-center pa-10">
          <VProgressCircular indeterminate color="primary" size="48" />
        </div>

        <!-- Empty -->
        <div v-else-if="!filteredData.length" class="text-center pa-12 text-medium-emphasis">
          <VIcon icon="tabler-receipt-off" size="56" class="mb-3 d-block mx-auto" />
          No billing data found for the selected period.
        </div>

        <!-- Data -->
        <template v-else>
          <VTable hover>
            <thead>
              <tr>
                <th style="width:40px" />
                <th>Patient</th>
                <th>National ID</th>
                <th>Phone</th>
                <th class="text-center">Analyses</th>
                <th class="text-end">Total (DA)</th>
              </tr>
            </thead>
            <tbody>
              <template v-for="patient in filteredData" :key="patient.patient_id">
                <!-- Patient row -->
                <tr
                  class="cursor-pointer"
                  @click="expanding = expanding === patient.patient_id ? null : patient.patient_id"
                >
                  <td>
                    <VIcon
                      :icon="expanding === patient.patient_id ? 'tabler-chevron-up' : 'tabler-chevron-down'"
                      size="18"
                      color="primary"
                    />
                  </td>
                  <td>
                    <div class="d-flex align-center gap-2">
                      <VAvatar color="primary" variant="tonal" size="34">
                        {{ patient.patient_name.charAt(0) }}
                      </VAvatar>
                      <span class="font-weight-medium">{{ patient.patient_name }}</span>
                    </div>
                  </td>
                  <td class="text-medium-emphasis">{{ patient.national_id || '-' }}</td>
                  <td class="text-medium-emphasis">{{ patient.phone || '-' }}</td>
                  <td class="text-center">
                    <VChip size="small" color="info" variant="tonal">{{ patient.count }}</VChip>
                  </td>
                  <td class="text-end font-weight-bold text-primary">
                    {{ patient.total.toLocaleString() }} DA
                  </td>
                </tr>

                <!-- Expanded analyses rows -->
                <tr v-if="expanding === patient.patient_id" v-for="a in patient.analyses" :key="a.result_id" class="bg-surface">
                  <td />
                  <td colspan="2" class="ps-8 text-medium-emphasis text-body-2">
                    <VIcon icon="tabler-test-pipe" size="14" class="me-1" color="info" />
                    {{ a.name }}
                    <VChip size="x-small" variant="text" class="ms-1">{{ a.code }}</VChip>
                  </td>
                  <td class="text-body-2 text-medium-emphasis">{{ formatDate(a.sample_date) }}</td>
                  <td class="text-center">
                    <VChip :color="statusColor(a.status)" size="x-small" variant="tonal">{{ a.status }}</VChip>
                  </td>
                  <td class="text-end text-body-2">{{ a.price.toLocaleString() }} DA</td>
                </tr>
              </template>
            </tbody>
          </VTable>

          <!-- Footer total bar -->
          <VDivider />
          <div class="d-flex align-center justify-space-between pa-4 bg-primary rounded-b" style="background:rgba(var(--v-theme-primary),0.08)!important">
            <span class="font-weight-bold text-body-1">
              <template v-if="search">
                Filtered total ({{ filteredData.length }} patients)
              </template>
              <template v-else>
                Daily Total — {{ formatDate(resolvedFrom) }}
                <template v-if="resolvedFrom !== resolvedTo"> → {{ formatDate(resolvedTo) }}</template>
              </template>
            </span>
            <span class="text-h6 font-weight-black text-primary">
              {{ filteredTotal.toLocaleString() }} DA
            </span>
          </div>
        </template>
      </VCard>
    </VCol>
  </VRow>
</template>

<style scoped>
.slide-x-enter-active,
.slide-x-leave-active {
  transition: all .2s ease;
}
.slide-x-enter-from,
.slide-x-leave-to {
  opacity: 0;
  transform: translateX(-10px);
}
</style>
