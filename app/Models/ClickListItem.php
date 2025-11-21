<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClickListItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'click_list_id',
        'item_type',
        'item_id',
        'item_name',
        'item_url',
        'click_count',
        'last_clicked_at',
        'position',
    ];

    protected $casts = [
        'click_count' => 'integer',
        'last_clicked_at' => 'datetime',
        'position' => 'integer',
    ];

    /**
     * Get the click list that owns the item.
     */
    public function clickList()
    {
        return $this->belongsTo(ClickList::class);
    }

    /**
     * Scope a query to only include items for a specific click list.
     */
    public function scopeForClickList($query, $clickListId)
    {
        return $query->where('click_list_id', $clickListId);
    }

    /**
     * Scope a query to order items by position.
     */
    public function scopeByPosition($query)
    {
        return $query->orderBy('position');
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
