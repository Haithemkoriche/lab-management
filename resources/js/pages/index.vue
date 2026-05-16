<script setup>
import { $api } from "@/utils/api"

definePage({ meta: { title: "Dashboard" } })

const stats   = ref(null)
const loading = ref(true)

onMounted(async () => {
  try {
    stats.value = await $api("/dashboard/stats")
  } finally {
    loading.value = false
  }
})

const statusColor = s => ({ pending: "warning", completed: "success", validated: "info" }[s] || "default")
</script>

<template>
  <div>
    <h4 class="text-h4 mb-6">Laboratory Dashboard</h4>
    <VProgressLinear v-if="loading" indeterminate color="primary" class="mb-6" />
    <template v-if="stats">
      <VRow class="mb-6">
        <VCol cols="12" sm="6" lg="3">
          <VCard color="primary" variant="tonal">
            <VCardText class="d-flex align-center gap-4">
              <VAvatar color="primary" size="52" rounded><VIcon icon="tabler-users" size="28" /></VAvatar>
              <div>
                <div class="text-h4 font-weight-bold">{{ stats.patients.total }}</div>
                <div class="text-body-2">Total Patients</div>
                <div class="text-caption text-success">+{{ stats.patients.today }} today</div>
              </div>
            </VCardText>
          </VCard>
        </VCol>
        <VCol cols="12" sm="6" lg="3">
          <VCard color="info" variant="tonal">
            <VCardText class="d-flex align-center gap-4">
              <VAvatar color="info" size="52" rounded><VIcon icon="tabler-microscope" size="28" /></VAvatar>
              <div>
                <div class="text-h4 font-weight-bold">{{ stats.analyses.total }}</div>
                <div class="text-body-2">Total Analyses</div>
                <div class="text-caption text-success">{{ stats.analyses.active }} active</div>
              </div>
            </VCardText>
          </VCard>
        </VCol>
        <VCol cols="12" sm="6" lg="3">
          <VCard color="warning" variant="tonal">
            <VCardText class="d-flex align-center gap-4">
              <VAvatar color="warning" size="52" rounded><VIcon icon="tabler-clipboard-list" size="28" /></VAvatar>
              <div>
                <div class="text-h4 font-weight-bold">{{ stats.results.total }}</div>
                <div class="text-body-2">Total Results</div>
                <div class="text-caption text-warning">{{ stats.results.pending }} pending</div>
              </div>
            </VCardText>
          </VCard>
        </VCol>
        <VCol cols="12" sm="6" lg="3">
          <VCard color="error" variant="tonal">
            <VCardText class="d-flex align-center gap-4">
              <VAvatar color="error" size="52" rounded><VIcon icon="tabler-alert-triangle" size="28" /></VAvatar>
              <div>
                <div class="text-h4 font-weight-bold">{{ stats.results.abnormal }}</div>
                <div class="text-body-2">Abnormal Results</div>
                <div class="text-caption">Requires attention</div>
              </div>
            </VCardText>
          </VCard>
        </VCol>
      </VRow>

      <VRow>
        <VCol cols="12" md="4">
          <VCard title="Patient Demographics">
            <VCardText>
              <div class="d-flex justify-space-between align-center mb-3">
                <div class="d-flex align-center gap-2"><VIcon icon="tabler-gender-male" color="info" /><span>Male</span></div>
                <VChip color="info" size="small">{{ stats.patients.male }}</VChip>
              </div>
              <div class="d-flex justify-space-between align-center">
                <div class="d-flex align-center gap-2"><VIcon icon="tabler-gender-female" color="pink" /><span>Female</span></div>
                <VChip color="pink" size="small">{{ stats.patients.female }}</VChip>
              </div>
              <VDivider class="my-4" />
              <div class="d-flex justify-space-around">
                <div class="text-center"><div class="text-h6">{{ stats.results.today }}</div><div class="text-caption">Today</div></div>
                <div class="text-center"><div class="text-h6">{{ stats.analyses.active }}</div><div class="text-caption">Active Analyses</div></div>
              </div>
            </VCardText>
          </VCard>
        </VCol>
        <VCol cols="12" md="8">
          <VCard title="Recent Results">
            <VTable>
              <thead><tr><th>Patient</th><th>Analysis</th><th>Date</th><th>Status</th></tr></thead>
              <tbody>
                <tr v-for="r in stats.recent_results" :key="r.id">
                  <td>{{ r.patient_name }}</td>
                  <td>{{ r.analysis }}</td>
                  <td>{{ r.sample_date }}</td>
                  <td>
                    <VChip :color="statusColor(r.status)" size="small" label>{{ r.status }}</VChip>
                    <VIcon v-if="r.is_abnormal" icon="tabler-alert-triangle" color="error" size="16" class="ms-1" />
                  </td>
                </tr>
              </tbody>
            </VTable>
          </VCard>
        </VCol>
      </VRow>
    </template>
  </div>
</template>
