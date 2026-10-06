<template>
  <div>
    <!-- Заголовок и кнопка создания -->
    <div class="mb-6 flex justify-between items-center">
      <h2 class="text-2xl font-bold text-gray-800">🏢 Организации</h2>
      <div class="flex gap-3">
        <button 
          @click="exportToExcel"
          :disabled="isExporting"
          class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition disabled:opacity-50"
        >
          {{ isExporting ? '⏳ Подготовка...' : '📊 Экспорт в Excel' }}
        </button>
        <button 
          @click="openModal()"
          class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition"
        >
          + Добавить организацию
        </button>
      </div>
    </div>

    <!-- Поиск -->
    <div class="bg-white rounded-lg shadow mb-6 p-4">
      <input 
        v-model="searchQuery"
        @input="debouncedSearch"
        type="text" 
        placeholder="Поиск по названию или ИНН..."
        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
      >
    </div>

    <!-- Таблица организаций -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
      <div v-if="loading" class="p-8 text-center">
        <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
        <p class="mt-2 text-gray-600">Загрузка...</p>
      </div>

      <div v-else-if="organizations.length === 0" class="p-8 text-center text-gray-500">
        <p class="text-xl"> Организаций не найдено</p>
        <p class="text-sm mt-2">Создайте первую организацию!</p>
      </div>

      <table v-else class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Наименование</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ИНН</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Контактное лицо</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Телефон</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Действия</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="org in organizations" :key="org.id" class="hover:bg-gray-50">
            <td class="px-6 py-4">
              <div class="text-sm font-medium text-gray-900">{{ org.full_name }}</div>
              <div v-if="org.short_name" class="text-sm text-gray-500">{{ org.short_name }}</div>
            </td>
            <td class="px-6 py-4 text-sm text-gray-900">{{ org.inn || '—' }}</td>
            <td class="px-6 py-4 text-sm text-gray-900">{{ org.contact_person_name || '—' }}</td>
            <td class="px-6 py-4 text-sm text-gray-900">{{ org.contact_phone || '—' }}</td>
            <td class="px-6 py-4 text-sm text-gray-900">{{ org.email || '—' }}</td>
            <td class="px-6 py-4 text-right text-sm font-medium">
              <button @click="openModal(org)" class="text-blue-600 hover:text-blue-900 mr-3">✏️ Изменить</button>
              <button @click="deleteOrganization(org)" class="text-red-600 hover:text-red-900">🗑️ Удалить</button>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Пагинация -->
      <div v-if="organizations.length > 0 && pagination.last_page > 1" class="px-6 py-4 border-t border-gray-200 flex justify-center gap-2">
        <button 
          v-for="page in pagination.last_page" 
          :key="page"
          @click="changePage(page)"
          :class="[
            'px-3 py-1 rounded',
            pagination.current_page === page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'
          ]"
        >
          {{ page }}
        </button>
      </div>
    </div>

    <!-- Модальное окно создания/редактирования -->
    <div v-if="showModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full flex items-center justify-center">
      <div class="bg-white rounded-lg shadow-xl p-8 max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
        <h3 class="text-xl font-bold mb-4">{{ isEditing ? '✏️ Редактирование организации' : '➕ Новая организация' }}</h3>
        
        <form @submit.prevent="saveOrganization">
          <div class="grid grid-cols-2 gap-4">
            <div class="col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">Полное наименование *</label>
              <input v-model="form.full_name" type="text" required class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Краткое наименование</label>
              <input v-model="form.short_name" type="text" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">ИНН</label>
              <input v-model="form.inn" type="text" maxlength="12" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">КПП</label>
              <input v-model="form.kpp" type="text" maxlength="9" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">ОГРН</label>
              <input v-model="form.ogrn" type="text" maxlength="15" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div class="col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">Юридический адрес</label>
              <input v-model="form.legal_address" type="text" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div class="col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">Фактический адрес</label>
              <input v-model="form.actual_address" type="text" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Контактный телефон</label>
              <input v-model="form.contact_phone" type="text" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
              <input v-model="form.email" type="email" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">ФИО контактного лица</label>
              <input v-model="form.contact_person_name" type="text" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Должность контактного лица</label>
              <input v-model="form.contact_person_position" type="text" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div class="col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">Примечание</label>
              <textarea v-model="form.note" rows="3" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
            </div>
          </div>

          <div v-if="error" class="mt-4 p-3 bg-red-100 text-red-700 rounded-lg">
            {{ error }}
          </div>

          <div class="mt-6 flex justify-end gap-3">
            <button type="button" @click="closeModal" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">Отмена</button>
            <button type="submit" :disabled="saving" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50">
              {{ saving ? 'Сохранение...' : 'Сохранить' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import apiClient from '../api/client'
import { downloadExcel } from '../utils/downloadExcel'

const organizations = ref([])
const loading = ref(true)
const showModal = ref(false)
const isEditing = ref(false)
const saving = ref(false)
const error = ref('')
const searchQuery = ref('')
const pagination = ref({ current_page: 1, last_page: 1 })
const isExporting = ref(false)

const form = ref({
  full_name: '',
  short_name: '',
  inn: '',
  kpp: '',
  ogrn: '',
  legal_address: '',
  actual_address: '',
  contact_phone: '',
  email: '',
  contact_person_name: '',
  contact_person_position: '',
  note: ''
})

let searchTimeout = null

const fetchOrganizations = async (page = 1) => {
  loading.value = true
  try {
    const params = { page }
    if (searchQuery.value) params.search = searchQuery.value
    
    const response = await apiClient.get('/organizations', { params })
    organizations.value = response.data.data
    pagination.value = {
      current_page: response.data.current_page,
      last_page: response.data.last_page
    }
  } catch (err) {
    console.error('Ошибка загрузки:', err)
  } finally {
    loading.value = false
  }
}

const exportToExcel = async () => {
  isExporting.value = true
  try {
    const params = {}
    if (searchQuery.value) params.search = searchQuery.value

    await downloadExcel('/organizations/export', params)
  } catch (err) {
    console.error('Ошибка экспорта:', err)
    alert(err.message)
  } finally {
    isExporting.value = false
  }
}

const debouncedSearch = () => {
  clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => {
    fetchOrganizations(1)
  }, 500)
}

const changePage = (page) => {
  fetchOrganizations(page)
}

const openModal = (org = null) => {
  if (org) {
    isEditing.value = true
    form.value = { ...org }
  } else {
    isEditing.value = false
    form.value = {
      full_name: '',
      short_name: '',
      inn: '',
      kpp: '',
      ogrn: '',
      legal_address: '',
      actual_address: '',
      contact_phone: '',
      email: '',
      contact_person_name: '',
      contact_person_position: '',
      note: ''
    }
  }
  error.value = ''
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
}

const saveOrganization = async () => {
  saving.value = true
  error.value = ''
  
  try {
    if (isEditing.value) {
      await apiClient.put(`/organizations/${form.value.id}`, form.value)
    } else {
      await apiClient.post('/organizations', form.value)
    }
    
    closeModal()
    fetchOrganizations(pagination.value.current_page)
  } catch (err) {
    error.value = err.response?.data?.message || 'Ошибка при сохранении'
  } finally {
    saving.value = false
  }
}

const deleteOrganization = async (org) => {
  if (!confirm(`Вы уверены, что хотите удалить организацию "${org.full_name}"?`)) return
  
  try {
    await apiClient.delete(`/organizations/${org.id}`)
    fetchOrganizations(pagination.value.current_page)
  } catch (err) {
    alert('Ошибка при удалении')
  }
}

onMounted(() => {
  fetchOrganizations()
})
</script>