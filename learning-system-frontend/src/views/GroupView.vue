<template>
  <div>
    <div class="mb-6 flex justify-between items-center">
      <h2 class="text-2xl font-bold text-gray-800">‍🎓 Группы обучения</h2>
      <button @click="openCreateModal" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
        + Создать группу
      </button>
    </div>

    <!-- Таблица групп -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
      <div v-if="loading" class="p-8 text-center">Загрузка...</div>
      <div v-else-if="groups.length === 0" class="p-8 text-center text-gray-500">Групп не найдено</div>
      
      <table v-else class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Название</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Программа</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Дата начала</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Статус</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Обучающихся</th>
            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Действия</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="group in groups" :key="group.id" class="hover:bg-gray-50">
            <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ group.name }}</td>
            <td class="px-6 py-4 text-sm text-gray-900">{{ group.program?.name }}</td>
            <td class="px-6 py-4 text-sm text-gray-900">{{ group.start_date }}</td>
            <td class="px-6 py-4">
              <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                {{ group.status_label }}
              </span>
            </td>
            <td class="px-6 py-4 text-sm text-gray-900">{{ group.students_count || 0 }} чел.</td>
            <td class="px-6 py-4 text-right text-sm font-medium">
              <button @click="openManageModal(group)" class="text-blue-600 hover:text-blue-900 mr-3"> Управление</button>
              <button @click="deleteGroup(group)" class="text-red-600 hover:text-red-900">🗑️</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Модальное окно создания группы -->
    <div v-if="showCreateModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md">
        <h3 class="text-xl font-bold mb-4">Создание группы</h3>
        <form @submit.prevent="createGroup">
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Название *</label>
            <input v-model="createForm.name" type="text" required class="w-full px-3 py-2 border rounded-lg">
          </div>
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Программа *</label>
            <select v-model="createForm.program_id" required class="w-full px-3 py-2 border rounded-lg">
              <option :value="null">Выберите программу</option>
              <option v-for="p in programs" :key="p.id" :value="p.id">{{ p.name }}</option>
            </select>
          </div>
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Дата начала *</label>
            <input v-model="createForm.start_date" type="date" required class="w-full px-3 py-2 border rounded-lg">
          </div>
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Статус</label>
            <select v-model="createForm.status" class="w-full px-3 py-2 border rounded-lg">
              <option value="enrolling">Набор</option>
              <option value="in_progress">Идёт обучение</option>
            </select>
          </div>
          <div v-if="error" class="mb-4 text-red-600 text-sm">{{ error }}</div>
          <div class="flex justify-end gap-3">
            <button type="button" @click="showCreateModal = false" class="px-4 py-2 bg-gray-300 rounded-lg">Отмена</button>
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg">Создать</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Модальное окно управления группой (Зачисление + Договор) -->
    <div v-if="showManageModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-3xl max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
          <h3 class="text-xl font-bold">👥 Группа: {{ currentGroup?.name }}</h3>
          <button @click="showManageModal = false" class="text-gray-500 hover:text-gray-700 text-2xl">&times;</button>
        </div>

        <div class="mb-6 p-4 bg-gray-50 rounded-lg">
          <p class="text-sm text-gray-600 mb-2"><strong>Программа:</strong> {{ currentGroup?.program?.name }}</p>
          <p class="text-sm text-gray-600 mb-2"><strong>Стоимость за чел.:</strong> {{ currentGroup?.program?.cost }} ₽</p>
          <p class="text-sm text-gray-600"><strong>Всего обучающихся:</strong> {{ currentGroup?.students?.length || 0 }} чел.</p>
        </div>

        <!-- Зачисление -->
        <div class="mb-6">
          <h4 class="text-lg font-semibold mb-2">Зачислить сотрудника</h4>
          <div class="flex gap-2">
            <select v-model="enrollEmployeeId" class="flex-1 px-3 py-2 border rounded-lg">
              <option :value="null">Выберите сотрудника...</option>
              <option v-for="emp in availableEmployees" :key="emp.id" :value="emp.id">
                {{ emp.full_name }} ({{ emp.organization?.short_name || 'Физ. лицо' }})
              </option>
            </select>
            <button @click="enrollStudent" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
              Зачислить
            </button>
          </div>
          <p v-if="enrollError" class="text-red-600 text-sm mt-1">{{ enrollError }}</p>
        </div>

        <!-- Список зачисленных -->
        <div class="mb-6">
          <h4 class="text-lg font-semibold mb-2">Список обучающихся</h4>
          <div v-if="!currentGroup?.students?.length" class="text-gray-500 italic">Пока никого нет</div>
          <ul v-else class="divide-y divide-gray-200 border rounded-lg">
            <li v-for="rec in currentGroup.students" :key="rec.id" class="p-3 flex justify-between items-center hover:bg-gray-50">
              <div>
                <div class="font-medium">{{ rec.employee?.full_name }}</div>
                <div class="text-xs text-gray-500">{{ rec.employee?.organization?.full_name }}</div>
              </div>
              <div class="flex items-center gap-3">
                <span class="text-xs px-2 py-1 bg-blue-100 text-blue-800 rounded">{{ rec.status_label }}</span>
                <button @click="unenrollStudent(rec.id)" class="text-red-600 hover:text-red-800 text-sm">Отчислить</button>
              </div>
            </li>
          </ul>
        </div>

        <!-- Генерация договора -->
        <div class="border-t pt-4">
          <h4 class="text-lg font-semibold mb-2">📄 Договоры</h4>
          <button 
            @click="generateContract" 
            :disabled="!currentGroup?.students?.length || generating"
            class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 disabled:opacity-50"
          >
            {{ generating ? 'Генерация...' : '📝 Сформировать договор (DOCX)' }}
          </button>
          
          <div v-if="generatedContract" class="mt-3 p-3 bg-green-50 border border-green-200 rounded-lg flex justify-between items-center">
            <div>
              <p class="font-medium text-green-800">✅ Договор {{ generatedContract.contract_number }} создан!</p>
              <p class="text-sm text-green-700">Сумма: {{ generatedContract.total_cost }} ₽</p>
            </div>
            <a :href="generatedContract.download_url" target="_blank" class="text-blue-600 underline">Скачать</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import apiClient from '../api/client'

