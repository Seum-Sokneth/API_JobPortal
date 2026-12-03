<?php

namespace App\Models;

use Illuminate\Support\Facades\Storage;

class Setting extends BaseModel
{
    protected $table = 'setting';

    protected $fillable = [
        'title',
        'logo',
        'website',
        'telegram',
        'facebook',
        'github',
        'linkedin',
        'tiktok',
    ];

    protected $appends = ['logo_url'];

    public function getLogoUrlAttribute(): ?string
    {
        $logoPath = $this->getRawOriginal('logo');

        return $logoPath ? Storage::disk('public')->url($logoPath) : null;
    }
};
