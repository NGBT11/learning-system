<template>
  <div>
    <!-- Заголовок и кнопка создания -->
    <div class="mb-6 flex justify-between items-center">
      <h2 class="text-2xl font-bold text-gray-800"> Программы обучения</h2>
      <button 
        @click="openModal()"
        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition"
      >
        + Добавить программу
      </button>
    </div>

    <!-- Фильтры и поиск -->
    <div class="bg-white rounded-lg shadow mb-6 p-4">
      <div class="flex gap-4">
        <select 
          v-model="statusFilter" 
          @change="fetchPrograms"
          class="px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
        >
          <option value="active">✅ Активные</option>
          <option value="archive">🗄️ Архив</option>
          <option value="">Все</option>
        </select>
        
        <input 
          v-model="searchQuery"
          @input="debouncedSearch"
          type="text" 
          placeholder="Поиск по названию программы..."
          class="flex-1 px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
        >
      </div>
    </div>

    <!-- Таблица программ -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
      <div v-if="loading" class="p-8 text-center">
        <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
        <p class="mt-2 text-gray-600">Загрузка...</p>
      </div>

      <div v-else-if="programs.length === 0" class="p-8 text-center text-gray-500">
        <p class="text-xl">📭 Программ не найдено</p>
        <p class="text-sm mt-2">Создайте первую программу обучения!</p>
      </div>

      <table v-else class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Наименование</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Стоимость</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Требования к образованию</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Периодичность</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Статус</th>
            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Действия</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="prog in programs" :key="prog.id" class="hover:bg-gray-50">
            <td class="px-6 py-4">
              <div class="text-sm font-medium text-gray-900">{{ prog.name }}</div>
              <div v-if="prog.duration" class="text-xs text-gray-500">Длительность: {{ prog.duration }}</div>
            </td>
            <td class="px-6 py-4 text-sm text-gray-900 font-medium">{{ prog.cost }} ₽</td>
            <td class="px-6 py-4 text-sm text-gray-900">{{ getEducationLabel(prog.education_requirement) }}</td>
            <td class="px-6 py-4 text-sm text-gray-900">{{ getPeriodLabel(prog.retraining_period_type, prog.retraining_period_months) }}</td>
            <td class="px-6 py-4">
              <span 
                :class="prog.status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'"
                class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full"
              >
                {{ prog.status === 'active' ? '✅ Активна' : '🗄️ Архив' }}
              </span>
            </td>
            <td class="px-6 py-4 text-right text-sm font-medium">
              <button @click="openModal(prog)" class="text-blue-600 hover:text-blue-900 mr-3">✏️ Изменить</button>
              <button @click="deleteProgram(prog)" class="text-red-600 hover:text-red-900">🗑️ Удалить</button>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Пагинация -->
      <div v-if="programs.length > 0 && pagination.last_page > 1" class="px-6 py-4 border-t border-gray-200 flex justify-center gap-2">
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
      <div class="bg-white rounded-lg shadow-xl p-8 max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
        <h3 class="text-xl font-bold mb-4">{{ isEditing ? '✏️ Редактирование программы' : '➕ Новая программа' }}</h3>
        
        <form @submit.prevent="saveProgram">
          <div class="grid grid-cols-2 gap-4">
            <div class="col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">Наименование программы *</label>
              <input v-model="form.name" type="text" required class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div class="col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">Описание</label>
              <textarea v-model="form.description" rows="3" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Стоимость (руб.) *</label>
              <input v-model="form.cost" type="number" step="0.01" required class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Срок обучения (часов/дней)</label>
              <input v-model="form.duration" type="text" placeholder="Например: 72 часа" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Требования к образованию</label>
              <select v-model="form.education_requirement" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="none">Не требуется</option>
                <option value="secondary_special">Средне-профессиональное</option>
                <option value="higher">Высшее</option>
              </select>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Статус программы *</label>
              <select v-model="form.status" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="active">✅ Активна</option>
                <option value="archive">️ Архив</option>
              </select>
            </div>
            
            <div class="col-span-2 border-t pt-4 mt-2">
              <h4 class="text-sm font-semibold text-gray-800 mb-2">Настройки повторного обучения</h4>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Периодичность повторного обучения *</label>
              <select v-model="form.retraining_period_type" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="none">Не требуется</option>
                <option value="1_year">1 год</option>
                <option value="3_years">3 года</option>
                <option value="5_years">5 лет</option>
                <option value="custom">Произвольный срок</option>
              </select>
            </div>
            
            <!-- Поле появляется только если выбран "Произвольный срок" -->
            <div v-if="form.retraining_period_type === 'custom'">
              <label class="block text-sm font-medium text-gray-700 mb-1">Количество месяцев *</label>
              <input v-model="form.retraining_period_months" type="number" min="1" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Заблаговременность уведомления (дней)</label>
              <input v-model="form.notification_advance_days" type="number" min="1" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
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

