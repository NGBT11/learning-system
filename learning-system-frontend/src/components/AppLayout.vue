<template>
  <div class="min-h-screen bg-gray-100">
    <!-- Верхняя панель -->
    <nav class="bg-white shadow-sm border-b border-gray-200">
      <div class="w-full max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-10">
        <div class="flex justify-between h-16">
          <div class="flex">
            <!-- Логотип -->
            <div class="flex-shrink-0 flex items-center">
              <h1 class="text-xl font-bold text-gray-800">📚 Система учета обучения</h1>
            </div>
            
            <!-- Меню навигации -->
            <div class="hidden sm:ml-6 sm:flex sm:space-x-8">
              <router-link 
                to="/notifications" 
                class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium"
                :class="isActive('/notifications') ? 'border-blue-500 text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
              >
                🔔 Уведомления
              </router-link>
              
              <router-link 
                to="/organizations" 
                class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium"
                :class="isActive('/organizations') ? 'border-blue-500 text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
              >
                 Организации
              </router-link>
              
              <router-link 
                to="/employees" 
                class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium"
                :class="isActive('/employees') ? 'border-blue-500 text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
              >
                👥 Сотрудники
              </router-link>
              
              <router-link 
                to="/programs" 
                class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium"
                :class="isActive('/programs') ? 'border-blue-500 text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
              >
                📖 Программы
              </router-link>
              
              <router-link 
                to="/groups" 
                class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium"
                :class="isActive('/groups') ? 'border-blue-500 text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
              >
                👨‍🎓 Группы
              </router-link>
            </div>
          </div>
          
          <!-- Кнопка выхода -->
          <div class="flex items-center">
            <button 
              @click="logout" 
              class="ml-4 px-4 py-2 bg-red-500 text-white text-sm font-medium rounded-lg hover:bg-red-600 transition"
            >
              Выйти
            </button>
          </div>
        </div>
      </div>
    </nav>

    <!-- Основной контент -->
    <main class="w-full max-w-screen-2xl mx-auto py-6 px-4 sm:px-6 lg:px-10">
      <router-view />
    </main>
  </div>
</template>

<script setup>
import { useRoute } from 'vue-router'

const route = useRoute()

const isActive = (path) => {
  return route.path.startsWith(path)
}

const logout = () => {
  localStorage.removeItem('auth_token')
  localStorage.removeItem('user')
  window.location.href = '/login'
}
</script>