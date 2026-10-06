import apiClient from '../api/client'

// Достаёт читаемое сообщение об ошибке из ответа, который пришёл как blob
async function readableMessage(err) {
  const data = err.response?.data

  if (data instanceof Blob) {
    try {
      const parsed = JSON.parse(await data.text())
      if (parsed.message) return parsed.message
    } catch (e) {
      // тело не JSON — покажем хотя бы код ответа
    }
    return `Ошибка сервера: ${err.response.status}`
  }

  return err.response?.data?.message || err.message || 'Не удалось скачать файл'
}

// Запасное имя, если заголовок ответа недоступен браузеру:
// employees/export -> employees_export_2026-09-30.xlsx
function fallbackFileName(url) {
  const section = url.replace(/^\/+/, '').split('/')[0] || 'export'
  const now = new Date()
  const date = [
    now.getFullYear(),
    String(now.getMonth() + 1).padStart(2, '0'),
    String(now.getDate()).padStart(2, '0'),
  ].join('-')

  return `${section}_export_${date}.xlsx`
}

/**
 * Скачивает xlsx-выгрузку с указанного эндпоинта.
 *
 * При ошибке бросает Error с понятным текстом, чтобы вызывающий код
 * показал его пользователю.
 */
export async function downloadExcel(url, params = {}) {
  let response

  try {
    // responseType: 'blob' — иначе axios попытается разобрать xlsx как JSON
    response = await apiClient.get(url, { params, responseType: 'blob' })
  } catch (err) {
    throw new Error(await readableMessage(err))
  }

  // Имя файла берём из заголовка ответа, если сервер его прислал
  let fileName = fallbackFileName(url)
  const disposition = response.headers['content-disposition']
  const match = disposition && disposition.match(/filename\*?=(?:UTF-8'')?"?([^";]+)"?/i)
  if (match && match[1]) fileName = decodeURIComponent(match[1])

  const objectUrl = window.URL.createObjectURL(response.data)
  const link = document.createElement('a')
  link.href = objectUrl
  link.download = fileName
  document.body.appendChild(link)
  link.click()
  link.remove()
  window.URL.revokeObjectURL(objectUrl)
}
