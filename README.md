<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

# GitHub Contributor Metrics

A Laravel application to pull and store GitHub contributor statistics for repositories in an organization.

## Features

- Pulls contributor statistics for all repositories in a GitHub organization
- Stores data in a database with the following metrics:
  - Repository name
  - Contributor username
  - Total commits
  - Total additions (lines added)
  - Total deletions (lines deleted)
  - Total changes (additions + deletions)
- Filters data to the last 12 months
- Handles GitHub API rate limiting and caching

## Setup

1. Clone the repository
2. Install dependencies:
   ```bash
   composer install
   ```
3. Copy `.env.example` to `.env` and configure your database
4. Set your GitHub API token in the `.env` file:
   ```
   GITHUB_TOKEN=your_github_token_here
   ```
5. Run migrations:
   ```bash
   php artisan migrate
   ```

## Usage

### Basic Usage

Pull contributor statistics for the default organization (tvi-inc):

```bash
php artisan app:pull-contributor-statistics
```

### With Custom Options

```bash
# Specify a different organization
php artisan app:pull-contributor-statistics --org=your-org-name

# Specify GitHub token via command line
php artisan app:pull-contributor-statistics --token=your_token_here

# Combine both options
php artisan app:pull-contributor-statistics --org=your-org --token=your_token
```

### Viewing Statistics

View the stored statistics:

```bash
# View all statistics (top 10 by total changes)
php artisan app:view-contributor-statistics

# Filter by repository
php artisan app:view-contributor-statistics --repo=my-repo

# Filter by contributor
php artisan app:view-contributor-statistics --contributor=username

# Show more results
php artisan app:view-contributor-statistics --limit=50
```

### Performance Report

Generate a performance report with individual scores and performance indices:

```bash
# Generate performance report (table format)
php artisan app:generate-performance-report

# Generate as JSON
php artisan app:generate-performance-report --format=json

# Generate as CSV
php artisan app:generate-performance-report --format=csv
```

## Performance Formula

The performance report uses a weighted formula to calculate each contributor's individual score:

```
Individual Score = (Commits × 1.0) + (Additions × 0.05) + (Deletions × 0.1) + (Merged PRs × 2.0)
```

### Weight Breakdown
- **Commits**: `1.0` - Base unit of contribution
- **Additions**: `0.05` - Lines of code added (moderate weight)
- **Deletions**: `0.1` - Lines of code removed (slightly higher weight)
- **Merged PRs**: `2.0` - **Heavily weighted** for completed work

### Performance Index
Each contributor's performance is compared to the team's top performer:

```
Performance Index = (Individual Score ÷ Team Max Score) × 100
```

This gives a percentage showing relative performance within the team.

### Formula Rationale
- **Merged PRs get highest weight** because they represent completed, reviewed work
- **Deletions weighted higher than additions** because removing code often requires more careful consideration
- **Commits provide baseline** for overall activity level
- **Performance index** normalizes scores across the team for fair comparison

## Database Schema

The `contributor_statistics` table contains:

- `id` - Primary key
- `repository` - Repository name
- `contributor` - GitHub username
- `commits` - Total number of commits
- `additions` - Total lines added
- `deletions` - Total lines deleted
- `total_changes` - Total lines changed (additions + deletions)
- `last_updated` - Timestamp of last update
- `created_at` - Record creation timestamp
- `updated_at` - Record update timestamp

## GitHub API Requirements

- A GitHub Personal Access Token with `repo` scope for private repositories
- For public repositories, no authentication is required
- The token should have access to the organization's repositories

## Notes

- The script processes repositories sequentially to respect GitHub API rate limits
- Statistics are cached by GitHub and may take time to generate for repositories with many commits
- The script automatically retries when GitHub returns a 202 status (data being generated)
- Only data from the last 12 months is included in the calculations
