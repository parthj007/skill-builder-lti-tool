<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'course_id',
    'lti_registration_id',
    'lti_user_identifier',
    'lti_deployment_id',
    'completed_at',
    'ags_score_sent_at',
])]
class CourseCompletion extends Model
{
    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
            'ags_score_sent_at' => 'datetime',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function ltiRegistration(): BelongsTo
    {
        return $this->belongsTo(LtiRegistration::class);
    }
}
