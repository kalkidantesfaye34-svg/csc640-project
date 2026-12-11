import { useEffect, useReducer, useRef, useState } from 'react'

export type Resource<T> =
  | { status: 'loading' }
  | { status: 'error'; error: unknown }
  | { status: 'ready'; data: T }

type Load<T> = (signal: AbortSignal) => Promise<T>

export function useResource<T>(load: Load<T>) {
  const [revision, reload] = useReducer((value: number) => value + 1, 0)
  const [settled, setSettled] = useState<{ load: Load<T>; revision: number; result: Resource<T> }>()

  useEffect(() => {
    const controller = new AbortController()
    const finish = (result: Resource<T>) => {
      if (!controller.signal.aborted) setSettled({ load, revision, result })
    }

    void load(controller.signal).then(
      (data) => finish({ status: 'ready', data }),
      (error: unknown) => finish({ status: 'error', error }),
    )

    return () => controller.abort()
  }, [load, revision])

  const result: Resource<T> = settled?.load === load && settled.revision === revision
    ? settled.result
    : { status: 'loading' }

  return { result, reload }
}

export function errorMessage(error: unknown) {
  return error instanceof Error ? error.message : 'Something went wrong. Try again.'
}

export function useSubmission() {
  const active = useRef<AbortController | null>(null)
  const [pending, setPending] = useState(false)
  const [error, setError] = useState('')

  useEffect(() => () => active.current?.abort(), [])

  async function submit<T>(send: (signal: AbortSignal) => Promise<T>, onSuccess: (result: T) => void) {
    if (active.current) return
    const controller = new AbortController()
    active.current = controller
    setPending(true)
    setError('')

    try {
      const result = await send(controller.signal)
      if (!controller.signal.aborted) onSuccess(result)
    } catch (error) {
      if (!controller.signal.aborted) setError(errorMessage(error))
    } finally {
      active.current = null
      if (!controller.signal.aborted) setPending(false)
    }
  }

  return { pending, error, setError, submit }
}