const groups = ref([])
const programs = ref([])
const employees = ref([])
const loading = ref(true)
const showCreateModal = ref(false)
const showManageModal = ref(false)
const currentGroup = ref(null)
const error = ref('')
const enrollEmployeeId = ref(null)
const enrollError = ref('')
const generating = ref(false)
const generatedContract = ref(null)

const createForm = ref({
  name: '',
  program_id: null,
  start_date: '',
  status: 'enrolling'
})

const availableEmployees = computed(() => {
  // Показываем только активных сотрудников
  return employees.value.filter(e => e.status === 'active')
})

const fetchGroups = async () => {
  loading.value = true
  try {
    const res = await apiClient.get('/groups')
    groups.value = res.data.data
  } catch (err) { console.error(err) }
  finally { loading.value = false }
}

const fetchPrograms = async () => {
  const res = await apiClient.get('/programs?status=active')
  programs.value = res.data.data
}

const fetchEmployees = async () => {
  const res = await apiClient.get('/employees?status=active')
  employees.value = res.data.data
}

const openCreateModal = () => {
  createForm.value = { name: '', program_id: null, start_date: '', status: 'enrolling' }
  error.value = ''
  showCreateModal.value = true
}

const createGroup = async () => {
  try {
    await apiClient.post('/groups', createForm.value)
    showCreateModal.value = false
    fetchGroups()
  } catch (err) {
    error.value = err.response?.data?.message || 'Ошибка'
  }
}

const openManageModal = async (group) => {
  try {
    // Загружаем полные данные группы со студентами
    const res = await apiClient.get(`/groups/${group.id}`)
    currentGroup.value = res.data.data
    showManageModal.value = true
    generatedContract.value = null
  } catch (err) { console.error(err) }
}

const enrollStudent = async () => {
  if (!enrollEmployeeId.value) return
  enrollError.value = ''
  try {
    await apiClient.post(`/groups/${currentGroup.value.id}/enroll`, {
      employee_id: enrollEmployeeId.value
    })
    enrollEmployeeId.value = null
    // Обновляем данные группы
    await openManageModal(currentGroup.value) 
  } catch (err) {
    enrollError.value = err.response?.data?.message || 'Ошибка зачисления'
  }
}

const unenrollStudent = async (recordId) => {
  if (!confirm('Отчислить сотрудника из группы?')) return
  try {
    await apiClient.delete(`/groups/${currentGroup.value.id}/unenroll/${recordId}`)
    await openManageModal(currentGroup.value)
  } catch (err) { console.error(err) }
}

const generateContract = async () => {
  generating.value = true
  try {
    const res = await apiClient.post('/contracts/generate', { group_id: currentGroup.value.id })
    generatedContract.value = res.data.contract
  } catch (err) {
    alert('Ошибка генерации: ' + (err.response?.data?.message || err.message))
  } finally {
    generating.value = false
  }
}

const deleteGroup = async (group) => {
  if (!confirm(`Удалить группу "${group.name}"?`)) return
  try {
    await apiClient.delete(`/groups/${group.id}`)
    fetchGroups()
  } catch (err) { console.error(err) }
}

onMounted(() => {
  fetchGroups()
  fetchPrograms()
  fetchEmployees()
})
</script>