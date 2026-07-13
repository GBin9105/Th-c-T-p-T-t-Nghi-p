<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phản hồi từ Power Tool</title>
</head>
<body style="font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif; background-color: #f4f4f5; margin: 0; padding: 40px 20px;">
    <div style="max-w: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.05);">
        
        <!-- Header -->
        <div style="background-color: #0f1425; padding: 30px 20px; text-align: center; border-bottom: 4px solid #f59e0b;">
            <h1 style="color: #ffffff; margin: 0; font-size: 28px; letter-spacing: 2px; font-weight: 800;">POWER TOOL</h1>
            <p style="color: #f59e0b; margin: 8px 0 0 0; font-size: 14px; font-weight: 600; font-style: italic;">Unleash The Beast</p>
        </div>

        <!-- Body -->
        <div style="padding: 40px 30px;">
            <h2 style="color: #1f2937; font-size: 20px; margin-top: 0; font-weight: 700;">Xin chào {{ $originalContact->name }},</h2>
            <p style="color: #4b5563; line-height: 1.6; font-size: 15px;">
                Cảm ơn bạn đã liên hệ với Power Tool. Quản trị viên của chúng tôi đã tiếp nhận yêu cầu và xin gửi đến bạn phản hồi như sau:
            </p>

            <!-- Khung câu trả lời của Admin -->
            <div style="background-color: #fffbeb; border-left: 4px solid #f59e0b; padding: 20px; border-radius: 6px; margin: 25px 0;">
                <p style="color: #92400e; margin: 0; white-space: pre-wrap; font-size: 15px; line-height: 1.6; font-weight: 500;">{{ $replyContent }}</p>
            </div>

            <!-- Khung trích dẫn tin nhắn gốc của Khách hàng -->
            <div style="background-color: #f9fafb; padding: 20px; border-radius: 8px; border: 1px solid #e5e7eb; margin-top: 35px;">
                <p style="color: #6b7280; font-size: 13px; margin: 0 0 10px 0; text-transform: uppercase; font-weight: bold; letter-spacing: 0.5px;">Yêu cầu gốc của bạn:</p>
                <p style="color: #9ca3af; margin: 0; font-style: italic; white-space: pre-wrap; font-size: 14px; line-height: 1.5;">"{{ $originalContact->content }}"</p>
            </div>

            <p style="color: #4b5563; line-height: 1.6; font-size: 15px; margin-top: 35px;">
                Nếu bạn cần hỗ trợ thêm hoặc có bất kỳ thắc mắc nào, vui lòng liên hệ lại với chúng tôi qua Hotline <a href="tel:0363636360" style="color: #f59e0b; text-decoration: none; font-weight: bold;">0363 636 360</a>.
            </p>
        </div>

        <!-- Footer -->
        <div style="background-color: #f9fafb; text-align: center; padding: 25px 20px; font-size: 12px; color: #9ca3af; border-top: 1px solid #e5e7eb;">
            <p style="margin: 0; line-height: 1.5;">Email này được gửi tự động từ hệ thống chăm sóc khách hàng của Power Tool.<br>Vui lòng không trả lời trực tiếp email này.</p>
            <p style="margin: 10px 0 0 0; font-weight: bold; color: #6b7280;">© {{ date('Y') }} Power Tool. All Rights Reserved.</p>
        </div>

    </div>
</body>
</html>