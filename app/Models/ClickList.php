<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClickList extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'user_id',
        'company_id',
        'is_active',
        'click_count',
        'last_clicked_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'click_count' => 'integer',
        'last_clicked_at' => 'datetime',
    ];

    /**
     * Get the user that owns the click list.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the company that owns the click list.
     */
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the items in the click list.
     */
    public function items()
    {
        return $this->hasMany(ClickListItem::class);
    }

    /**
     * Scope a query to only include active click lists.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include click lists for a specific company.
     */
    public function scopeForCompany($query, $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    /**
     * Scope a query to only include click lists for a specific user.
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Increment click count and update last clicked timestamp.
     */
    public function incrementClick()
    {
        $this->increment('click_count');
        $this->update(['last_clicked_at' => now()]);
    }
}
