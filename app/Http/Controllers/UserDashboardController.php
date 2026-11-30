<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\GreetingService;
use App\Models\ScreenshotLog;

class UserDashboardController extends Controller
{
    public function index(Request $request)
    {
        /**
         * config/auth.php のガード設定に基づいてモデルを取得
         * @see config/auth.php　*/

        // 1. デフォルト: web guard → User model
        $user = Auth::user();

        // 2. 別ガード指定: admin guard → Admin model
        // $admin = Auth::guard('admin')->user();

        // このユーザーに紐づくサイト一覧を取得
        // sites() は User モデル内で定義した hasMany リレーション
        // 'sites' テーブルから user_id が一致するレコードを取得
        // $sites = $user->sites()->get();


        // 並べ替えの指定（なければ「新しい順」）
        $sort = $request->query('sort', 'newest');

        $query = $user->sites()
            ->with('category')
            ->when(
                $request->category,
                function ($query, $categoryId) {
                    $query->where('category_id', $categoryId);
                }
            );

        // 決められた4種類だけを受け付ける（それ以外は「追加が新しい順」）
        match ($sort) {
            'updated' => $query->latest('updated_at')->latest('id'),
            'oldest'  => $query->oldest()->oldest('id'),
            'name'    => $query->orderBy('name'),
            default   => $query->latest()->latest('id'),
        };

        $sites = $query->get();

        $categories = $user->categories()->get();

        $greetingService = new GreetingService();
        $greeting = $greetingService->get();

        $screenshotCount = ScreenshotLog::thisMonth()->count();

        return view('user.dashboard', compact(
            'user',
            'sites',
            'categories',
            'greeting',
            'screenshotCount',
            'sort'
        ));
    }
}
