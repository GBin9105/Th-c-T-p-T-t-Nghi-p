<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\ReplyContactMail;

class AdminContactController extends Controller
{
    // Lấy danh sách liên hệ gốc
    public function index()
    {
        $contacts = Contact::where('reply_id', 0)->orderBy('created_at', 'desc')->get();
        
        return response()->json([
            'success' => true,
            'data'    => $contacts
        ]);
    }

    // Admin trả lời một liên hệ
    public function reply(Request $request, $id)
    {
        $request->validate([
            'content' => 'required|string'
        ]);

        $originalContact = Contact::findOrFail($id);
        $replyContent = $request->input('content');

        // 1. Lưu câu trả lời vào Database
        Contact::create([
            'user_id' => auth('sanctum')->id() ?? 1, 
            'name'    => 'Admin Power Tool',
            'email'   => 'admin@powertool.com',
            'phone'   => '0363636360', // Hotline Power Tool
            'content' => $replyContent,
            'reply_id'=> $originalContact->id,       
            'status'  => 2                           
        ]);

        // 2. Cập nhật trạng thái tin nhắn gốc thành Đã xử lý
        $originalContact->update(['status' => 2]);

        // 3. Tiến hành bắn Email cho khách hàng
        try {
            Mail::to($originalContact->email)->send(new ReplyContactMail($originalContact, $replyContent));
        } catch (\Exception $e) {
            // Tùy chọn: Log lỗi nếu không gửi được mail
            // \Log::error('Lỗi gửi mail phản hồi: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã lưu phản hồi và gửi Email cho khách hàng thành công!'
        ]);
    }
}