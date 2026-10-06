<template>
  <div class="min-h-screen bg-gray-100 p-8">
    <div class="max-w-7xl mx-auto">
      <!-- Заголовок -->
      <div class="mb-6 flex justify-between items-center">
        <h1 class="text-3xl font-bold text-gray-800">🔔 Уведомления о повторном обучении</h1>
        <div class="flex gap-3">
          <button 
            @click="exportToExcel"
            :disabled="isExporting"
            class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition disabled:opacity-50"
          >
            {{ isExporting ? '⏳ Подготовка...' : '📊 Экспорт в Excel' }}
          </button>
          <button 
            @click="logout" 
            class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition"
          >
            Выйти
          </button>
        </div>
      </div>

      <!-- Фильтры -->
      <div class="bg-white rounded-lg shadow mb-6 p-4">
        <div class="flex gap-4">
          <select 
            v-model="colorFilter" 
            @change="fetchNotifications"
            class="px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            <option value="">Все уведомления</option>
            <option value="red"> Срочно (менее 60 дней)</option>
            <option value="yellow"> Скоро (60-120 дней)</option>
            <option value="green"> Запланировано (более 120 дней)</option>
          </select>
        </div>
      </div>

      <!-- Таблица уведомлений -->
      <div class="bg-white rounded-lg shadow overflow-hidden">
        <div v-if="loading" class="p-8 text-center">
          <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
          <p class="mt-2 text-gray-600">Загрузка...</p>
        </div>

        <div v-else-if="notifications.length === 0" class="p-8 text-center text-gray-500">
          <p class="text-xl">📭 Уведомлений нет</p>
          <p class="text-sm mt-2">Все сотрудники вовремя прошли обучение!</p>
        </div>

        <table v-else class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Сотрудник
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Организация
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Программа
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Последнее обучение
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Следующее обучение
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Дней осталось
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Статус
              </th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr 
              v-for="notification in notifications" 
              :key="notification.id"
              :class="getRowClass(notification.color)"
            >
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm font-medium text-gray-900">
                  {{ notification.employee_name }}
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-gray-900">{{ notification.organization_name }}</div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-gray-900">{{ notification.program_name }}</div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                {{ notification.last_completion_date }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                {{ notification.next_training_date }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <span 
                  :class="getDaysLeftClass(notification.days_left)"
                  class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full"
                >
                  {{ notification.days_left }} дн.
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <span 
                  :class="getColorBadge(notification.color)"
                  class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full"
                >
                  {{ getStatusText(notification.color) }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>

        <!-- Пагинация -->
        <div v-if="notifications.length > 0 && pagination.last_page > 1" class="px-6 py-4 border-t border-gray-200 flex justify-center gap-2">
          <button 
            v-for="page in pagination.last_page" 
            :key="page"
            @click="changePage(page)"
            :class="[
              'px-3 py-1 rounded',
              pagination.current_page === page 
                ? 'bg-blue-600 text-white' 
                : 'bg-gray-200 text-gray-700 hover:bg-gray-300'
            ]"
          >
            {{ page }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import apiClient from '../api/client'
import { downloadExcel } from '../utils/downloadExcel'

const notifications = ref([])
const loading = ref(true)
const colorFilter = ref('')
const isExporting = ref(false)
const pagination = ref({
  current_page: 1,
  last_page: 1,
  total: 0
})

const fetchNotifications = async (page = 1) => {
  loading.value = true
  try {
    const params = { page }
    if (colorFilter.value) {
      params.color = colorFilter.value
    }
    
    const response = await apiClient.get('/notifications', { params })
    notifications.value = response.data.data
    pagination.value = {
      current_page: response.data.current_page,
      last_page: response.data.last_page,
      total: response.data.total
    }
  } catch (error) {
    console.error('Ошибка загрузки уведомлений:', error)
    notifications.value = []
  } finally {
    loading.value = false
  }
}

const changePage = (page) => {
  fetchNotifications(page)
}

const exportToExcel = async () => {
  isExporting.value = true
  try {
    const params = {}
    if (colorFilter.value) params.color = colorFilter.value

    await downloadExcel('/notifications/export', params)
  } catch (err) {
    console.error('Ошибка экспорта:', err)
    alert(err.message)
  } finally {
    isExporting.value = false
  }
}

const getRowClass = (color) => {
  const classes = {
    red: 'bg-red-50 hover:bg-red-100',
    yellow: 'bg-yellow-50 hover:bg-yellow-100',
    green: 'bg-green-50 hover:bg-green-100'
  }
  return classes[color] || ''
}

const getDaysLeftClass = (days) => {
  if (days < 0) return 'bg-red-600 text-white'
  if (days <= 60) return 'bg-red-500 text-white'
  if (days <= 120) return 'bg-yellow-500 text-white'
  return 'bg-green-500 text-white'
}

const getColorBadge = (color) => {
  const classes = {
    red: 'bg-red-100 text-red-800',
    yellow: 'bg-yellow-100 text-yellow-800',
    green: 'bg-green-100 text-green-800'
  }
  return classes[color] || 'bg-gray-100 text-gray-800'
}

const getStatusText = (color) => {
  const texts = {
    red: '🔴 Срочно',
    yellow: '🟡 Скоро',
    green: '🟢 Запланировано'
  }
  return texts[color] || color
}

const logout = () => {
  localStorage.removeItem('auth_token')
  localStorage.removeItem('user')
  window.location.href = '/login'
}

onMounted(() => {
  fetchNotifications()
})
</script>