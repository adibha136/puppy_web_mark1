<?php

namespace App\Models;

class DeviceToken extends BaseModel
{
    protected $fillable = ['user_id', 'device_type', 'fcm_token', 'is_active'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
