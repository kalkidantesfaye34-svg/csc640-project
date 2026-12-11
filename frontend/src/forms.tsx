import { useId } from 'react'
import type { FormEvent } from 'react'
import type { Assignment, AssignmentFields, Course, CourseFields } from './api'
import { useSubmission } from './requests'
import { FormPanel } from './ui'

export function readField(data: FormData, name: string) {
  return String(data.get(name) ?? '')
}

export function CourseForm<Result>({ course, save, onSaved, onCancel }: {
  course?: Course
  save: (fields: CourseFields, signal: AbortSignal) => Promise<Result>
  onSaved: (result: Result) => void
  onCancel: () => void
}) {
  const { pending, error, setError, submit } = useSubmission()

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const data = new FormData(event.currentTarget)
    const courseName = readField(data, 'course_name').trim()
    if (!courseName) {
      setError('Enter a course name.')
      return
    }

    const fields = { course_name: courseName, course_code: readField(data, 'course_code').trim() || null }
    void submit((signal) => save(fields, signal), onSaved)
  }

  return (
    <FormPanel title={course ? 'Edit course' : 'New course'} pending={pending} error={error}
      submitLabel={course ? 'Save changes' : 'Create course'} onSubmit={handleSubmit} onCancel={onCancel}>
      <div className="form-grid course-form-grid">
        <label className="field">
          <span>Course name</span>
          <input name="course_name" required maxLength={150} defaultValue={course?.course_name} />
        </label>
        <label className="field">
          <span>Course code <small>Optional</small></span>
          <input name="course_code" maxLength={50} defaultValue={course?.course_code ?? ''} />
        </label>
      </div>
    </FormPanel>
  )
}

type AssignmentFormProps<Result> = { onSaved: (result: Result) => void; onCancel: () => void } & (
  | { assignment: Assignment; save: (fields: AssignmentFields, signal: AbortSignal) => Promise<Result> }
  | { assignment?: undefined; courses: Course[]; selectedCourse: string; save: (fields: AssignmentFields & { course_id: number }, signal: AbortSignal) => Promise<Result> }
)

export function AssignmentForm<Result>(props: AssignmentFormProps<Result>) {
  const { assignment, onSaved, onCancel } = props
  const { pending, error, setError, submit } = useSubmission()
  const courseId = useId()

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const data = new FormData(event.currentTarget)
    const title = readField(data, 'title').trim()
    if (!title) {
      setError('Enter an assignment title.')
      return
    }

    const description = readField(data, 'description')
    const grade = readField(data, 'grade')
    const fields = {
      title,
      description: description.trim() ? description : null,
      due_date: readField(data, 'due_date') || null,
      grade: grade === '' ? null : Number(grade),
    }

    if (props.assignment) {
      void submit((signal) => props.save(fields, signal), onSaved)
    } else {
      const selectedCourseId = Number(readField(data, 'course_id'))
      void submit((signal) => props.save({ ...fields, course_id: selectedCourseId }, signal), onSaved)
    }
  }

  return (
    <FormPanel title={assignment ? 'Edit assignment' : 'New assignment'} pending={pending} error={error}
      submitLabel={assignment ? 'Save changes' : 'Create assignment'} onSubmit={handleSubmit} onCancel={onCancel}>
      <div className="form-grid">
        <label className="field full-width">
          <span>Title</span>
          <input name="title" required maxLength={200} defaultValue={assignment?.title} />
        </label>
        {!props.assignment && (
          <div className="field full-width">
            <label htmlFor={courseId}>Course</label>
            <select id={courseId} name="course_id" required defaultValue={props.selectedCourse}>
              <option value="" disabled>Choose a course</option>
              {props.courses.map((course) => <option key={course.id} value={course.id}>{course.course_name}{course.course_code ? ` (${course.course_code})` : ''}</option>)}
            </select>
          </div>
        )}
        <label className="field">
          <span>Due date <small>Optional</small></span>
          <input name="due_date" type="date" min="1000-01-01" max="9999-12-31" defaultValue={assignment?.due_date ?? ''} />
        </label>
        <label className="field">
          <span>Grade (%) <small>Optional</small></span>
          <input name="grade" type="number" min="0" max="100" step="0.01" defaultValue={assignment?.grade ?? ''} />
        </label>
        <label className="field full-width">
          <span>Description <small>Optional</small></span>
          <textarea name="description" rows={3} defaultValue={assignment?.description ?? ''} />
        </label>
      </div>
    </FormPanel>
  )
}
