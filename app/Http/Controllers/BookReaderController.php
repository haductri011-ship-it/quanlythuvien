<?php

namespace App\Http\Controllers;

use App\Models\BookRental;
use App\Models\BorrowRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class BookReaderController extends Controller
{
    /**
     * Hiển thị giao diện đọc sách điện tử trực tuyến (E-Book Reader)
     */
    public function show(Request $request, Product $product): View
    {
        $product->load(['category', 'reviews.user']);

        $user = auth()->user();
        $hasAccess = false;
        $isExpired = false;
        $isPending = false;
        $rentalExpiresAt = null;
        $activeRental = null;
        $accessType = 'guest';

        if ($user) {
            if ($user->isAdmin()) {
                $hasAccess = true;
                $accessType = 'admin';
            } elseif ($user->hasActiveSubscription()) {
                $hasAccess = true;
                $accessType = 'vip';
                $rentalExpiresAt = $user->subscription_expires_at?->format('d/m/Y');
            } else {
                $today = Carbon::today()->toDateString();

                // 1. Kiểm tra đơn thuê/mượn đang còn hạn và chưa trả
                $activeRental = BookRental::where('product_id', $product->id)
                    ->where(function ($q) use ($user) {
                        $q->where('user_id', $user->id)
                            ->orWhere('renter_name', $user->name);
                    })
                    ->unreturned()
                    ->where(function ($query) use ($today) {
                        $query->where('end_date', '>=', $today)
                            ->orWhereNull('end_date');
                    })
                    ->latest()
                    ->first();

                if ($activeRental) {
                    $hasAccess = true;
                    $accessType = $activeRental->isBorrow() ? 'borrow' : 'rental';
                    $rentalExpiresAt = $activeRental->end_date?->format('d/m/Y');
                } else {
                    // 2. Kiểm tra xem có đơn thuê nào đã hết hạn chưa gia hạn hay không
                    $expiredRental = BookRental::where('product_id', $product->id)
                        ->where(function ($q) use ($user) {
                            $q->where('user_id', $user->id)
                                ->orWhere('renter_name', $user->name);
                        })
                        ->unreturned()
                        ->where('end_date', '<', $today)
                        ->latest()
                        ->first();

                    if ($expiredRental) {
                        $isExpired = true;
                        $accessType = 'expired';
                        $rentalExpiresAt = $expiredRental->end_date?->format('d/m/Y');
                    } else {
                        // 3. Kiểm tra xem có đơn thuê hoặc yêu cầu mượn đang chờ Quản trị viên duyệt không
                        $isPending = BookRental::where('product_id', $product->id)
                            ->where(function ($q) use ($user) {
                                $q->where('user_id', $user->id)
                                    ->orWhere('renter_name', $user->name);
                            })
                            ->where('status', 'Chờ duyệt')
                            ->exists();

                        if (! $isPending) {
                            $isPending = BorrowRequest::where('book_title', $product->name)
                                ->where('reader_name', $user->name)
                                ->where('status', 'Chờ duyệt')
                                ->exists();
                        }
                    }
                }
            }
        }

        $chapters = $this->generateChapters($product);

        return view('reader.show', [
            'product' => $product,
            'hasAccess' => $hasAccess,
            'isExpired' => $isExpired,
            'isPending' => $isPending,
            'rentalExpiresAt' => $rentalExpiresAt,
            'activeRental' => $activeRental,
            'accessType' => $accessType,
            'chapters' => $chapters,
        ]);
    }

    /**
     * Lưu tiến trình đọc sách của độc giả (Hỗ trợ gọi qua AJAX/Fetch song song với LocalStorage)
     */
    public function saveProgress(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'chapter_id' => 'required|integer',
            'progress_percent' => 'nullable|numeric|min:0|max:100',
            'current_page' => 'nullable|integer|min:1',
        ]);

        if (auth()->check()) {
            session([
                "reading_progress_{$product->id}" => [
                    'chapter_id' => $validated['chapter_id'],
                    'progress_percent' => $validated['progress_percent'] ?? 0,
                    'current_page' => $validated['current_page'] ?? 1,
                    'updated_at' => now()->toISOString(),
                ],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã lưu tiến trình đọc!',
        ]);
    }

    /**
     * Tạo dữ liệu các chương sách chi tiết, phong phú và sâu sắc cho độc giả
     *
     * @return array<int, array<string, mixed>>
     */
    private function generateChapters(Product $product): array
    {
        $bookName = $product->name;
        $authorName = $product->author ?? 'Tác giả thư viện';
        $categoryName = $product->category?->name ?? 'Sách chọn lọc';
        $desc = $product->description ? trim(strip_tags($product->description)) : null;

        return [
            [
                'id' => 1,
                'number' => 'Chương 01',
                'title' => 'Khởi nguyên & Lời ngỏ gửi Độc giả',
                'read_time' => '6 phút đọc',
                'word_count' => 850,
                'quote' => 'Mỗi cuốn sách mở ra là một chân trời mới, đưa tâm trí ta vượt qua mọi giới hạn của không gian và thời gian.',
                'paragraphs' => [
                    "Chào mừng bạn đến với thế giới của \"{$bookName}\" — tác phẩm đầy tâm huyết của tác giả {$authorName}, thuộc danh mục {$categoryName}. Đọc sách không chỉ đơn thuần là việc tiếp nhận con chữ, mà là một cuộc đối thoại thầm lặng giữa hai tâm hồn: một người viết nên từ trải nghiệm sống sâu sắc, và một người mở lòng đón nhận với niềm khao khát khám phá.",
                    $desc ?: 'Cuốn sách này mở ra như một hành trình chiêm nghiệm và đánh thức tiềm năng bên trong mỗi người. Giữa nhịp sống vội vã của thế kỷ mới, dành cho mình những phút giây lắng đọng bên từng trang sách chính là liều thuốc quý giá nhất để nuôi dưỡng trí tuệ và sự an yên trong tâm hồn.',
                    'Khi bắt đầu lật mở những trang đầu tiên, hãy cho phép bản thân gác lại những bộn bề âu lo thường nhật. Hãy để ánh mắt lướt trên từng dòng văn, cảm nhận từng nhịp đập của câu từ, và để cho tư duy của bạn được tự do bay bổng cùng những ý tưởng bất tận mà tác giả đã dày công gửi gắm.',
                    'Cuộc sống là một chuỗi những câu hỏi liên tục tìm kiếm câu trả lời. Nhưng đôi khi, chính trong những khoảnh khắc tĩnh lặng cùng một cuốn sách hay, ta chợt nhận ra rằng câu trả lời vốn dĩ đã luôn hiện hữu bên trong chính mình, chỉ chờ được khơi gợi và đánh thức đúng lúc.',
                ],
            ],
            [
                'id' => 2,
                'number' => 'Chương 02',
                'title' => 'Nền tảng Cốt lõi & Khám phá Bản thân',
                'read_time' => '9 phút đọc',
                'word_count' => 1240,
                'quote' => 'Hiểu được người khác là trí tuệ, nhưng thấu suốt được chính mình mới là sự giác ngộ tối thượng.',
                'paragraphs' => [
                    "Bước vào phần trọng tâm của tác phẩm, chúng ta được dẫn dắt để nhìn nhận lại những giá trị nguyên bản nhất. Tác giả {$authorName} chỉ ra rằng phần lớn những băn khoăn hay lạc lối của con người đều bắt nguồn từ việc chúng ta nhìn quá nhiều ra bên ngoài mà quên mất việc lắng nghe tiếng nói sâu thẳm bên trong.",
                    'Một thói quen tưởng chừng như nhỏ bé: dành ra 15 phút mỗi sáng để định hình mục tiêu, tự hỏi bản thân điều gì thực sự có ý nghĩa trong ngày hôm nay, và giữ vững một tâm thế tích cực trước những điều bất định. Đó chính là bí quyết giúp những người kiên trì tạo dựng nên những thành tựu phi thường.',
                    'Thực tế luôn chứa đựng những quy luật bất biến. Cho dù thế giới công nghệ có phát triển nhanh đến đâu, những phẩm chất cốt lõi như sự chân thành, lòng kiên định, và tinh thần ham học hỏi vẫn luôn là ngọn hải đăng soi sáng cho mọi bước đường thành công.',
                    'Hãy nhìn lại những gì bạn đã trải qua trong quá khứ không phải bằng sự nuối tiếc, mà bằng lòng biết ơn vì chúng đã tôi luyện nên con người bản lĩnh của bạn ngày hôm nay. Từng bài học dù ngọt ngào hay đắng cay đều là những viên gạch vững chắc xây dựng nên tương lai rực rỡ.',
                ],
            ],
            [
                'id' => 3,
                'number' => 'Chương 03',
                'title' => 'Thử thách, Gian nan & Bước ngoặt Quyết định',
                'read_time' => '11 phút đọc',
                'word_count' => 1480,
                'quote' => 'Viên ngọc quý không thể sáng bóng nếu không qua mài giũa; con người không thể trưởng thành nếu thiếu đi những thử thách.',
                'paragraphs' => [
                    'Không có con đường nào dẫn đến vinh quang mà trải đầy hoa hồng. Trong chương này, tác phẩm đưa độc giả chạm vào những góc khuất đầy thử thách — những thời điểm mà ranh giới giữa việc từ bỏ và kiên trì mong manh như sợi tóc. Chính trong bóng tối của khó khăn, sức mạnh tiềm ẩn của ý chí mới được bộc lộ rõ nét nhất.',
                    "Khi đối mặt với nghịch cảnh, phản ứng đầu tiên của đa số là than vãn hoặc tìm kiếm lý do đổ lỗi. Tuy nhiên, những người dẫn đầu luôn chọn cách nhìn nhận nghịch cảnh như một người thầy nghiêm khắc. Họ hỏi: 'Thử thách này đang dạy cho mình bài học gì?' thay vì chìm đắm trong câu hỏi 'Tại sao điều này lại xảy ra với tôi?'.",
                    'Sự thay đổi không bao giờ diễn ra dễ dàng, nhưng đó là điều tất yếu của quy luật vận động. Hãy dũng cảm bước ra khỏi vùng an toàn quen thuộc, bởi vì tất cả những điều kỳ diệu và những bước tiến vượt bậc của cuộc đời đều nằm ở bờ bên kia của nỗi sợ hãi.',
                    'Hãy nhớ rằng, giông bão dù lớn đến đâu rồi cũng sẽ tan biến, nhường chỗ cho ánh bình minh rạng rỡ. Người kiên trì giữ vững mái chèo qua bão tố chính là người xứng đáng nhất để đón nhận sự bình yên và vẻ đẹp trọn vẹn của bờ bến thành công.',
                ],
            ],
            [
                'id' => 4,
                'number' => 'Chương 04',
                'title' => 'Nghệ thuật Kết nối & Lan tỏa Giá trị',
                'read_time' => '10 phút đọc',
                'word_count' => 1350,
                'quote' => 'Hạnh phúc đích thực không nằm ở những gì ta tích lũy cho riêng mình, mà ở những giá trị ta có thể sẻ chia và lan tỏa đến cộng đồng.',
                'paragraphs' => [
                    "Con người sinh ra không phải để tồn tại như một hòn đảo đơn độc giữa đại dương. Sức mạnh vĩ đại nhất của chúng ta nằm ở khả năng thấu cảm, kết nối và nâng đỡ lẫn nhau. Tác giả {$authorName} đã dành những trang viết xúc động nhất trong chương này để nói về nghệ thuật đối nhân xử thế và sức mạnh của tình người.",
                    'Một lời động viên đúng lúc có thể cứu vớt một tâm hồn đang tuyệt vọng; một sự lắng nghe chân thành có thể tháo gỡ những khúc mắc chất chứa hàng năm trời. Hãy học cách lắng nghe không chỉ bằng đôi tai để đáp lại, mà bằng cả trái tim để thực sự thấu hiểu thế giới quan của người đối diện.',
                    'Khi bạn giúp đỡ một ai đó tiến bước, chính bạn cũng đang tiến lên một nấc thang cao hơn trong hành trình hoàn thiện nhân cách. Cho đi không làm ta vơi cạn, trái lại, nó tạo ra dòng chảy dồi dào của sự phong phú và phước lành trong cuộc đời.',
                    'Trong mọi mối quan hệ, sự tôn trọng và chân thành chính là sợi dây liên kết bền chặt nhất. Đừng tiếc nuối những lời khen ngợi chân thành, và hãy luôn mở rộng lòng mình để đón nhận sự khác biệt từ những người xung quanh.',
                ],
            ],
            [
                'id' => 5,
                'number' => 'Chương 05',
                'title' => 'Chân trời Mới & Thông điệp Gửi Tương lai',
                'read_time' => '8 phút đọc',
                'word_count' => 1100,
                'quote' => 'Tương lai không phải là điều ta chỉ thụ động chờ đợi, mà là bức tranh tuyệt đẹp do chính hành động hôm nay của ta vẽ nên.',
                'paragraphs' => [
                    "Khép lại hành trình cùng \"{$bookName}\", nhưng cũng chính là lúc mở ra một chương mới cho cuộc đời của chính bạn. Những kiến thức, bài học và cảm xúc mà tác giả {$authorName} đã trao gửi giờ đây đã trở thành một phần trong hành trang tinh thần của bạn.",
                    'Biết là một chuyện, nhưng biến sự hiểu biết thành hành động mỗi ngày mới là chìa khóa tạo nên sự khác biệt. Đừng để những trang sách tuyệt vời này chìm vào quên lãng sau khi bạn gấp lại trang cuối cùng. Hãy bắt đầu ngay hôm nay, từ những việc nhỏ bé nhất, để từng bước hiện thực hóa ước mơ của mình.',
                    'Thế giới luôn cần những con người có lý tưởng, giàu lòng trắc ẩn và không ngừng nỗ lực vươn lên. Chúc bạn luôn giữ vững ngọn lửa nhiệt huyết trong tim, vững bước trên con đường đã chọn, và tìm thấy niềm vui trọn vẹn trong từng khoảnh khắc của cuộc sống.',
                    'Thư viện GenZ trân trọng cảm ơn bạn đã đồng hành và dành thời gian quý báu để đọc trực tuyến tác phẩm này. Chúc bạn luôn có những giờ phút đọc sách ngập tràn cảm hứng và niềm vui!',
                ],
            ],
        ];
    }
}
