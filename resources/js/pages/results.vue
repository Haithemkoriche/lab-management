<script setup>
import { $api } from '@/utils/api'

definePage({ meta: { title: 'Results' } })

// ── State ──────────────────────────────────────────────────────────────────
const results    = ref([])
const meta       = ref({})
const loading    = ref(false)
const search     = ref('')
const statusFilter   = ref('')
const dateFrom   = ref('')
const dateTo     = ref('')
const page       = ref(1)
const perPage    = ref(15)

const dialog       = ref(false)
const deleteDialog = ref(false)
const editMode     = ref(false)
const selectedId   = ref(null)

// Autocomplete data
const patients  = ref([])
const analyses  = ref([])

const defaultForm = () => ({
  patient_id: null, analysis_id: null, value: '',
  status: 'pending', comment: '',
  is_abnormal: false, sample_date: new Date().toISOString().slice(0, 10),
})
const form    = ref(defaultForm())
const saving  = ref(false)
const formError = ref('')

// ── Fetch ──────────────────────────────────────────────────────────────────
async function fetchResults() {
  loading.value = true
  try {
    const params = new URLSearchParams({
      page: page.value,
      per_page: perPage.value,
      ...(search.value      && { search:    search.value }),
      ...(statusFilter.value && { status:   statusFilter.value }),
      ...(dateFrom.value    && { date_from: dateFrom.value }),
      ...(dateTo.value      && { date_to:   dateTo.value }),
    })
    const res  = await $api(`/results?${params}`)
    results.value = res.data
    meta.value    = res.meta
  } finally {
    loading.value = false
  }
}

async function fetchSelectData() {
  const [p, a] = await Promise.all([
    $api('/patients?per_page=500'),
    $api('/analyses?per_page=500&is_active=true'),
  ])
  patients.value = p.data.map(x => ({ title: x.full_name, value: x.id }))
  analyses.value = a.data.map(x => ({ title: `${x.name} (${x.code}) — ${x.price} DA`, value: x.id }))
}

onMounted(() => { fetchResults(); fetchSelectData() })
watch([search, statusFilter, dateFrom, dateTo], () => { page.value = 1; fetchResults() })
watch(page, fetchResults)

// ── CRUD ───────────────────────────────────────────────────────────────────
function openCreate() {
  form.value     = defaultForm()
  editMode.value = false
  formError.value = ''
  dialog.value   = true
}

function openEdit(result) {
  form.value     = {
    patient_id:  result.patient_id,
    analysis_id: result.analysis_id,
    value:       result.value,
    status:      result.status,
    comment:     result.comment,
    is_abnormal: result.is_abnormal,
    sample_date: result.sample_date,
  }
  editMode.value   = true
  selectedId.value = result.id
  formError.value  = ''
  dialog.value     = true
}

async function save() {
  saving.value    = true
  formError.value = ''
  try {
    if (editMode.value)
      await $api(`/results/${selectedId.value}`, { method: 'PUT', body: form.value })
    else
      await $api('/results', { method: 'POST', body: form.value })
    dialog.value = false
    fetchResults()
  } catch (e) {
    formError.value = e?.data?.message || 'An error occurred.'
  } finally {
    saving.value = false
  }
}

function confirmDelete(result) {
  selectedId.value   = result.id
  deleteDialog.value = true
}

async function deleteResult() {
  await $api(`/results/${selectedId.value}`, { method: 'DELETE' })
  deleteDialog.value = false
  fetchResults()
}

async function exportExcel() {
  const params = new URLSearchParams({
    ...(statusFilter.value && { status:    statusFilter.value }),
    ...(dateFrom.value     && { date_from: dateFrom.value }),
    ...(dateTo.value       && { date_to:   dateTo.value }),
  })
  window.open(`/api/results/export/excel?${params}&token=${useCookie('accessToken').value}`)
}

async function exportPdf(result) {
  window.open(`/api/patients/${result.patient_id}/results/pdf?token=${useCookie('accessToken').value}`)
}

// ── Helpers ────────────────────────────────────────────────────────────────
const statusColor = s => ({ pending: 'warning', completed: 'success', validated: 'info' }[s] || 'default')

const headers = [
  { title: 'Patient',     key: 'patient',     value: item => item.patient?.full_name },
  { title: 'Analysis',    key: 'analysis',    value: item => item.analysis?.name },
  { title: 'Value',       key: 'value' },
  { title: 'Unit',        key: 'unit',        value: item => item.analysis?.unit },
  { title: 'Normal Range',key: 'normal_range',value: item => item.analysis?.normal_range },
  { title: 'Status',      key: 'status' },
  { title: 'Abnormal',    key: 'is_abnormal', align: 'center' },
  { title: 'Sample Date', key: 'sample_date' },
  { title: 'Actions',     key: 'actions',     sortable: false },
]
</script>

