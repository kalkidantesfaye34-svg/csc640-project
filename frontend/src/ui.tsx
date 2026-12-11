import { useEffect, useId, useRef } from 'react'
import type { FormEventHandler, ReactNode } from 'react'
import { Link } from 'react-router'
import { ApiError } from './api'
import { errorMessage, useSubmission } from './requests'

export function Brand() {
  return (
    <div className="brand">
      <span className="brand-mark" aria-hidden="true"><i /><i /><i /></span>
      <span>Course Planner</span>
    </div>
  )
}

export function PageHeader({ title, children }: { title: string; children?: ReactNode }) {
  return (
    <header className="page-heading">
      <h1>{title}</h1>
      {children && <div className="page-actions">{children}</div>}
    </header>
  )
}

export function BackLink({ to, children }: { to: string; children: ReactNode }) {
  return <Link className="back-link" to={to}><span aria-hidden="true">←</span> {children}</Link>
}

export function Loading() {
  return <p className="state-panel loading-state" role="status"><span className="spinner" aria-hidden="true" /> Loading…</p>
}

export function EmptyState({ title, children, action }: { title: string; children?: ReactNode; action?: ReactNode }) {
  return (
    <section className="state-panel empty-state">
      <span className="empty-mark" aria-hidden="true"><i /><i /><i /></span>
      <h2>{title}</h2>
      {children && <p>{children}</p>}
      {action}
    </section>
  )
}

export function ResourceError({ error, retry, missing }: {
  error: unknown
  retry: () => void
  missing?: { name: string; to: string; label: string }
}) {
  if (missing && error instanceof ApiError && error.status === 404) {
    return <EmptyState title={`${missing.name} unavailable`} action={<Link className="button secondary" to={missing.to}>{missing.label}</Link>}>
      {`This ${missing.name.toLowerCase()} may have been removed or you may not have access to it.`}
    </EmptyState>
  }

  return (
    <div className="state-panel">
      <p role="alert">{errorMessage(error)}</p>
      <button className="button secondary" onClick={retry}>Try again</button>
    </div>
  )
}

export function FormError({ message }: { message: string }) {
  return message ? <p className="notice error-notice" role="alert">{message}</p> : null
}

export function FormPanel({ title, children, pending, error, submitLabel, onSubmit, onCancel }: {
  title: string
  children: ReactNode
  pending: boolean
  error: string
  submitLabel: string
  onSubmit: FormEventHandler<HTMLFormElement>
  onCancel: () => void
}) {
  const titleId = useId()
  const form = useRef<HTMLFormElement>(null)

  useEffect(() => {
    form.current?.querySelector('input')?.focus()
  }, [])

  return (
    <section className="surface form-panel" aria-labelledby={titleId}>
      <h2 id={titleId}>{title}</h2>
      <form ref={form} onSubmit={onSubmit}>
        <fieldset disabled={pending}>
          {children}
          <FormError message={error} />
          <div className="form-actions">
            <button className="button primary" type="submit">{pending ? 'Saving…' : submitLabel}</button>
            <button className="button secondary" type="button" onClick={onCancel}>Cancel</button>
          </div>
        </fieldset>
      </form>
    </section>
  )
}

export function DeleteAction({ kind, name, remove, onDeleted }: {
  kind: 'course' | 'assignment'
  name: string
  remove: (signal: AbortSignal) => Promise<void>
  onDeleted: () => void
}) {
  const dialog = useRef<HTMLDialogElement>(null)
  const titleId = useId()
  const descriptionId = useId()
  const { pending, error, setError, submit } = useSubmission()

  function open() {
    setError('')
    dialog.current?.showModal()
  }

  return (
    <>
      <button className="button danger-outline" onClick={open}>Delete {kind}</button>
      <dialog ref={dialog} aria-labelledby={titleId} aria-describedby={descriptionId} onCancel={(event) => {
        if (pending) event.preventDefault()
      }}>
        <h2 id={titleId}>Delete {kind}?</h2>
        <p id={descriptionId}>
          {kind === 'course' ? <>Deleting <strong>{name}</strong> also deletes all its assignments.</> : <>This will permanently delete <strong>{name}</strong>.</>}
        </p>
        <FormError message={error} />
        <div className="form-actions dialog-actions">
          <button className="button secondary" disabled={pending} onClick={() => dialog.current?.close()}>Cancel</button>
          <button className="button danger" disabled={pending} onClick={() => void submit(remove, () => {
            dialog.current?.close()
            onDeleted()
          })}>{pending ? 'Deleting…' : `Delete ${kind}`}</button>
        </div>
      </dialog>
    </>
  )
}
