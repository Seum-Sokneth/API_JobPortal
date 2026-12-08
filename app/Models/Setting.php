<?php

namespace App\Models;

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

        return $logoPath ? asset('storage/'.ltrim($logoPath, '/')) : null;
    }
}
