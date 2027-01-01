<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    protected $fillable = ['user_id', 'title', 'pinned', 'archived'];

    public function messages()
    {
        return $this->hasMany(Message::class, 'chat_id')->where('user_id', $this->user_id);
    }
}
