<?php

namespace Database\Seeders;

use App\Models\Borrowing;
use App\Models\BorrowRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Tài khoản Quản trị viên (Admin Role)
        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Quản trị viên',
                'password' => Hash::make('thuviengenz2008'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        // 2. Tài khoản Người dùng thông thường (User Role)
        User::firstOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'Người dùng Thành viên',
                'password' => Hash::make('password'),
                'role' => 'user',
                'email_verified_at' => now(),
            ]
        );

        // 3. Tài khoản Độc giả mẫu
        User::firstOrCreate(
            ['email' => 'nguyenvana@example.com'],
            [
                'name' => 'Nguyễn Văn A',
                'password' => Hash::make('password'),
                'role' => 'user',
                'email_verified_at' => now(),
            ]
        );

        User::firstOrCreate(
            ['email' => 'tranvanb@example.com'],
            [
                'name' => 'Trần Văn B',
                'password' => Hash::make('password'),
                'role' => 'user',
                'email_verified_at' => now(),
            ]
        );

        // 4. Danh mục sách mẫu
        $categories = [
            ['name' => 'Công nghệ thông tin', 'slug' => 'cong-nghe-thong-tin', 'description' => 'Sách chuyên ngành lập trình, khoa học máy tính, AI và an ninh mạng.'],
            ['name' => 'Văn học & Nghệ thuật', 'slug' => 'van-hoc-nghe-thuat', 'description' => 'Tiểu thuyết, truyện ngắn, tác phẩm kinh điển trong nước và quốc tế.'],
            ['name' => 'Khoa học & Kỹ thuật', 'slug' => 'khoa-hoc-ky-thuat', 'description' => 'Kiến thức khoa học tự nhiên, vật lý, thiên văn và ứng dụng kỹ thuật.'],
            ['name' => 'Kinh tế & Khởi nghiệp', 'slug' => 'kinh-te-khoi-nghiep', 'description' => 'Quản trị kinh doanh, tài chính, đầu tư và bài học thành công.'],
            ['name' => 'Ngoại ngữ & Từ điển', 'slug' => 'ngoai-ngu-tu-dien', 'description' => 'Giáo trình luyện thi IELTS, TOEIC, tiếng Anh, Nhật, Hàn giao tiếp.'],
        ];
        foreach ($categories as $cat) {
            Category::firstOrCreate(['slug' => $cat['slug']], $cat);
        }

        // 5. Sách mẫu (Products)
        $books = [
            ['name' => 'Dế Mèn...', 'price' => 45000, 'stock' => 15, 'description' => 'Tác phẩm văn học thiếu nhi kinh điển của nhà văn Tô Hoài.'],
            ['name' => 'PHP cơ bản', 'author' => 'David Sklar', 'image' => 'https://covers.openlibrary.org/b/isbn/9781491933572-L.jpg', 'price' => 120000, 'stock' => 8, 'description' => 'Giáo trình lập trình PHP căn bản và lập trình hướng đối tượng cho người mới bắt đầu.'],
            ['name' => 'Lập trình Web với Laravel', 'author' => 'Matt Stauffer', 'image' => 'https://covers.openlibrary.org/b/isbn/9781492041214-L.jpg', 'price' => 180000, 'stock' => 12, 'description' => 'Hướng dẫn chi tiết xây dựng ứng dụng web hiện đại với Laravel Framework.'],
            ['name' => 'Lược Sử Loài Người (Sapiens)', 'price' => 195000, 'stock' => 6, 'description' => 'Cuốn sách nổi tiếng của Yuval Noah Harari về tiến trình phát triển nhân loại.'],
            ['name' => 'Tư Duy Nhanh Và Chậm', 'price' => 165000, 'stock' => 0, 'description' => 'Kiệt tác tâm lý học hành vi của nhà kinh tế học đoạt giải Nobel Daniel Kahneman.'],
        ];
        foreach ($books as $b) {
            Product::firstOrCreate(['name' => $b['name']], $b);
        }

        // 6. Yêu cầu mượn mẫu (theo đúng ví dụ trong ảnh)
        BorrowRequest::firstOrCreate(
            ['reader_name' => 'Nguyễn Văn A', 'book_title' => 'Dế Mèn...'],
            [
                'request_date' => '2026-09-28',
                'status' => 'Chờ duyệt',
                'note' => 'Mượn sách phục vụ nghiên cứu văn học',
            ]
        );

        BorrowRequest::firstOrCreate(
            ['reader_name' => 'Trần Văn B', 'book_title' => 'PHP cơ bản'],
            [
                'request_date' => '2026-09-27',
                'status' => 'Đã duyệt',
                'note' => 'Mượn tài liệu học môn Lập trình Web',
            ]
        );

        BorrowRequest::firstOrCreate(
            ['reader_name' => 'Lê Thị C', 'book_title' => 'Lập trình Web với Laravel'],
            [
                'request_date' => '2026-09-26',
                'status' => 'Chờ duyệt',
                'note' => 'Mượn làm đồ án tốt nghiệp',
            ]
        );

        // 7. Dữ liệu mượn - trả mẫu
        Borrowing::firstOrCreate(
            ['reader_name' => 'Trần Văn B', 'book_title' => 'PHP cơ bản'],
            [
                'borrow_date' => '2026-09-27',
                'due_date' => '2026-10-11',
                'return_date' => null,
                'status' => 'Đang mượn',
                'note' => 'Đã nhận sách tại quầy',
            ]
        );

        Borrowing::firstOrCreate(
            ['reader_name' => 'Hoàng Văn D', 'book_title' => 'Lược Sử Loài Người (Sapiens)'],
            [
                'borrow_date' => '2026-09-10',
                'due_date' => '2026-09-24',
                'return_date' => '2026-09-22',
                'status' => 'Đã trả',
                'note' => 'Trả sách đúng hạn, tình trạng tốt',
            ]
        );

        // 8. Nạp kho 300+ sách thực tế từ Fahasa
        $this->call(FahasaBooksSeeder::class);
    }
}
