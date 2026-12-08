<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectApproval extends Model
{
    protected $fillable = [
        'project_id', 'created_by_user_id', 'responded_by_user_id', 'type', 'title',
        'description', 'status', 'customer_response', 'responded_at', 'requires_signature', 'signer_name',
        'signature_path',
    ];

    protected function casts(): array
    {
        return [
            'responded_at' => 'datetime',
            'requires_signature' => 'boolean',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function respondedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by_user_id');
    }
}
