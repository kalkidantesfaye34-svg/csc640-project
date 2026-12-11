# Stage 1 and Stage 2 Comparison

Stage 1 implemented the Student Course Management API in PHP. Stage 2 moved the API to Laravel and preserved the same contract. Both versions passed **68 acceptance checks with 0 failures**, covering authentication, course and assignment operations, validation, and student ownership. [Stage 1 test results](./tests/stage1-test-results.md) · [Stage 2 test results](./tests/stage2-laravel-test-results.md)

**Automation benefits.** Stage 1 used separate commands to start Docker Compose and run the tests. In Stage 2, `setup.sh` invokes `run.sh` to install dependencies when needed, start the containers, apply migrations, wait for the API, and run the acceptance suite. Migrations make database setup repeatable, and the runner saves the test results. [Automated setup results](./tests/setup-results.md)

**Costs.** Laravel adds Composer dependencies. A clean Docker build takes time to download images and packages and uses additional disk space. The Compose configuration, migrations, and setup scripts also need maintenance as the project changes.

**Remaining manual work.** Reviewers still need to install Docker and Git, configure database credentials in `code/.env`, and change host ports if the defaults are in use. The React interface still needs a browser check because the acceptance suite exercises the API.
