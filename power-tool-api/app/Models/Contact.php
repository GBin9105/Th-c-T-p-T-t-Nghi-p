<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    protected $fillable = [
        'user_id', 'name', 'email', 'phone', 'content', 'reply_id', 'status'
    ];

    // Lấy thông tin User đã gửi (nếu có tài khoản)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Lấy các câu trả lời của Admin cho tin nhắn gốc này
    public function replies()
    {
        return $this->hasMany(Contact::class, 'reply_id');
    }
}