<?php

namespace App\Console\Commands;

use App\Models\ContributorStatistic;
use Illuminate\Console\Command;

class ViewContributorStatistics extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:view-contributor-statistics {--repo= : Filter by repository} {--contributor= : Filter by contributor} {--limit=10 : Number of results to show}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'View contributor statistics from the database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $repo = $this->option('repo');
        $contributor = $this->option('contributor');
        $limit = (int) $this->option('limit');

        $query = ContributorStatistic::query();

        if ($repo) {
            $query->where('repository', 'like', "%{$repo}%");
        }

        if ($contributor) {
            $query->where('contributor', 'like', "%{$contributor}%");
        }

        $statistics = $query->orderBy('total_changes', 'desc')
                           ->limit($limit)
                           ->get();

        if ($statistics->isEmpty()) {
            $this->warn('No statistics found.');
            return 0;
        }

        $this->info("Found " . $statistics->count() . " records:");
        $this->newLine();

        $headers = ['Repository', 'Contributor', 'Commits', 'Additions', 'Deletions', 'Total Changes', 'Merged PRs', 'Last Updated'];
        $rows = [];

        foreach ($statistics as $stat) {
            $rows[] = [
                $stat->repository,
                $stat->contributor,
                $stat->commits,
                number_format($stat->additions),
                number_format($stat->deletions),
                number_format($stat->total_changes),
                $stat->merged_prs,
                $stat->last_updated->format('Y-m-d H:i:s')
            ];
        }

        $this->table($headers, $rows);

        // Show summary statistics
        $this->newLine();
        $this->info('Summary:');
        $this->line('Total repositories: ' . $statistics->unique('repository')->count());
        $this->line('Total contributors: ' . $statistics->unique('contributor')->count());
        $this->line('Total commits: ' . number_format($statistics->sum('commits')));
        $this->line('Total additions: ' . number_format($statistics->sum('additions')));
        $this->line('Total deletions: ' . number_format($statistics->sum('deletions')));
        $this->line('Total changes: ' . number_format($statistics->sum('total_changes')));

        return 0;
    }
}
