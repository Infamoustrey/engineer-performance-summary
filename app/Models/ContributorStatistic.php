<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContributorStatistic extends Model
{
    use HasFactory;

    protected $table = 'contributor_statistics';

    protected $fillable = [
        'repository',
        'contributor',
        'commits',
        'additions',
        'deletions',
        'total_changes',
        'merged_prs',
        'last_updated'
    ];

    protected $casts = [
        'last_updated' => 'datetime',
    ];
}
