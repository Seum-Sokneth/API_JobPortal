<?php

namespace App\Models;

class Contact_message extends BaseModel
{
    protected $table = 'contact_message';

    protected $fillable = [
        'name',
        'email',
        'message',
        'status',
    ];

    protected $attributes = [
        'status' => 'unread',
    ];
}