const programs = ref([])
const loading = ref(true)
const showModal = ref(false)
const isEditing = ref(false)
const saving = ref(false)
const error = ref('')
const searchQuery = ref('')
const statusFilter = ref('active')
const pagination = ref({ current_page: 1, last_page: 1 })

const form = ref({
  name: '',
  description: '',
  cost: 0,
  education_requirement: 'none',
  retraining_period_type: 'none',
  retraining_period_months: null,
  duration: '',
  status: 'active',
  notification_advance_days: 60
})

let searchTimeout = null

const getEducationLabel = (val) => {
  const labels = { none: 'Не требуется', secondary_special: 'Средне-проф.', higher: 'Высшее' }
  return labels[val] || '—'
}

const getPeriodLabel = (type, months) => {
  const labels = { none: 'Не требуется', '1_year': '1 год', '3_years': '3 года', '5_years': '5 лет', custom: `${months} мес.` }
  return labels[type] || '—'
}

const fetchPrograms = async (page = 1) => {
  loading.value = true
  try {
    const params = { page }
    if (statusFilter.value) params.status = statusFilter.value
    if (searchQuery.value) params.search = searchQuery.value
    
    const response = await apiClient.get('/programs', { params })
    programs.value = response.data.data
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

const debouncedSearch = () => {
  clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => fetchPrograms(1), 500)
}

const changePage = (page) => fetchPrograms(page)

const openModal = (prog = null) => {
  if (prog) {
    isEditing.value = true
    form.value = { ...prog }
  } else {
    isEditing.value = false
    form.value = {
      name: '',
      description: '',
      cost: 0,
      education_requirement: 'none',
      retraining_period_type: 'none',
      retraining_period_months: null,
      duration: '',
      status: 'active',
      notification_advance_days: 60
    }
  }
  error.value = ''
  showModal.value = true
}

const closeModal = () => showModal.value = false

const saveProgram = async () => {
  saving.value = true
  error.value = ''
  
  try {
    // Если не выбран произвольный срок, обнуляем поле месяцев
    if (form.value.retraining_period_type !== 'custom') {
      form.value.retraining_period_months = null
    }

    if (isEditing.value) {
      await apiClient.put(`/programs/${form.value.id}`, form.value)
    } else {
      await apiClient.post('/programs', form.value)
    }
    
    closeModal()
    fetchPrograms(pagination.value.current_page)
  } catch (err) {
    error.value = err.response?.data?.message || 'Ошибка при сохранении'
  } finally {
    saving.value = false
  }
}

const deleteProgram = async (prog) => {
  if (!confirm(`Вы уверены, что хотите удалить программу "${prog.name}"?`)) return
  
  try {
    await apiClient.delete(`/programs/${prog.id}`)
    fetchPrograms(pagination.value.current_page)
  } catch (err) {
    alert('Ошибка при удалении')
  }
}

onMounted(() => fetchPrograms())
</script>