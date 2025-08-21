# Student Report Generator (Laravel Console Command)

This project provides a Laravel console command to generate student reports(Diagnostic, Progress, and Feedback) from JSON data files.


## Features

- Generate **Diagnostic** report.
- Generate **Progress** report.
- Generate **Feedback** report.
- Runs in a **Docker** container.
- Continuous Integration (CI) using **GitHub Actions**

## Project Setup
### Prerequisites

- [Docker](https://www.docker.com/)
- [Docker Compose](https://docs.docker.com/compose/)

### Installation

1. Clone the repository:

   ```bash
   git clone https://github.com/gayannad/9133d3f2-6fc0-4a3c-84c8-d3d738b1a2c5.git
   cd 9133d3f2-6fc0-4a3c-84c8-d3d738b1a2c5

2. Build and start the Docker containers:

    ```bash
    docker compose build
    docker compose up -d

3. Run the CLI command to generate reports:

    ```bash
    php artisan generate-report

4. To run automated tests:

    ```bash
    php artisan test
