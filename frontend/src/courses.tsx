import { useCallback, useRef, useState } from 'react'
import { Link, useLocation, useNavigate, useParams } from 'react-router'
import type { StudentApi } from './api'
import { AssignmentList } from './assignments'
import { CourseForm } from './forms'
import { useResource } from './requests'
import { BackLink, DeleteAction, EmptyState, Loading, PageHeader, ResourceError } from './ui'

export function CoursesPage({ api }: { api: StudentApi }) {
  const location = useLocation()
  const navigate = useNavigate()
  const [creating, setCreating] = useState(location.state?.createCourse === true)
  const addButton = useRef<HTMLButtonElement>(null)
  const { result, reload } = useResource(api.listCourses)

  return (
    <>
      <PageHeader title="Courses">
        {result.status === 'ready' && !creating && <button ref={addButton} className="button primary" onClick={() => setCreating(true)}><span aria-hidden="true">+</span> Add course</button>}
      </PageHeader>
      {result.status === 'loading' && <Loading />}
      {result.status === 'error' && <ResourceError error={result.error} retry={reload} />}
      {result.status === 'ready' && (
        <>
          {creating && <CourseForm save={api.createCourse} onSaved={({ course_id }) => void navigate(`/courses/${course_id}`)} onCancel={() => {
            setCreating(false)
            requestAnimationFrame(() => addButton.current?.focus())
          }} />}
          {result.data.length ? (
            <ul className="course-grid">
              {result.data.map((course) => (
                <li key={course.id}>
                  <Link to={`/courses/${course.id}`} className="surface course-card">
                    <div className="course-card-top">
                      <span className="course-mark" aria-hidden="true">{Array.from(course.course_name)[0]?.toLocaleUpperCase()}</span>
                      <span className="card-arrow" aria-hidden="true">↗</span>
                    </div>
                    <h2>{course.course_name}</h2>
                    {course.course_code && <span className="course-code">{course.course_code}</span>}
                  </Link>
                </li>
              ))}
            </ul>
          ) : <EmptyState title="No courses yet">Add a course to start organizing your assignments.</EmptyState>}
        </>
      )}
    </>
  )
}

export function CourseDetailsPage({ api }: { api: StudentApi }) {
  const { id } = useParams()
  const courseId = Number(id)
  if (!id || !/^\d+$/.test(id) || !Number.isSafeInteger(courseId) || courseId < 1) {
    return <EmptyState title="Course unavailable" action={<Link className="button secondary" to="/courses">All courses</Link>} />
  }
  return <CourseDetails key={courseId} id={courseId} api={api} />
}

function CourseDetails({ id, api }: { id: number; api: StudentApi }) {
  const navigate = useNavigate()
  const [editing, setEditing] = useState(false)
  const editButton = useRef<HTMLButtonElement>(null)
  const load = useCallback(async (signal: AbortSignal) => {
    const [course, assignments] = await Promise.all([api.getCourse(id, signal), api.listAssignments(signal)])
    return { course, assignments: assignments.filter((assignment) => assignment.course_id === id) }
  }, [api, id])
  const { result, reload } = useResource(load)

  if (result.status === 'loading') return <><PageHeader title="Course" /><Loading /></>
  if (result.status === 'error') return <><PageHeader title="Course" /><ResourceError error={result.error} retry={reload}
    missing={{ name: 'Course', to: '/courses', label: 'All courses' }} /></>

  const { course, assignments } = result.data

  return (
    <>
      <BackLink to="/courses">All courses</BackLink>
      <PageHeader title={course.course_name}>
        {!editing && <button ref={editButton} className="button secondary" onClick={() => setEditing(true)}>Edit course</button>}
        {!editing && <DeleteAction kind="course" name={course.course_name} remove={(signal) => api.deleteCourse(id, signal)}
          onDeleted={() => void navigate('/courses', { replace: true })} />}
      </PageHeader>
      {course.course_code && !editing && <p className="course-detail-code">{course.course_code}</p>}
      {editing && <CourseForm course={course} save={(fields, signal) => api.updateCourse(id, fields, signal)}
        onSaved={() => { setEditing(false); reload() }} onCancel={() => {
          setEditing(false)
          requestAnimationFrame(() => editButton.current?.focus())
        }} />}
      <section aria-labelledby="course-assignments">
        <header className="section-heading">
          <h2 id="course-assignments">Assignments</h2>
          <Link className="button primary" to={`/assignments?course=${id}`} state={{ createAssignment: true }}><span aria-hidden="true">+</span> Add assignment</Link>
        </header>
        {assignments.length ? <AssignmentList assignments={assignments} courses={[course]} /> : (
          <EmptyState title="No assignments yet">Assignments for this course will appear here.</EmptyState>
        )}
      </section>
    </>
  )
}
