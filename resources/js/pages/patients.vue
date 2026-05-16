<script setup>
import { $api } from '@/utils/api'

definePage({ meta: { title: 'Patients' } })

// ── State ──────────────────────────────────────────────────────────────────
const patients   = ref([])
const meta       = ref({})
const loading    = ref(false)
const search     = ref('')
const genderFilter = ref('')
const dateFrom   = ref('')
const dateTo     = ref('')
const page       = ref(1)
const perPage    = ref(15)

const dialog     = ref(false)
const deleteDialog = ref(false)
const editMode   = ref(false)
const selectedId = ref(null)

const defaultForm = () => ({
  first_name: '', last_name: '', gender: 'male',
  date_of_birth: '', phone: '', email: '',
  address: '', national_id: '', medical_notes: '',
})
const form  = ref(defaultForm())
const saving = ref(false)
const formError = ref('')

// ── Fetch ──────────────────────────────────────────────────────────────────
async function fetchPatients() {
  loading.value = true
  try {
    const params = new URLSearchParams({
      page:    page.value,
      per_page: perPage.value,
      ...(search.value      && { search:    search.value }),
      ...(genderFilter.value && { gender:   genderFilter.value }),
      ...(dateFrom.value    && { date_from: dateFrom.value }),
      ...(dateTo.value      && { date_to:   dateTo.value }),
    })
    const res = await $api(`/patients?${params}`)
    patients.value = res.data
    meta.value     = res.meta
  } finally {
    loading.value = false
  }
}

onMounted(fetchPatients)
watch([search, genderFilter, dateFrom, dateTo], () => { page.value = 1; fetchPatients() })
watch(page, fetchPatients)

// ── CRUD ───────────────────────────────────────────────────────────────────
function openCreate() {
  form.value   = defaultForm()
  editMode.value = false
  formError.value = ''
  dialog.value = true
}

function openEdit(patient) {
  form.value = { ...patient }
  editMode.value = true
  selectedId.value = patient.id
  formError.value = ''
  dialog.value   = true
}

async function save() {
  saving.value = true
  formError.value = ''
  try {
    if (editMode.value) {
      await $api(`/patients/${selectedId.value}`, { method: 'PUT', body: form.value })
    } else {
      await $api('/patients', { method: 'POST', body: form.value })
    }
    dialog.value = false
    fetchPatients()
  } catch (e) {
    formError.value = e?.data?.message || 'An error occurred.'
  } finally {
    saving.value = false
  }
}

function confirmDelete(patient) {
  selectedId.value = patient.id
  deleteDialog.value = true
}

async function deletePatient() {
  await $api(`/patients/${selectedId.value}`, { method: 'DELETE' })
  deleteDialog.value = false
  fetchPatients()
}

// ── Helpers ────────────────────────────────────────────────────────────────
const genderColor = g => g === 'male' ? 'info' : 'pink'
const headers = [
  { title: 'Name',       key: 'full_name' },
  { title: 'Gender',     key: 'gender' },
  { title: 'DOB',        key: 'date_of_birth' },
  { title: 'Phone',      key: 'phone' },
  { title: 'National ID',key: 'national_id' },
  { title: 'Results',    key: 'results_count', align: 'center' },
  { title: 'Actions',    key: 'actions',       sortable: false },
]
</script>

<template>
  <div>
    <!-- Header -->
    <div class="d-flex align-center justify-space-between mb-6">
      <h4 class="text-h4">Patients</h4>
      <VBtn color="primary" prepend-icon="tabler-plus" @click="openCreate">
        Add Patient
      </VBtn>
    </div>

    <!-- Filters -->
    <VCard class="mb-4">
      <VCardText>
        <VRow>
          <VCol cols="12" md="4">
            <VTextField
              v-model="search"
              label="Search patients..."
              prepend-inner-icon="tabler-search"
              clearable hide-details density="compact"
            />
          </VCol>
          <VCol cols="6" md="2">
            <VSelect
              v-model="genderFilter"
              :items="[{title:'All',value:''},{title:'Male',value:'male'},{title:'Female',value:'female'}]"
              label="Gender" hide-details density="compact" clearable
            />
          </VCol>
          <VCol cols="6" md="2">
            <VTextField v-model="dateFrom" label="From" type="date" hide-details density="compact" />
          </VCol>
          <VCol cols="6" md="2">
            <VTextField v-model="dateTo" label="To" type="date" hide-details density="compact" />
          </VCol>
          <VCol cols="6" md="2" class="d-flex align-center">
            <VBtn variant="tonal" @click="search='';genderFilter='';dateFrom='';dateTo=''">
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
        :items="patients"
        :loading="loading"
        hide-default-footer
        class="text-no-wrap"
      >
        <template #item.gender="{ item }">
          <VChip :color="genderColor(item.gender)" size="small" label>
            {{ item.gender }}
          </VChip>
        </template>

        <template #item.results_count="{ item }">
          <VChip size="small" variant="tonal">{{ item.results_count ?? 0 }}</VChip>
        </template>

        <template #item.actions="{ item }">
          <div class="d-flex gap-1">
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
        <span class="text-body-2">
          {{ meta.from }}-{{ meta.to }} of {{ meta.total }}
        </span>
        <VPagination
          v-model="page"
          :length="meta.last_page"
          :total-visible="5"
          density="compact"
        />
      </div>
    </VCard>

    <!-- Create/Edit Dialog -->
    <VDialog v-model="dialog" max-width="700">
      <VCard :title="editMode ? 'Edit Patient' : 'Add Patient'">
        <VCardText>
          <VAlert v-if="formError" type="error" variant="tonal" class="mb-4">{{ formError }}</VAlert>
          <VRow>
            <VCol cols="6">
              <VTextField v-model="form.first_name" label="First Name *" />
            </VCol>
            <VCol cols="6">
              <VTextField v-model="form.last_name" label="Last Name *" />
            </VCol>
            <VCol cols="6">
              <VSelect
                v-model="form.gender"
                :items="[{title:'Male',value:'male'},{title:'Female',value:'female'}]"
                label="Gender *"
              />
            </VCol>
            <VCol cols="6">
              <VTextField v-model="form.date_of_birth" label="Date of Birth" type="date" />
            </VCol>
            <VCol cols="6">
              <VTextField v-model="form.phone" label="Phone" />
            </VCol>
            <VCol cols="6">
              <VTextField v-model="form.email" label="Email" type="email" />
            </VCol>
            <VCol cols="6">
              <VTextField v-model="form.national_id" label="National ID" />
            </VCol>
            <VCol cols="12">
              <VTextField v-model="form.address" label="Address" />
            </VCol>
            <VCol cols="12">
              <VTextarea v-model="form.medical_notes" label="Medical Notes" rows="3" />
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

    <!-- Delete Confirm Dialog -->
    <VDialog v-model="deleteDialog" max-width="400">
      <VCard title="Confirm Delete">
        <VCardText>Are you sure you want to delete this patient? This cannot be undone.</VCardText>
        <VCardActions class="justify-end pa-4">
          <VBtn variant="tonal" @click="deleteDialog = false">Cancel</VBtn>
          <VBtn color="error" @click="deletePatient">Delete</VBtn>
        </VCardActions>
      </VCard>
    </VDialog>
  </div>
</template>
