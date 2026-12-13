const API_BASE = '/beros/menu/api'

export class ApiError extends Error {
  constructor(status, code, message, data = null) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.code = code
    this.data = data
  }
}

export async function apiFetch(path, options = {}) {
  const isFormData = options.body instanceof FormData
  const headers = {
    Accept: 'application/json',
    ...(!isFormData && options.body ? { 'Content-Type': 'application/json' } : {}),
    ...(options.headers || {}),
  }

  const response = await fetch(`${API_BASE}${path}`, {
    credentials: 'include',
    ...options,
    headers,
  })

  let data = null
  const text = await response.text()
  if (text) {
    try {
      data = JSON.parse(text)
    } catch {
      data = null
    }
  }

  if (!response.ok) {
    const code = data?.error?.code || `HTTP_${response.status}`
    const message = data?.error?.message || `Błąd serwera (HTTP ${response.status}).`
    throw new ApiError(response.status, code, message, data)
  }

  return data
}

export async function apiUploadImage(file) {
  const formData = new FormData()
  formData.append('file', file)
  return apiFetch('/uploads/image.php', {
    method: 'POST',
    body: formData,
  })
}