<template>
  <div>
    <!-- Header -->
    <div class="d-flex align-center justify-space-between mb-6">
      <h4 class="text-h4">Analysis Results</h4>
      <div class="d-flex gap-2">
        <VBtn variant="tonal" color="success" prepend-icon="tabler-file-spreadsheet" @click="exportExcel">
          Export Excel
        </VBtn>
        <VBtn color="primary" prepend-icon="tabler-plus" @click="openCreate">
          Add Result
        </VBtn>
      </div>
    </div>

    <!-- Filters -->
    <VCard class="mb-4">
      <VCardText>
        <VRow>
          <VCol cols="12" md="3">
            <VTextField
              v-model="search"
              label="Search by patient name..."
              prepend-inner-icon="tabler-search"
              clearable hide-details density="compact"
            />
          </VCol>
          <VCol cols="6" md="2">
            <VSelect
              v-model="statusFilter"
              :items="[
                {title:'All',value:''},
                {title:'Pending',value:'pending'},
                {title:'Completed',value:'completed'},
                {title:'Validated',value:'validated'},
              ]"
              label="Status" hide-details density="compact" clearable
            />
          </VCol>
          <VCol cols="6" md="2">
            <VTextField v-model="dateFrom" label="Date From" type="date" hide-details density="compact" />
          </VCol>
          <VCol cols="6" md="2">
            <VTextField v-model="dateTo" label="Date To" type="date" hide-details density="compact" />
          </VCol>
          <VCol cols="6" md="3" class="d-flex align-center">
            <VBtn variant="tonal" @click="search='';statusFilter='';dateFrom='';dateTo=''">
              Clear Filters
            </VBtn>
          </VCol>
        </VRow>
      </VCardText>
    </VCard>

    <!-- Table -->
    <VCard>
      <VDataTable
        :headers="headers"
        :items="results"
        :loading="loading"
        hide-default-footer
        class="text-no-wrap"
      >
        <template #item.patient="{ item }">
          <span class="font-weight-medium">{{ item.patient?.full_name }}</span>
        </template>

        <template #item.value="{ item }">
          <span :class="item.is_abnormal ? 'text-error font-weight-bold' : ''">
            {{ item.value ?? '—' }}
          </span>
        </template>

        <template #item.status="{ item }">
          <VChip :color="statusColor(item.status)" size="small" label>
            {{ item.status }}
          </VChip>
        </template>

        <template #item.is_abnormal="{ item }">
          <VIcon
            v-if="item.is_abnormal"
            icon="tabler-alert-triangle"
            color="error"
          />
          <VIcon v-else icon="tabler-check" color="success" />
        </template>

        <template #item.actions="{ item }">
          <div class="d-flex gap-1">
            <VIconBtn size="small" color="info" @click="exportPdf(item)">
              <VTooltip activator="parent">Download PDF</VTooltip>
              <VIcon icon="tabler-file-type-pdf" />
            </VIconBtn>
            <VIconBtn size="small" @click="openEdit(item)">
              <VIcon icon="tabler-edit" />
            </VIconBtn>
            <VIconBtn size="small" color="error" @click="confirmDelete(item)">
              <VIcon icon="tabler-trash" />
            </VIconBtn>
          </div>
        </template>
      </VDataTable>

      <!-- Pagination -->
      <VDivider />
      <div class="d-flex align-center justify-end pa-4 gap-4">
        <span class="text-body-2">{{ meta.from }}-{{ meta.to }} of {{ meta.total }}</span>
        <VPagination v-model="page" :length="meta.last_page" :total-visible="5" density="compact" />
      </div>
    </VCard>

    <!-- Create/Edit Dialog -->
    <VDialog v-model="dialog" max-width="650">
      <VCard :title="editMode ? 'Edit Result' : 'Add Result'">
        <VCardText>
          <VAlert v-if="formError" type="error" variant="tonal" class="mb-4">{{ formError }}</VAlert>
          <VRow>
            <VCol cols="12">
              <VAutocomplete
                v-model="form.patient_id"
                :items="patients"
                label="Patient *"
                :disabled="editMode"
              />
            </VCol>
            <VCol cols="12">
              <VAutocomplete
                v-model="form.analysis_id"
                :items="analyses"
                label="Analysis *"
                :disabled="editMode"
              />
            </VCol>
            <VCol cols="6">
              <VTextField v-model="form.value" label="Result Value" />
            </VCol>
            <VCol cols="6">
              <VTextField v-model="form.sample_date" label="Sample Date *" type="date" />
            </VCol>
            <VCol cols="6">
              <VSelect
                v-model="form.status"
                :items="[
                  {title:'Pending',value:'pending'},
                  {title:'Completed',value:'completed'},
                  {title:'Validated',value:'validated'},
                ]"
                label="Status"
              />
            </VCol>
            <VCol cols="6" class="d-flex align-center">
              <VSwitch v-model="form.is_abnormal" label="Abnormal Result" color="error" />
            </VCol>
            <VCol cols="12">
              <VTextarea v-model="form.comment" label="Comment" rows="3" />
            </VCol>
          </VRow>
        </VCardText>
        <VCardActions class="justify-end pa-4">
          <VBtn variant="tonal" @click="dialog = false">Cancel</VBtn>
          <VBtn color="primary" :loading="saving" @click="save">
            {{ editMode ? 'Update' : 'Create' }}
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <!-- Delete Dialog -->
    <VDialog v-model="deleteDialog" max-width="400">
      <VCard title="Confirm Delete">
        <VCardText>Delete this result record? This cannot be undone.</VCardText>
        <VCardActions class="justify-end pa-4">
          <VBtn variant="tonal" @click="deleteDialog = false">Cancel</VBtn>
          <VBtn color="error" @click="deleteResult">Delete</VBtn>
        </VCardActions>
      </VCard>
    </VDialog>
  </div>
</template>
