export interface CourseFields {
  course_name: string
  course_code: string | null
}

export interface Course extends CourseFields {
  id: number
  created_at: string
}

export interface AssignmentFields {
  title: string
  description: string | null
  due_date: string | null
  grade: number | null
}

export interface Assignment extends AssignmentFields {
  id: number
  course_id: number
  created_at: string
}

type WireAssignment = Omit<Assignment, 'grade'> & { grade: number | string | null }
type Credentials = { email: string; password: string }

export class ApiError extends Error {
  constructor(public readonly status: number, message: string) {
    super(message)
    this.name = 'ApiError'
  }
}

export function hasExpiredSession(error: unknown) {
  return error instanceof ApiError && (error.status === 401 || error.status === 403)
}

interface RequestOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'DELETE'
  body?: object
  token?: string
  signal?: AbortSignal
}

async function request<T>(path: string, { method = 'GET', body, token, signal }: RequestOptions = {}): Promise<T> {
  const headers = new Headers({ Accept: 'application/json' })
  if (body) headers.set('Content-Type', 'application/json')
  if (token) headers.set('Authorization', `Bearer ${token}`)

  let response: Response
  try {
    response = await fetch(`/api${path}`, {
      method,
      headers,
      body: body ? JSON.stringify(body) : undefined,
      signal,
      cache: 'no-store',
    })
  } catch (error) {
    if (signal?.aborted) throw error
    throw new Error('Could not reach the server. Check your connection and try again.', { cause: error })
  }

  if (response.status === 204) return undefined as T

  const payload = response.headers.get('content-type')?.includes('application/json')
    ? await response.json().catch(() => null)
    : null

  if (!response.ok) {
    const message = typeof payload?.error === 'string' && response.status < 500
      ? payload.error
      : 'The server could not complete the request. Try again.'
    throw new ApiError(response.status, message)
  }

  if (payload === null) throw new Error('The server returned an unexpected response. Try again.')
  return payload as T
}

export function register(fields: Credentials & { name: string }, signal: AbortSignal) {
  return request<{ user_id: number }>('/register', { method: 'POST', body: fields, signal })
}

export function login(fields: Credentials, signal: AbortSignal) {
  return request<{ token: string }>('/login', { method: 'POST', body: fields, signal })
}

export function logout(token: string) {
  return request<void>('/logout', { method: 'POST', token })
}

function normalizeAssignment(assignment: WireAssignment): Assignment {
  return { ...assignment, grade: assignment.grade === null ? null : Number(assignment.grade) }
}

export function studentApi(token: string, onExpiredSession: () => void) {
  async function authenticated<T>(path: string, options: RequestOptions): Promise<T> {
    try {
      return await request<T>(path, { ...options, token })
    } catch (error) {
      if (!options.signal?.aborted && hasExpiredSession(error)) onExpiredSession()
      throw error
    }
  }

  return {
    async listCourses(signal: AbortSignal) {
      const result = await authenticated<{ courses: Course[] }>('/courses', { signal })
      return result.courses
    },
    async getCourse(id: number, signal: AbortSignal) {
      const result = await authenticated<{ course: Course }>(`/courses/${id}`, { signal })
      return result.course
    },
    createCourse(body: CourseFields, signal: AbortSignal) {
      return authenticated<{ course_id: number }>('/courses', { method: 'POST', body, signal })
    },
    updateCourse(id: number, body: CourseFields, signal: AbortSignal) {
      return authenticated<unknown>(`/courses/${id}`, { method: 'PUT', body, signal })
    },
    deleteCourse(id: number, signal: AbortSignal) {
      return authenticated<void>(`/courses/${id}`, { method: 'DELETE', signal })
    },
    async listAssignments(signal: AbortSignal) {
      const result = await authenticated<{ assignments: WireAssignment[] }>('/assignments', { signal })
      return result.assignments.map(normalizeAssignment)
    },
    async getAssignment(id: number, signal: AbortSignal) {
      const result = await authenticated<{ assignment: WireAssignment }>(`/assignments/${id}`, { signal })
      return normalizeAssignment(result.assignment)
    },
    createAssignment(body: AssignmentFields & { course_id: number }, signal: AbortSignal) {
      return authenticated<{ assignment_id: number }>('/assignments', { method: 'POST', body, signal })
    },
    updateAssignment(id: number, body: AssignmentFields, signal: AbortSignal) {
      return authenticated<unknown>(`/assignments/${id}`, { method: 'PUT', body, signal })
    },
    deleteAssignment(id: number, signal: AbortSignal) {
      return authenticated<void>(`/assignments/${id}`, { method: 'DELETE', signal })
    },
  }
}

export type StudentApi = ReturnType<typeof studentApi>
