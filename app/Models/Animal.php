<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Animal extends Model
{
    use HasFactory;

    protected $fillable = [
        'mosque_id',
        'animal_year',
        'animal_sequence',
        'animal_number',
        'type',
        'weight',
        'price',
        'supplier',
        'location',
        'slaughter_type',
        'vendor',
        'vendor_cost',
        'pickup_schedule',
        'external_status',
        'status',
        'qr_token',
        'photo_path',
    ];

    protected $appends = ['photo_url'];

    public function getPhotoUrlAttribute()
    {
        return $this->photo_path ? asset('storage/' . $this->photo_path) : null;
    }

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'price' => 'decimal:2',
            'vendor_cost' => 'decimal:2',
            'pickup_schedule' => 'datetime',
            'animal_year' => 'integer',
            'animal_sequence' => 'integer',
        ];
    }

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    public function mosque(): BelongsTo
    {
        return $this->belongsTo(Mosque::class);
    }

    public function slaughtering(): HasOne
    {
        return $this->hasOne(Slaughtering::class);
    }

    public function distributions(): HasMany
    {
        return $this->hasMany(Distribution::class);
    }

    public function isCow(): bool
    {
        return $this->type === 'sapi';
    }

    public function capacity(): int
    {
        return $this->isCow() ? 7 : 1;
    }

    public function displayNumber(): string
    {
        return $this->animal_number ?: ('#'.$this->id);
    }

    public function getDisplayNumberAttribute(): string
    {
        return $this->displayNumber();
    }
}
