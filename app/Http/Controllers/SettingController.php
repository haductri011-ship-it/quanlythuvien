<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Hiển thị trang cấu hình Footer cho Quản trị viên
     */
    public function editFooter(): View
    {
        $settings = Setting::getAll();

        return view('settings.footer', compact('settings'));
    }

    /**
     * Cập nhật thông tin Footer vào cơ sở dữ liệu
     */
    public function updateFooter(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'footer_email' => 'required|email|max:255',
            'footer_phone' => 'required|string|max:50',
            'footer_phone_secondary' => 'nullable|string|max:50',
            'footer_description' => 'nullable|string|max:1000',
            'footer_copyright' => 'nullable|string|max:255',
        ], [
            'footer_email.required' => 'Vui lòng nhập địa chỉ email liên hệ.',
            'footer_email.email' => 'Địa chỉ email không đúng định dạng.',
            'footer_phone.required' => 'Vui lòng nhập số điện thoại / hotline.',
        ]);

        foreach ($validated as $key => $value) {
            Setting::set($key, $value);
        }

        return redirect()->route('settings.footer.edit')->with('success', 'Cập nhật thông tin Footer thành công!');
    }
}
