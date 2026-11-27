<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Support\Clean;
use App\Support\HtmlSanitizer;
use App\Support\SafeImage;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Morilog\Jalali\Jalalian;

class BlogController extends Controller
{
    public function index()
    {
        return view('admin.apps.app-ecommerce-blog-list');
    }

    public function data()
    {
        $posts = BlogPost::orderByDesc('created_at')->get();

        $data = $posts->map(function ($post) {
            return [
                'id'           => $post->id,
                'title'        => $post->title,
                'image'        => $post->image ? asset($post->image) : null,
                'category'     => $post->category ?: 'بدون دسته',
                'is_published' => (bool) $post->is_published,
                'published_at' => $post->published_at
                    ? Jalalian::fromCarbon($post->published_at)->format('%d %B %Y')
                    : '-',
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function create()
    {
        return view('admin.apps.app-ecommerce-blog-add', [
            'post' => null,
        ]);
    }

    public function edit(BlogPost $post)
    {
        return view('admin.apps.app-ecommerce-blog-add', [
            'post' => $post,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateRequest($request);

        $post = new BlogPost();
        $this->fillPost($post, $validated);
        $post->slug = $this->generateUniqueSlug($validated['title']);
        $post->save();

        if (! $this->handleImageUpload($request, $post)) {
            return redirect()
                ->route('admin.ecommerce.blog.edit', $post->id)
                ->withErrors(['image' => 'مقاله ذخیره شد، ولی فایل انتخاب‌شده عکس معتبری نبود. یک عکس jpg، png یا webp دیگر انتخاب کنید.']);
        }

        return redirect()
            ->route('admin.ecommerce.blog.list')
            ->with('success', 'مقاله با موفقیت اضافه شد.');
    }

    public function update(Request $request, BlogPost $post)
    {
        $validated = $this->validateRequest($request);

        $this->fillPost($post, $validated);
        if ($post->title !== $validated['title']) {
            $post->slug = $this->generateUniqueSlug($validated['title'], $post->id);
        }
        $post->save();

        if (! $this->handleImageUpload($request, $post)) {
            return back()->withInput()->withErrors(['image' => 'فایل انتخاب‌شده عکس معتبری نبود. یک عکس jpg، png یا webp دیگر انتخاب کنید.']);
        }

        return redirect()
            ->route('admin.ecommerce.blog.list')
            ->with('success', 'مقاله با موفقیت ویرایش شد.');
    }

    public function destroy(BlogPost $post)
    {
        SafeImage::delete($post->image, 'images/blog');
        $post->delete();

        return response()->json(['success' => true]);
    }

    private function validateRequest(Request $request)
    {
        // عنوان، چکیده و دسته متن ساده‌اند: تگ HTML از آن‌ها حذف می‌شود
        $request->merge([
            'title'    => Clean::text($request->input('title'), 255),
            'excerpt'  => Clean::multiline($request->input('excerpt'), 500),
            'category' => Clean::text($request->input('category'), 100),
        ]);

        $data = $request->validate([
            'title'        => 'required|string|min:2|max:255',
            'excerpt'      => 'nullable|string|max:500',
            'content'      => 'required|string|max:300000',
            'category'     => 'nullable|string|max:100',
            'is_published' => 'nullable|boolean',
            'image'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=6000,max_height=6000',
        ], [
            'image.mimes' => 'عکس باید با فرمت jpg، png یا webp باشد.',
            'image.max'   => 'حجم عکس نباید بیشتر از ۲ مگابایت باشد.',
        ]);

        // محتوای ویرایشگر HTML است: با لیست سفید پاک‌سازی می‌شود (حذف script، onclick، iframe، لینک javascript: و ...)
        $data['content'] = HtmlSanitizer::clean($data['content']);

        $hasText = trim(strip_tags($data['content'])) !== '';
        $hasImage = stripos($data['content'], '<img') !== false;

        if (! $hasText && ! $hasImage) {
            throw ValidationException::withMessages(['content' => 'متن مقاله خالی است.']);
        }

        return $data;
    }

    private function fillPost(BlogPost $post, array $data)
    {
        $post->title        = $data['title'];
        $post->excerpt      = ($data['excerpt'] ?? '') !== '' ? $data['excerpt'] : null;
        $post->content      = $data['content'];
        $post->category     = ($data['category'] ?? '') !== '' ? $data['category'] : null;

        $wasPublished = $post->is_published;
        $post->is_published = (bool) ($data['is_published'] ?? false);

        // اولین باری که پست منتشر می‌شه، تاریخ انتشار رو "الان" ثبت می‌کنیم
        if ($post->is_published && ! $wasPublished && ! $post->published_at) {
            $post->published_at = now();
        }
    }

    /**
     * اسلاگ رو با حفظ حروف فارسی می‌سازه (همون الگوی ProductController)
     */
    private function toPersianSlug(string $title): string
    {
        $slug = trim($title);
        $slug = preg_replace('/\s+/u', '-', $slug);
        $slug = preg_replace('/[^\p{L}\p{N}\-]/u', '', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        return trim($slug, '-');
    }

    private function generateUniqueSlug(string $title, $ignoreId = null): string
    {
        $slug = $this->toPersianSlug($title) ?: 'article';
        $original = $slug;
        $i = 2;

        while (BlogPost::where('slug', $slug)->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $original . '-' . $i++;
        }

        return $slug;
    }

    /**
     * عکس شاخص مقاله: با GD بازسازی می‌شود و با نام تصادفی و پسوند webp ذخیره می‌شود (نه با پسوند کاربر).
     * @return bool false یعنی فایل عکس معتبر نبود
     */
    private function handleImageUpload(Request $request, BlogPost $post): bool
    {
        if (! $request->hasFile('image')) {
            return true;
        }

        $path = SafeImage::store($request->file('image'), 'images/blog', 'blog-' . $post->id, [
            // کارت مقاله ۱۶ به ۱۰ است؛ فایل دقیقاً همین نسبت ساخته می‌شود (بدون کشیدگی و بدون بریدن)
            'width'  => 1280,
            'height' => 800,
            'fit'    => 'pad',
        ]);

        if (! $path) {
            return false;
        }

        SafeImage::delete($post->image, 'images/blog');

        $post->image = $path;
        $post->save();

        return true;
    }
}
