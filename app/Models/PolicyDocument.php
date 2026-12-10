<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PolicyDocument extends Model
{
    protected $fillable = ['slug', 'code', 'title', 'version', 'category', 'summary', 'risk', 'control', 'sections', 'published_at'];

    protected function casts(): array
    {
        return ['sections' => 'array', 'published_at' => 'date'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function acknowledgments(): HasMany
    {
        return $this->hasMany(PolicyAcknowledgment::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }
}
