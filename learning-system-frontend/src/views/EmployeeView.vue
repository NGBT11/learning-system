<template>
  <div>
    <!-- Заголовок и кнопка создания -->
    <div class="mb-6 flex justify-between items-center">
      <h2 class="text-2xl font-bold text-gray-800"> Сотрудники</h2>
      <button 
        @click="openModal()"
        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition"
      >
        + Добавить сотрудника
      </button>
    </div>

    <!-- Фильтры и поиск -->
    <div class="bg-white rounded-lg shadow mb-6 p-4">
      <div class="flex gap-4 items-center">
        <select 
          v-model="statusFilter" 
          @change="fetchEmployees"
          class="px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
        >
          <option value="active">✅ Активные</option>
          <option value="fired">❌ Уволенные</option>
          <option value="">Все</option>
        </select>
        
        <input 
          v-model="searchQuery"
          @input="debouncedSearch"
          type="text" 
          placeholder="Поиск по ФИО..."
          class="flex-1 px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
        >

        <!-- КНОПКА ЭКСПОРТА -->
        <button 
          @click="exportToExcel"
          :disabled="isExporting"
          class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition disabled:opacity-50 flex items-center gap-2"
        >
          <span v-if="isExporting">⏳ Подготовка...</span>
          <span v-else>📊 Экспорт в Excel</span>
        </button>
      </div>
    </div>

    <!-- Таблица сотрудников -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
      <div v-if="loading" class="p-8 text-center">
        <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
        <p class="mt-2 text-gray-600">Загрузка...</p>
      </div>

      <div v-else-if="employees.length === 0" class="p-8 text-center text-gray-500">
        <p class="text-xl">📭 Сотрудников не найдено</p>
        <p class="text-sm mt-2">Создайте первого сотрудника!</p>
      </div>

      <table v-else class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ФИО</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Организация</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Должность</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Статус</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Дата увольнения</th>
            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Действия</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="emp in employees" :key="emp.id" class="hover:bg-gray-50">
            <td class="px-6 py-4">
              <div class="text-sm font-medium text-gray-900">{{ emp.full_name }}</div>
              <div v-if="emp.email" class="text-sm text-gray-500">{{ emp.email }}</div>
            </td>
            <td class="px-6 py-4 text-sm text-gray-900">
              {{ emp.organization?.full_name || 'Физ. лицо' }}
            </td>
            <td class="px-6 py-4 text-sm text-gray-900">{{ emp.position || '—' }}</td>
            <td class="px-6 py-4">
              <span 
                :class="emp.status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full"
              >
                {{ emp.status === 'active' ? '✅ Активен' : '❌ Уволен' }}
              </span>
            </td>
            <td class="px-6 py-4 text-sm text-gray-900">{{ emp.fired_date || '—' }}</td>
            <td class="px-6 py-4 text-right text-sm font-medium">
              <button @click="openModal(emp)" class="text-blue-600 hover:text-blue-900 mr-3">✏️ Изменить</button>
              <button @click="deleteEmployee(emp)" class="text-red-600 hover:text-red-900">🗑️ Удалить</button>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Пагинация -->
      <div v-if="employees.length > 0 && pagination.last_page > 1" class="px-6 py-4 border-t border-gray-200 flex justify-center gap-2">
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
    <div v-if="showModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full flex items-center justify-center z-50">
      <div class="bg-white rounded-lg shadow-xl p-8 max-w-3xl w-full mx-4 max-h-[90vh] overflow-y-auto">
        <h3 class="text-xl font-bold mb-4">{{ isEditing ? '✏️ Редактирование сотрудника' : '➕ Новый сотрудник' }}</h3>
        
        <form @submit.prevent="saveEmployee">
          <!-- Основные данные -->
          <div class="grid grid-cols-2 gap-4 mb-6">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Фамилия *</label>
              <input v-model="form.last_name" type="text" required class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Имя *</label>
              <input v-model="form.first_name" type="text" required class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Отчество</label>
              <input v-model="form.middle_name" type="text" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Дата рождения</label>
              <input v-model="form.birth_date" type="date" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Телефон</label>
              <input v-model="form.phone" type="text" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
              <input v-model="form.email" type="email" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Организация</label>
              <select v-model="form.organization_id" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option :value="null">Физическое лицо</option>
                <option v-for="org in organizations" :key="org.id" :value="org.id">
                  {{ org.full_name }}
                </option>
              </select>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Должность</label>
              <input v-model="form.position" type="text" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Статус *</label>
              <select v-model="form.status" @change="handleStatusChange" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="active">✅ Активен</option>
                <option value="fired">❌ Уволен</option>
              </select>
            </div>
            
            <div v-if="form.status === 'fired'">
              <label class="block text-sm font-medium text-gray-700 mb-1">Дата увольнения</label>
              <input v-model="form.fired_date" type="date" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
          </div>

          <!-- Образование -->
          <div class="border-t-2 border-blue-200 pt-6 mb-6">
            <div class="flex justify-between items-center mb-4 bg-blue-50 p-3 rounded-lg">
              <h4 class="text-lg font-bold text-blue-800">📚 Образование</h4>
              <button 
                type="button"
                @click="addEducation"
                class="px-4 py-2 bg-green-600 text-white font-semibold text-sm rounded-lg hover:bg-green-700 shadow-md transition-all hover:shadow-lg"
              >
                ➕ Добавить запись об образовании
              </button>
            </div>

            <div v-if="form.educations.length === 0" class="text-center py-8 bg-gray-50 rounded-lg border-2 border-dashed border-gray-300">
              <p class="text-gray-500 text-sm">
                📝 Записи об образовании не добавлены.<br>
                <span class="text-xs italic">Нажмите кнопку выше, чтобы добавить</span>
              </p>
            </div>

            <div v-for="(edu, index) in form.educations" :key="index" class="bg-white border-2 border-blue-100 p-4 rounded-lg mb-4 shadow-sm">
              <div class="flex justify-between items-center mb-3 pb-2 border-b border-gray-200">
                <span class="text-sm font-bold text-blue-700">📖 Запись об образовании #{{ index + 1 }}</span>
                <button 
                  type="button"
                  @click="removeEducation(index)"
                  class="px-3 py-1 bg-red-500 text-white text-xs rounded hover:bg-red-600 transition"
                >
                  🗑️ Удалить запись
                </button>
              </div>
              
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block text-xs font-medium text-gray-700 mb-1">Уровень образования *</label>
                  <select v-model="edu.level" class="w-full px-3 py-2 border-2 border-gray-300 rounded text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="higher">Высшее</option>
                    <option value="secondary_special">Средне-профессиональное</option>
                    <option value="secondary_general">Среднее общее</option>
                    <option value="other">Иное</option>
                  </select>
                </div>
                
                <div>
                  <label class="block text-xs font-medium text-gray-700 mb-1">Год окончания *</label>
                  <input v-model="edu.graduation_year" type="number" min="1900" :max="currentYear + 10" class="w-full px-3 py-2 border-2 border-gray-300 rounded text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div class="col-span-2">
                  <label class="block text-xs font-medium text-gray-700 mb-1">Учебное заведение *</label>
                  <input v-model="edu.institution" type="text" placeholder="Например: МГУ им. Ломоносова" class="w-full px-3 py-2 border-2 border-gray-300 rounded text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div class="col-span-2">
                  <label class="block text-xs font-medium text-gray-700 mb-1">Специальность *</label>
                  <input v-model="edu.specialty" type="text" placeholder="Например: Информатика и вычислительная техника" class="w-full px-3 py-2 border-2 border-gray-300 rounded text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
              </div>
            </div>
          </div>

          <div v-if="error" class="mb-4 p-3 bg-red-100 text-red-700 rounded-lg">
            {{ error }}
          </div>

          <div class="flex justify-end gap-3">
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
import { ref, onMounted, computed } from 'vue'
import apiClient from '../api/client'
import { downloadExcel } from '../utils/downloadExcel'

