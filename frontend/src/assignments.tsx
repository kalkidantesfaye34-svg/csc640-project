import { useCallback, useId, useRef, useState } from 'react'
import { Link, useLocation, useNavigate, useParams, useSearchParams } from 'react-router'
import type { Assignment, Course, StudentApi } from './api'
import { AssignmentForm } from './forms'
import { useResource } from './requests'
import { BackLink, DeleteAction, EmptyState, Loading, PageHeader, ResourceError } from './ui'

const dateFormat = new Intl.DateTimeFormat(undefined, {
  month: 'short', day: 'numeric', year: 'numeric', timeZone: 'UTC',
})

function formatDueDate(date: string) {
  return dateFormat.format(new Date(`${date}T00:00:00Z`))
}

function sortByDueDate(left: Assignment, right: Assignment) {
  if (left.due_date === right.due_date) return left.id - right.id
  if (left.due_date === null) return 1
  if (right.due_date === null) return -1
  return left.due_date.localeCompare(right.due_date)
}

function Grade({ value }: { value: number | null }) {
  return <span className={`grade${value === null ? ' ungraded' : ''}`}>{value === null ? 'Ungraded' : `${value}%`}</span>
}

export function AssignmentList({ assignments, courses }: { assignments: Assignment[]; courses: Course[] }) {
  const courseNames = new Map(courses.map((course) => [course.id, course.course_name]))

  return (
    <div className="surface table-panel">
      <table className="assignment-table" role="table">
        <thead><tr><th scope="col">Assignment</th><th scope="col">Course</th><th scope="col">Due date</th><th scope="col">Grade</th></tr></thead>
        <tbody>
          {[...assignments].sort(sortByDueDate).map((assignment) => (
            <tr key={assignment.id}>
              <td><Link to={`/assignments/${assignment.id}`}>{assignment.title}</Link></td>
              <td>{courseNames.get(assignment.course_id) ?? 'Course unavailable'}</td>
              <td>{assignment.due_date ? <time dateTime={assignment.due_date}>{formatDueDate(assignment.due_date)}</time> : 'No due date'}</td>
              <td><Grade value={assignment.grade} /></td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}

export function AssignmentsPage({ api }: { api: StudentApi }) {
  const location = useLocation()
  const navigate = useNavigate()
  const [creating, setCreating] = useState(location.state?.createAssignment === true)
  const addButton = useRef<HTMLButtonElement>(null)
  const filterId = useId()
  const [search, setSearch] = useSearchParams()
  const load = useCallback(async (signal: AbortSignal) => {
    const [assignments, courses] = await Promise.all([api.listAssignments(signal), api.listCourses(signal)])
    return { assignments, courses }
  }, [api])
  const { result, reload } = useResource(load)

  if (result.status === 'loading') return <><PageHeader title="Assignments" /><Loading /></>
  if (result.status === 'error') return <><PageHeader title="Assignments" /><ResourceError error={result.error} retry={reload} /></>

  const { assignments, courses } = result.data
  const requestedCourse = search.get('course')
  const activeCourse = courses.find((course) => String(course.id) === requestedCourse)
  const selectedCourse = activeCourse ? String(activeCourse.id) : ''
  const visible = activeCourse ? assignments.filter((assignment) => assignment.course_id === activeCourse.id) : assignments

  function closeForm() {
    setCreating(false)
    requestAnimationFrame(() => addButton.current?.focus())
  }

  return (
    <>
      <PageHeader title="Assignments">
        {courses.length > 0 && !creating && <button ref={addButton} className="button primary" onClick={() => setCreating(true)}><span aria-hidden="true">+</span> Add assignment</button>}
      </PageHeader>
      {courses.length === 0 ? (
        <EmptyState title="Add a course first" action={<Link to="/courses" state={{ createCourse: true }} className="button primary">Add a course</Link>}>
          Every assignment belongs to a course.
        </EmptyState>
      ) : (
        <>
          {creating && <AssignmentForm courses={courses} selectedCourse={selectedCourse} save={api.createAssignment}
            onSaved={({ assignment_id }) => void navigate(`/assignments/${assignment_id}`)} onCancel={closeForm} />}
          <div className="list-toolbar">
            <div className="inline-field">
              <label htmlFor={filterId}>Course</label>
              <select id={filterId} value={selectedCourse} onChange={(event) => setSearch(event.target.value ? { course: event.target.value } : {}, { replace: true })}>
                <option value="">All courses</option>
                {courses.map((course) => <option key={course.id} value={course.id}>{course.course_name}{course.course_code ? ` (${course.course_code})` : ''}</option>)}
              </select>
            </div>
          </div>
          {visible.length ? <AssignmentList assignments={visible} courses={courses} /> : (
            <EmptyState title={activeCourse ? 'No assignments for this course' : 'No assignments yet'}>
              {creating ? 'Your saved assignments will appear here.' : 'Add an assignment to track its due date and grade.'}
            </EmptyState>
          )}
        </>
      )}
    </>
  )
}

export function AssignmentDetailsPage({ api }: { api: StudentApi }) {
  const { id } = useParams()
  const assignmentId = Number(id)
  if (!id || !/^\d+$/.test(id) || !Number.isSafeInteger(assignmentId) || assignmentId < 1) {
    return <EmptyState title="Assignment unavailable" action={<Link className="button secondary" to="/assignments">All assignments</Link>} />
  }
  return <AssignmentDetails key={assignmentId} id={assignmentId} api={api} />
}

function AssignmentDetails({ id, api }: { id: number; api: StudentApi }) {
  const navigate = useNavigate()
  const [editing, setEditing] = useState(false)
  const editButton = useRef<HTMLButtonElement>(null)
  const load = useCallback(async (signal: AbortSignal) => {
    const [assignment, courses] = await Promise.all([api.getAssignment(id, signal), api.listCourses(signal)])
    return { assignment, course: courses.find((course) => course.id === assignment.course_id) }
  }, [api, id])
  const { result, reload } = useResource(load)

  if (result.status === 'loading') return <><PageHeader title="Assignment" /><Loading /></>
  if (result.status === 'error') return <><PageHeader title="Assignment" /><ResourceError error={result.error} retry={reload}
    missing={{ name: 'Assignment', to: '/assignments', label: 'All assignments' }} /></>

  const { assignment, course } = result.data

  return (
    <>
      <BackLink to="/assignments">All assignments</BackLink>
      <PageHeader title={assignment.title}>
        {!editing && <button ref={editButton} className="button secondary" onClick={() => setEditing(true)}>Edit assignment</button>}
        {!editing && <DeleteAction kind="assignment" name={assignment.title} remove={(signal) => api.deleteAssignment(id, signal)}
          onDeleted={() => void navigate('/assignments', { replace: true })} />}
      </PageHeader>
      {editing ? <AssignmentForm assignment={assignment} save={(fields, signal) => api.updateAssignment(id, fields, signal)}
        onSaved={() => { setEditing(false); reload() }} onCancel={() => {
          setEditing(false)
          requestAnimationFrame(() => editButton.current?.focus())
        }} /> : (
        <dl className="surface details-grid">
          <div><dt>Course</dt><dd>{course ? <Link to={`/courses/${course.id}`}>{course.course_name}</Link> : 'Course unavailable'}</dd></div>
          <div><dt>Due date</dt><dd>{assignment.due_date ? <time dateTime={assignment.due_date}>{formatDueDate(assignment.due_date)}</time> : 'No due date'}</dd></div>
          <div><dt>Grade</dt><dd><Grade value={assignment.grade} /></dd></div>
          {assignment.description && <div className="full-width detail-description"><dt>Description</dt><dd>{assignment.description}</dd></div>}
        </dl>
      )}
    </>
  )
}
