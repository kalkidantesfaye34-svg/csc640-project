import { useEffect, useMemo, useRef, useState } from 'react'
import type { FormEvent } from 'react'
import { Link, NavLink, Navigate, Outlet, Route, Routes, useLocation, useNavigate } from 'react-router'
import { hasExpiredSession, login, logout, register, studentApi } from './api'
import { AssignmentDetailsPage, AssignmentsPage } from './assignments'
import { CourseDetailsPage, CoursesPage } from './courses'
import { readField } from './forms'
import { useSubmission } from './requests'
import { Brand, EmptyState, FormError } from './ui'

const sessionKey = 'course-planner.session'

function readToken() {
  try {
    return sessionStorage.getItem(sessionKey)
  } catch {
    return null
  }
}

function SignInRedirect() {
  const { pathname, search } = useLocation()
  return <Navigate to="/login" replace state={{ from: `${pathname}${search}` }} />
}

function Workspace({ onSignOut }: { onSignOut: () => void }) {
  const { pathname } = useLocation()
  const main = useRef<HTMLElement>(null)

  useEffect(() => {
    main.current?.focus()
  }, [pathname])

  return (
    <div className="workspace">
      <a className="skip-link" href="#main-content">Skip to content</a>
      <aside className="sidebar">
        <Brand />
        <nav className="main-nav" aria-label="Main navigation">
          <NavLink to="/courses"><span className="nav-icon courses-icon" aria-hidden="true" />Courses</NavLink>
          <NavLink to="/assignments"><span className="nav-icon assignments-icon" aria-hidden="true" />Assignments</NavLink>
        </nav>
        <button className="sign-out" onClick={onSignOut}>Sign out <span aria-hidden="true">↗</span></button>
      </aside>
      <main className="workspace-main" id="main-content" ref={main} tabIndex={-1}>
        <Outlet />
      </main>
    </div>
  )
}

function AuthPage({ mode, notice, signedIn, onSignIn }: {
  mode: 'login' | 'register'
  notice: string
  signedIn: boolean
  onSignIn: (token: string) => void
}) {
  const { state } = useLocation()
  const navigate = useNavigate()
  const { pending, error, setError, submit } = useSubmission()
  const isRegistering = mode === 'register'
  const from = typeof state?.from === 'string' && /^\/(courses|assignments)([/?]|$)/.test(state.from)
    ? state.from
    : '/courses'
  const email = typeof state?.email === 'string' ? state.email : ''

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const data = new FormData(event.currentTarget)
    const credentials = { email: readField(data, 'email').trim(), password: readField(data, 'password') }

    if (isRegistering) {
      const name = readField(data, 'name').trim()
      if (!name) {
        setError('Enter your name.')
        return
      }

      void submit((signal) => register({ ...credentials, name }, signal), () => {
        void navigate('/login', { replace: true, state: { from, email: credentials.email, registered: true } })
      })
    } else {
      void submit((signal) => login(credentials, signal), ({ token }) => onSignIn(token))
    }
  }

  if (signedIn) return <Navigate to={from} replace />

  return (
    <main className="auth-page">
      <div className="auth-shell">
        <div className="auth-aside">
          <Brand />
          <div className="auth-art" aria-hidden="true">
            <div className="art-sheet art-sheet-back"><i /><i /><i /></div>
            <div className="art-sheet art-sheet-front"><i /><i /><i /><i /></div>
            <span className="art-date"><i /><i /><i /><i /></span>
          </div>
        </div>
        <div className="auth-content">
          <h1>{isRegistering ? 'Create an account' : 'Sign in'}</h1>
          {!isRegistering && notice && <p className="notice" role="status">{notice}</p>}
          {!isRegistering && state?.registered && <p className="notice" role="status">Account created. Sign in to get started.</p>}
          <form onSubmit={handleSubmit}>
            <fieldset disabled={pending}>
              {isRegistering && <label className="field">
                <span>Name</span>
                <input name="name" autoComplete="name" required maxLength={100} />
              </label>}
              <label className="field">
                <span>Email</span>
                <input name="email" type="email" autoComplete="username" required maxLength={255} defaultValue={email} />
              </label>
              <label className="field">
                <span>Password</span>
                <input name="password" type="password" autoComplete={isRegistering ? 'new-password' : 'current-password'} required />
              </label>
              <FormError message={error} />
              <button className="button primary auth-submit" type="submit">
                {isRegistering ? (pending ? 'Creating account…' : 'Create account') : (pending ? 'Signing in…' : 'Sign in')}
              </button>
            </fieldset>
          </form>
          <p className="auth-switch">
            {isRegistering ? 'Already have an account?' : 'New to Course Planner?'}{' '}
            <Link to={isRegistering ? '/login' : '/register'} state={{ from }}>{isRegistering ? 'Sign in' : 'Create an account'}</Link>
          </p>
        </div>
      </div>
    </main>
  )
}

export default function App() {
  const [{ token, notice }, setSession] = useState(() => ({ token: readToken(), notice: '' }))
  const navigate = useNavigate()

  useEffect(() => {
    try {
      if (token) sessionStorage.setItem(sessionKey, token)
      else sessionStorage.removeItem(sessionKey)
    } catch {
      // The in-memory session still works if browser storage is disabled.
    }
  }, [token])

  const api = useMemo(() => token ? studentApi(token, () => {
    setSession((current) => current.token === token ? { token: null, notice: 'Your session ended. Sign in to continue.' } : current)
  }) : null, [token])

  function signIn(next: string) {
    setSession({ token: next, notice: '' })
  }

  function signOut() {
    if (!token) return

    const signedOut = { token: null, notice: '' }
    setSession(signedOut)
    void navigate('/login', { replace: true })
    void logout(token).catch((error: unknown) => {
      if (!hasExpiredSession(error)) {
        setSession((current) => current === signedOut
          ? { token: null, notice: 'Signed out of this tab. The server could not confirm sign-out.' }
          : current)
      }
    })
  }

  return (
    <Routes>
      <Route index element={<Navigate to={api ? '/courses' : '/login'} replace />} />
      <Route path="/login" element={<AuthPage key="login" mode="login" notice={notice} signedIn={!!api} onSignIn={signIn} />} />
      <Route path="/register" element={<AuthPage key="register" mode="register" notice="" signedIn={!!api} onSignIn={signIn} />} />
      <Route element={api ? <Workspace onSignOut={signOut} /> : <SignInRedirect />}>
        <Route path="/courses" element={api && <CoursesPage api={api} />} />
        <Route path="/courses/:id" element={api && <CourseDetailsPage api={api} />} />
        <Route path="/assignments" element={api && <AssignmentsPage api={api} />} />
        <Route path="/assignments/:id" element={api && <AssignmentDetailsPage api={api} />} />
        <Route path="*" element={<EmptyState title="Page not found" action={<Link className="button secondary" to="/courses">Go to courses</Link>} />} />
      </Route>
    </Routes>
  )
}
