<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Event extends Model
{
    protected $dates = ['happened_at'];

    protected $fillable = ['topic_id', 'happened_at', 'title', 'description', 'source_url'];

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }
}
