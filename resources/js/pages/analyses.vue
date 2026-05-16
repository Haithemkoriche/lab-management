<script setup>
import { $api } from '@/utils/api'

definePage({ meta: { title: 'Analyses' } })

// ── State ──────────────────────────────────────────────────────────────────
const analyses   = ref([])
const meta       = ref({})
const loading    = ref(false)
const search     = ref('')
const categoryFilter = ref('')
const categories = ref([])
const page       = ref(1)
const perPage    = ref(15)

const dialog     = ref(false)
const deleteDialog = ref(false)
const editMode   = ref(false)
const selectedId = ref(null)

const defaultForm = () => ({
  name: '', code: '', description: '', unit: '',
  normal_range: '', price: 0, category: '',
  tube_color: '', is_active: true,
})
const form   = ref(defaultForm())
const saving = ref(false)
const formError = ref('')

// ── Fetch ──────────────────────────────────────────────────────────────────
async function fetchAnalyses() {
  loading.value = true
  try {
    const params = new URLSearchParams({
      page,
      per_page: perPage.value,
      ...(search.value         && { search:   search.value }),
      ...(categoryFilter.value && { category: categoryFilter.value }),
    })
    const res = await $api(`/analyses?${params}`)
    analyses.value = res.data
    meta.value     = res.meta
  } finally {
    loading.value = false
  }
}

async function fetchCategories() {
  categories.value = await $api('/analyses-categories')
}

onMounted(() => { fetchAnalyses(); fetchCategories() })
watch([search, categoryFilter], () => { page.value = 1; fetchAnalyses() })
watch(page, fetchAnalyses)

// ── CRUD ───────────────────────────────────────────────────────────────────
function openCreate() {
  form.value     = defaultForm()
  editMode.value = false
  formError.value = ''
  dialog.value   = true
}

function openEdit(analysis) {
  form.value     = { ...analysis }
  editMode.value = true
  selectedId.value = analysis.id
  formError.value = ''
  dialog.value   = true
}

async function save() {
  saving.value = true
  formError.value = ''
  try {
    if (editMode.value)
      await $api(`/analyses/${selectedId.value}`, { method: 'PUT', body: form.value })
    else
      await $api('/analyses', { method: 'POST', body: form.value })
    dialog.value = false
    fetchAnalyses()
    fetchCategories()
  } catch (e) {
    formError.value = e?.data?.message || 'An error occurred.'
  } finally {
    saving.value = false
  }
}

function confirmDelete(analysis) {
  selectedId.value = analysis.id
  deleteDialog.value = true
}

async function deleteAnalysis() {
  await $api(`/analyses/${selectedId.value}`, { method: 'DELETE' })
  deleteDialog.value = false
  fetchAnalyses()
}

const headers = [
  { title: 'Code',         key: 'code' },
  { title: 'Name',         key: 'name' },
  { title: 'Category',     key: 'category' },
  { title: 'Price (DA)',   key: 'price',        align: 'end' },
  { title: 'Normal Range', key: 'normal_range' },
  { title: 'Unit',         key: 'unit' },
  { title: 'Active',       key: 'is_active',    align: 'center' },
  { title: 'Actions',      key: 'actions',      sortable: false },
]

const categoryColors = ['primary', 'info', 'success', 'warning', 'error', 'secondary']
const categoryColor  = cat => {
  const idx = categories.value.indexOf(cat)
  return categoryColors[idx % categoryColors.length] || 'default'
}
</script>

<template>
  <div>
    <!-- Header -->
    <div class="d-flex align-center justify-space-between mb-6">
      <h4 class="text-h4">Analyses (Réactifs)</h4>
      <VBtn color="primary" prepend-icon="tabler-plus" @click="openCreate">
        Add Analysis
      </VBtn>
    </div>

    <!-- Filters -->
    <VCard class="mb-4">
      <VCardText>
        <VRow>
          <VCol cols="12" md="5">
            <VTextField
              v-model="search"
              label="Search by name or code..."
              prepend-inner-icon="tabler-search"
              clearable hide-details density="compact"
            />
          </VCol>
          <VCol cols="12" md="3">
            <VSelect
              v-model="categoryFilter"
              :items="[{title:'All Categories',value:''}, ...categories.map(c => ({title: c, value: c}))]"
              label="Category" hide-details density="compact" clearable
            />
          </VCol>
          <VCol cols="12" md="2" class="d-flex align-center">
            <VBtn variant="tonal" @click="search='';categoryFilter=''">Clear</VBtn>
          </VCol>
        </VRow>
      </VCardText>
    </VCard>

    <!-- Table -->
    <VCard>
      <VDataTable
        :headers="headers"
        :items="analyses"
        :loading="loading"
        hide-default-footer
        class="text-no-wrap"
      >
        <template #item.category="{ item }">
          <VChip :color="categoryColor(item.category)" size="small" label>
            {{ item.category }}
          </VChip>
        </template>

        <template #item.price="{ item }">
          <span class="font-weight-medium">{{ Number(item.price).toLocaleString() }} DA</span>
        </template>

        <template #item.is_active="{ item }">
          <VIcon
            :icon="item.is_active ? 'tabler-circle-check' : 'tabler-circle-x'"
            :color="item.is_active ? 'success' : 'error'"
          />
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
        <span class="text-body-2">{{ meta.from }}-{{ meta.to }} of {{ meta.total }}</span>
        <VPagination v-model="page" :length="meta.last_page" :total-visible="5" density="compact" />
      </div>
    </VCard>

    <!-- Create/Edit Dialog -->
    <VDialog v-model="dialog" max-width="700">
      <VCard :title="editMode ? 'Edit Analysis' : 'Add Analysis'">
        <VCardText>
          <VAlert v-if="formError" type="error" variant="tonal" class="mb-4">{{ formError }}</VAlert>
          <VRow>
            <VCol cols="8">
              <VTextField v-model="form.name" label="Analysis Name *" />
            </VCol>
            <VCol cols="4">
              <VTextField v-model="form.code" label="Code *" />
            </VCol>
            <VCol cols="6">
              <VTextField v-model="form.category" label="Category" />
            </VCol>
            <VCol cols="6">
              <VTextField v-model="form.tube_color" label="Tube Color" />
            </VCol>
            <VCol cols="4">
              <VTextField v-model="form.unit" label="Unit (e.g. g/dL)" />
            </VCol>
            <VCol cols="4">
              <VTextField v-model="form.normal_range" label="Normal Range" />
            </VCol>
            <VCol cols="4">
              <VTextField v-model="form.price" label="Price (DA) *" type="number" min="0" />
            </VCol>
            <VCol cols="12">
              <VTextarea v-model="form.description" label="Description" rows="3" />
            </VCol>
            <VCol cols="12">
              <VSwitch v-model="form.is_active" label="Active" color="success" />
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
        <VCardText>Delete this analysis? This action cannot be undone.</VCardText>
        <VCardActions class="justify-end pa-4">
          <VBtn variant="tonal" @click="deleteDialog = false">Cancel</VBtn>
          <VBtn color="error" @click="deleteAnalysis">Delete</VBtn>
        </VCardActions>
      </VCard>
    </VDialog>
  </div>
</template>