const employees = ref([])
const organizations = ref([])
const loading = ref(true)
const showModal = ref(false)
const isEditing = ref(false)
const saving = ref(false)
const isExporting = ref(false)
const error = ref('')
const searchQuery = ref('')
const statusFilter = ref('active')
const pagination = ref({ current_page: 1, last_page: 1 })

const currentYear = new Date().getFullYear()

const form = ref({
  last_name: '',
  first_name: '',
  middle_name: '',
  birth_date: '',
  phone: '',
  email: '',
  organization_id: null,
  position: '',
  status: 'active',
  fired_date: '',
  educations: []
})

let searchTimeout = null

const fetchEmployees = async (page = 1) => {
  loading.value = true
  try {
    const params = { page, status: statusFilter.value }
    if (searchQuery.value) params.search = searchQuery.value
    
    const response = await apiClient.get('/employees', { params })
    employees.value = response.data.data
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

const fetchOrganizations = async () => {
  try {
    const response = await apiClient.get('/organizations')
    organizations.value = response.data.data
  } catch (err) {
    console.error('Ошибка загрузки организаций:', err)
  }
}

const debouncedSearch = () => {
  clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => {
    fetchEmployees(1)
  }, 500)
}

const changePage = (page) => {
  fetchEmployees(page)
}

const handleStatusChange = () => {
  if (form.value.status === 'fired' && !form.value.fired_date) {
    form.value.fired_date = new Date().toISOString().split('T')[0]
  } else if (form.value.status === 'active') {
    form.value.fired_date = ''
  }
}

const addEducation = () => {
  form.value.educations.push({
    level: 'higher',
    institution: '',
    graduation_year: currentYear,
    specialty: ''
  })
}

const removeEducation = (index) => {
  form.value.educations.splice(index, 1)
}

const openModal = (emp = null) => {
  if (emp) {
    isEditing.value = true
    form.value = {
      ...emp,
      organization_id: emp.organization?.id || null,
      educations: emp.educations ? emp.educations.map(e => ({...e})) : []
    }
  } else {
    isEditing.value = false
    form.value = {
      last_name: '',
      first_name: '',
      middle_name: '',
      birth_date: '',
      phone: '',
      email: '',
      organization_id: null,
      position: '',
      status: 'active',
      fired_date: '',
      educations: []
    }
  }
  error.value = ''
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
}

const saveEmployee = async () => {
  saving.value = true
  error.value = ''
  
  try {
    if (isEditing.value) {
      await apiClient.put(`/employees/${form.value.id}`, form.value)
    } else {
      await apiClient.post('/employees', form.value)
    }
    
    closeModal()
    fetchEmployees(pagination.value.current_page)
  } catch (err) {
    error.value = err.response?.data?.message || 'Ошибка при сохранении'
  } finally {
    saving.value = false
  }
}

const deleteEmployee = async (emp) => {
  if (!confirm(`Вы уверены, что хотите удалить сотрудника "${emp.full_name}"?`)) return
  
  try {
    await apiClient.delete(`/employees/${emp.id}`)
    fetchEmployees(pagination.value.current_page)
  } catch (err) {
    alert('Ошибка при удалении')
  }
}

const exportToExcel = async () => {
  isExporting.value = true
  try {
    const params = {}
    if (statusFilter.value) params.status = statusFilter.value
    if (searchQuery.value) params.search = searchQuery.value

    await downloadExcel('/employees/export', params)
  } catch (err) {
    console.error('Ошибка экспорта:', err)
    alert(err.message)
  } finally {
    isExporting.value = false
  }
}

onMounted(() => {
  fetchEmployees()
  fetchOrganizations()
})
</script>