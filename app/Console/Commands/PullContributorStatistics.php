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
        ini_set('memory_limit', -1);
        $token = $this->option('token') ?: env('GITHUB_TOKEN');
        $org = $this->option('org') ?? 'tvi-inc';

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
        $allRepositories = [];
        $page = 1;
        $perPage = 100;

        do {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/vnd.github+json',
                'X-GitHub-Api-Version' => '2022-11-28'
            ])->get("https://api.github.com/orgs/{$org}/repos", [
                'page' => $page,
                'per_page' => $perPage
            ]);

            if (!$response->successful()) {
                throw new \Exception("Failed to fetch repositories: " . $response->body());
            }

            $repositories = $response->json();
            $allRepositories = array_merge($allRepositories, $repositories);

            // Check if there are more pages
            $page++;
        } while (count($repositories) === $perPage);

        return $allRepositories;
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
                if (!is_array($contributor) || !isset($contributor['author'])) {
                    $this->warn("Invalid contributor data format for repository: {$repoName}");
                    continue;
                }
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
    private function getContributorStatistics(string $token, string $org, string $repoName, int $retryCount = 0): array
    {
        $maxRetries = 5;
        
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/vnd.github+json',
            'X-GitHub-Api-Version' => '2022-11-28'
        ])->get("https://api.github.com/repos/{$org}/{$repoName}/stats/contributors");

        if ($response->status() === 202) {
            // Data is being generated, wait and retry with exponential backoff
            if ($retryCount < $maxRetries) {
                $waitTime = pow(2, $retryCount) * 5; // 5s, 10s, 20s
                $this->info("Waiting for statistics to be generated for {$repoName} (attempt " . ($retryCount + 1) . "/{$maxRetries}, waiting {$waitTime}s)");
                Log::info("GitHub API 202 status for {$repoName} - attempt " . ($retryCount + 1) . "/{$maxRetries}, waiting {$waitTime}s");
                sleep($waitTime);
                return $this->getContributorStatistics($token, $org, $repoName, $retryCount + 1);
            } else {
                $this->warn("Max retries reached for {$repoName}, skipping...");
                Log::warning("Max retries reached for {$repoName} - GitHub API still returning 202 status");
                return [];
            }
        }

        if (!$response->successful()) {
            $errorBody = $response->body();
            $statusCode = $response->status();
            $this->warn("Failed to fetch contributor statistics for {$repoName}. Status: {$statusCode}, Response: {$errorBody}");
            Log::warning("GitHub API error for {$repoName}: Status {$statusCode}, Response: {$errorBody}");
            return [];
        }

        $data = $response->json();
        
        // Log the response for debugging
        Log::info("GitHub API response for {$repoName}: " . json_encode($data));
        
        // Handle null or empty responses
        if ($data === null || !is_array($data)) {
            $this->warn("No contributor statistics available for repository: {$repoName} - Response was null or not an array");
            Log::warning("No contributor statistics for {$repoName} - Response was null or not an array");
            return [];
        }

        return $data;
    }

    /**
     * Process a single contributor's data
     */
    private function processContributor(string $repoName, array $contributorData): void
    {
        // Validate contributor data structure
        if (!isset($contributorData['author']) || !is_array($contributorData['author'])) {
            $this->warn("Invalid contributor data structure for repository: {$repoName}");
            return;
        }

        $author = $contributorData['author'];
        $contributor = $author['login'] ?? 'unknown';
        
        // Skip dependabot[bot] and other bots
        if ($contributor === 'dependabot[bot]' || str_ends_with($contributor, '[bot]')) {
            return;
        }

        $totalAdditions = 0;
        $totalDeletions = 0;
        $totalCommits = 0;

        // Calculate totals from weekly data (last 12 months only)
        $weeks = $contributorData['weeks'] ?? [];
        $twelveMonthsAgo = time() - (12 * 30 * 24 * 60 * 60); // 12 months ago

        foreach ($weeks as $week) {
            if (!is_array($week)) {
                continue;
            }
            
            $weekTimestamp = $week['w'] ?? 0;
            
            // Only include data from the last 12 months
            if ($weekTimestamp >= $twelveMonthsAgo) {
                $totalAdditions += $week['a'] ?? 0;
                $totalDeletions += $week['d'] ?? 0;
                $totalCommits += $week['c'] ?? 0; // 'c' is the commit count for the week
            }
        }

        $totalChanges = $totalAdditions + $totalDeletions;

        // Get merged PRs count for this contributor in this repository
        $mergedPRs = $this->getMergedPRsCount($this->option('token') ?: env('GITHUB_TOKEN'), $this->option('org') ?? 'tvi-inc', $repoName, $contributor);

        // Store in database
        ContributorStatistic::create([
            'repository' => $repoName,
            'contributor' => $contributor,
            'commits' => $totalCommits,
            'additions' => $totalAdditions,
            'deletions' => $totalDeletions,
            'total_changes' => $totalChanges,
            'merged_prs' => $mergedPRs,
            'last_updated' => now(),
        ]);
    }

    /**
     * Get merged pull requests count for a contributor in a repository
     */
    private function getMergedPRsCount(string $token, string $org, string $repoName, string $contributor): int
    {
        try {
            $twelveMonthsAgo = date('Y-m-d', strtotime('-12 months'));
            $allPullRequests = [];
            $page = 1;
            $perPage = 100;

            do {
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $token,
                    'Accept' => 'application/vnd.github+json',
                    'X-GitHub-Api-Version' => '2022-11-28'
                ])->get("https://api.github.com/repos/{$org}/{$repoName}/pulls", [
                    'state' => 'closed',
                    'sort' => 'updated',
                    'direction' => 'desc',
                    'per_page' => $perPage,
                    'page' => $page
                ]);

                if (!$response->successful()) {
                    $this->warn("Failed to fetch PRs for {$repoName}: " . $response->status());
                    return 0;
                }

                $pullRequests = $response->json();
                $allPullRequests = array_merge($allPullRequests, $pullRequests);

                // Check if there are more pages
                $page++;
            } while (count($pullRequests) === $perPage);

            $mergedCount = 0;

            foreach ($allPullRequests as $pr) {
                // Check if PR is merged and by the specific contributor
                if ($pr['merged_at'] !== null && $pr['user']['login'] === $contributor) {
                    $mergedAt = new \DateTime($pr['merged_at']);
                    $twelveMonthsAgoDate = new \DateTime($twelveMonthsAgo);
                    
                    // Only count PRs merged in the last 12 months
                    if ($mergedAt >= $twelveMonthsAgoDate) {
                        $mergedCount++;
                    }
                }
            }

            return $mergedCount;

        } catch (\Exception $e) {
            $this->warn("Error getting merged PRs for {$contributor} in {$repoName}: " . $e->getMessage());
            return 0;
        }
    }
}
