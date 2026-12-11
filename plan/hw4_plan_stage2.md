---
marp: true
---

# HW4 - Stage 2 Plan

**Submission Deadline:** [December 10,2026]

This file is the master Plan vs Actual. Keep a copy in the `plan/` folder of your GitHub repository, and link it from your Canvas progress page instead of retyping it.

---

## Your HW4 Part 3 Submission Date

1. **When (Plan):** December 9,2026
2. **When (Actual):** December 10, 2026
3. **Comment:** Submission of the Stage 2 project plan, including two planned milestones, their deliverables, and completion dates.

---

## Stage 2 Milestones

### Milestone 1 Submission

1. **What:** Develop the Student Course Management REST API using Laravel. Implement the Laravel framework and MVC structure, including routes, controllers, and models. Use Eloquent ORM for database operations and Laravel migrations to manage the database schema.
2. **When (Plan):** November 30, 2026
3. **When (Actual):** November 30, 2026

---

4. **Comment:**
   - Reimplement the Stage 1 API using Laravel routes and controllers.
   - Create Eloquent models and appropriate relationships.
   - Use Laravel migrations to manage the database schema.
   - Implement Bearer authentication using Sanctum or an equivalent solution.
   - Run the same Stage 1 acceptance tests against Laravel.
   - Compare Stage 1 PHP and Stage 2 Laravel test results.
   - Create and test run.sh to start Laravel and run acceptance tests.

---

### Milestone 2 Submission

1. **What:** Complete the DevOps and deployment requirements. Containerize the Laravel application using Docker with PHP and NGINX, explore automation and deployment workflows, create the project documentation website using Hugo, and publish it through GitHub.io.
2. **When (Plan):** December 8, 2026
3. **When (Actual):** December 8, 2026

---

4. **Comment:**
   - Adapt a shell script and explain its purpose with references.
   - Configure Docker and Docker Compose for Laravel and its required services.
   - Create and test setup.sh to build and start the Docker environment and run acceptance tests.
   - Adapt the Stage 1 API tutorial into a Hugo documentation website.
   - Create comparison.md explaining automation benefits, costs, remaining manual work, and links to test results.
   - Configure GitHub Actions to build and publish the Hugo website to GitHub Pages whenever changes are pushed.

---

### Stretch Features

1. **What:** Add a lightweight React frontend to the application
2. **When (Plan):** Not included in the original plan; added as a stretch feature on December 10, 2026.
3. **When (Actual):** December 10, 2026

4. **Comment:**
   - Built a React and Vite Course Planner interface for account registration and sign-in, course management, assignment management, and grades.
   - Connected the frontend to the Laravel API using Bearer-token authentication.
   - Integrated the production frontend build into the Docker/NGINX application; local frontend development uses Vite.
