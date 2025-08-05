<?php

namespace App\Console\Commands;

use App\Models\ContributorStatistic;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PullContributorStatistics extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:pull-contributor-statistics {--token= : GitHub API token} {--org=tvi-inc : Organization name}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Pull contributor statistics for all repositories in the specified organization';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $token = $this->option('token') ?: env('GITHUB_TOKEN');
        $org = $this->option('org');

        if (!$token) {
            $this->error('GitHub token is required. Set GITHUB_TOKEN environment variable or use --token option.');
            return 1;
        }

        $this->info("Starting to pull contributor statistics for organization: {$org}");

        try {
            // Get all repositories for the organization
            $repositories = $this->getOrganizationRepositories($token, $org);
            
            if (empty($repositories)) {
                $this->warn("No repositories found for organization: {$org}");
                return 0;
            }

            $this->info("Found " . count($repositories) . " repositories");

            $bar = $this->output->createProgressBar(count($repositories));
            $bar->start();

            foreach ($repositories as $repo) {
                $this->processRepository($token, $org, $repo['name']);
                $bar->advance();
            }

            $bar->finish();
            $this->newLine();
            $this->info('Contributor statistics pulled successfully!');

        } catch (\Exception $e) {
            $this->error("Error: " . $e->getMessage());
            Log::error('Error pulling contributor statistics: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }

    /**
     * Get all repositories for the organization
     */
    private function getOrganizationRepositories(string $token, string $org): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/vnd.github+json',
            'X-GitHub-Api-Version' => '2022-11-28'
        ])->get("https://api.github.com/orgs/{$org}/repos");

        if (!$response->successful()) {
            throw new \Exception("Failed to fetch repositories: " . $response->body());
        }

        return $response->json();
    }

    /**
     * Process a single repository
     */
    private function processRepository(string $token, string $org, string $repoName): void
    {
        try {
            // Get contributor statistics for the repository
            $contributors = $this->getContributorStatistics($token, $org, $repoName);
            
            if (empty($contributors)) {
                $this->warn("No contributor data available for repository: {$repoName}");
                return;
            }

            // Clear existing data for this repository
            ContributorStatistic::where('repository', $repoName)->delete();

            // Process each contributor
            foreach ($contributors as $contributor) {
                $this->processContributor($repoName, $contributor);
            }

        } catch (\Exception $e) {
            $this->warn("Error processing repository {$repoName}: " . $e->getMessage());
            Log::warning("Error processing repository {$repoName}: " . $e->getMessage());
        }
    }

    /**
     * Get contributor statistics for a repository
     */
    private function getContributorStatistics(string $token, string $org, string $repoName): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/vnd.github+json',
            'X-GitHub-Api-Version' => '2022-11-28'
        ])->get("https://api.github.com/repos/{$org}/{$repoName}/stats/contributors");

        if ($response->status() === 202) {
            // Data is being generated, wait and retry
            sleep(2);
            return $this->getContributorStatistics($token, $org, $repoName);
        }

        if (!$response->successful()) {
            throw new \Exception("Failed to fetch contributor statistics for {$repoName}: " . $response->body());
        }

        return $response->json();
    }

    /**
     * Process a single contributor's data
     */
    private function processContributor(string $repoName, array $contributorData): void
    {
        $author = $contributorData['author'];
        $contributor = $author['login'] ?? 'unknown';
        $totalCommits = $contributorData['total'] ?? 0;

        $totalAdditions = 0;
        $totalDeletions = 0;

        // Calculate totals from weekly data (last 12 months)
        $weeks = $contributorData['weeks'] ?? [];
        $twelveMonthsAgo = time() - (12 * 30 * 24 * 60 * 60); // 12 months ago

        foreach ($weeks as $week) {
            $weekTimestamp = $week['w'] ?? 0;
            
            // Only include data from the last 12 months
            if ($weekTimestamp >= $twelveMonthsAgo) {
                $totalAdditions += $week['a'] ?? 0;
                $totalDeletions += $week['d'] ?? 0;
            }
        }

        $totalChanges = $totalAdditions + $totalDeletions;

        // Store in database
        ContributorStatistic::create([
            'repository' => $repoName,
            'contributor' => $contributor,
            'commits' => $totalCommits,
            'additions' => $totalAdditions,
            'deletions' => $totalDeletions,
            'total_changes' => $totalChanges,
            'last_updated' => now(),
        ]);
    }
}
