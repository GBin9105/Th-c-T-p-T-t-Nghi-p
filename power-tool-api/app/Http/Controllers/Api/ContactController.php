<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    // Khách hàng gửi liên hệ
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'    => 'required|string|max:255',
            'email'   => 'required|email',
            'phone'   => 'required|string',
            'content' => 'required|string'
        ]);

        if (auth('sanctum')->check()) {
            $data['user_id'] = auth('sanctum')->id();
        }

        $contact = Contact::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Cảm ơn bạn! Lời nhắn đã được gửi đến Power Tool.',
            'data'    => $contact
        ]);
    }
}