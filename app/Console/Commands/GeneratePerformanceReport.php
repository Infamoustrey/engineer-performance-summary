<?php

namespace App\Console\Commands;

use App\Models\ContributorStatistic;
use Illuminate\Console\Command;

class GeneratePerformanceReport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:generate-performance-report {--format=table : Output format (table, json, csv)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate performance report with individual scores and performance indices';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Generating Performance Report...');
        $this->newLine();

        // Get all contributor statistics
        $statistics = ContributorStatistic::all();

        if ($statistics->isEmpty()) {
            $this->warn('No contributor statistics found. Run the pull command first.');
            return 1;
        }

        // Define allowed contributors
        $allowedContributors = ['briannenyc', 'eneamuskaj', 'jcabot01', 'jordyyau'];

        // Group by contributor and aggregate data (only for allowed contributors)
        $contributorData = [];
        foreach ($statistics as $stat) {
            $contributor = $stat->contributor;
            
            // Only include allowed contributors
            if (!in_array($contributor, $allowedContributors)) {
                continue;
            }
            
            if (!isset($contributorData[$contributor])) {
                            $contributorData[$contributor] = [
                'contributor' => $contributor,
                'total_commits' => 0,
                'total_additions' => 0,
                'total_deletions' => 0,
                'total_merged_prs' => 0,
                'repositories' => []
            ];
        }
        
        $contributorData[$contributor]['total_commits'] += $stat->commits;
        $contributorData[$contributor]['total_additions'] += $stat->additions;
        $contributorData[$contributor]['total_deletions'] += $stat->deletions;
        $contributorData[$contributor]['total_merged_prs'] += $stat->merged_prs;
        $contributorData[$contributor]['repositories'][] = $stat->repository;
        }

        // Calculate individual scores
        $maxScore = 0;
        $performanceData = [];

        foreach ($contributorData as $contributor => $data) {
            // Calculate individual score
            $individualScore = ($data['total_commits'] * 1.0) + 
                             ($data['total_additions'] * 0.05) + 
                             ($data['total_deletions'] * 0.1) +
                             ($data['total_merged_prs'] * 2.0); // Weight merged PRs heavily

            $performanceData[] = [
                'contributor' => $contributor,
                'commits' => $data['total_commits'],
                'additions' => $data['total_additions'],
                'deletions' => $data['total_deletions'],
                'merged_prs' => $data['total_merged_prs'],
                'individual_score' => round($individualScore, 2),
                'repositories' => count(array_unique($data['repositories']))
            ];

            $maxScore = max($maxScore, $individualScore);
        }

        // Calculate performance indices
        foreach ($performanceData as &$data) {
            $data['performance_index'] = $maxScore > 0 ? round(($data['individual_score'] / $maxScore) * 100, 2) : 0;
        }

        // Sort by individual score (descending)
        usort($performanceData, function($a, $b) {
            return $b['individual_score'] <=> $a['individual_score'];
        });

        // Display results
        $this->displayResults($performanceData);

        return 0;
    }

    /**
     * Display the performance report results
     */
    private function displayResults(array $performanceData): void
    {
        $format = $this->option('format');

        switch ($format) {
            case 'json':
                $this->displayJson($performanceData);
                break;
            case 'csv':
                $this->displayCsv($performanceData);
                break;
            default:
                $this->displayTable($performanceData);
                break;
        }
    }

    /**
     * Display results as a table
     */
    private function displayTable(array $performanceData): void
    {
        $headers = [
            'Rank',
            'Contributor',
            'Commits',
            'Additions',
            'Deletions',
            'Merged PRs',
            'Individual Score',
            'Performance Index',
            'Repositories'
        ];

        $rows = [];
        foreach ($performanceData as $index => $data) {
            $rows[] = [
                $index + 1,
                $data['contributor'],
                number_format($data['commits']),
                number_format($data['additions']),
                number_format($data['deletions']),
                number_format($data['merged_prs']),
                number_format($data['individual_score'], 2),
                $data['performance_index'] . '%',
                $data['repositories']
            ];
        }

        $this->table($headers, $rows);

        // Show summary statistics
        $this->newLine();
        $this->info('Summary Statistics:');
        $this->line('Total Contributors: ' . count($performanceData));
        $this->line('Highest Score: ' . number_format($performanceData[0]['individual_score'], 2));
        $this->line('Average Score: ' . number_format(array_sum(array_column($performanceData, 'individual_score')) / count($performanceData), 2));
    }

    /**
     * Display results as JSON
     */
    private function displayJson(array $performanceData): void
    {
        $this->line(json_encode($performanceData, JSON_PRETTY_PRINT));
    }

    /**
     * Display results as CSV
     */
    private function displayCsv(array $performanceData): void
    {
        $headers = ['Rank', 'Contributor', 'Commits', 'Additions', 'Deletions', 'Individual Score', 'Performance Index', 'Repositories'];
        
        $this->line(implode(',', $headers));
        
        foreach ($performanceData as $index => $data) {
            $row = [
                $index + 1,
                $data['contributor'],
                $data['commits'],
                $data['additions'],
                $data['deletions'],
                $data['individual_score'],
                $data['performance_index'],
                $data['repositories']
            ];
            $this->line(implode(',', $row));
        }
    }
}
