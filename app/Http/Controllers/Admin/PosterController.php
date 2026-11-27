<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Poster;
use App\Support\Clean;
use App\Support\PosterSlots;
use App\Support\SafeImage;
use Illuminate\Http\Request;

class PosterController extends Controller
{
    public function index()
    {
        return view('admin.apps.app-ecommerce-posters', [
            'slots'   => PosterSlots::SLOTS,
            'posters' => Poster::all()->keyBy('slot'),
        ]);
    }

    public function update(Request $request, string $slot)
    {
        abort_unless(isset(PosterSlots::SLOTS[$slot]), 404);

        $request->merge([
            'title' => Clean::text($request->input('title'), 120),
            'link'  => trim((string) $request->input('link')),
        ]);

        $data = $request->validate([
            'title' => 'nullable|string|max:120',
            // فقط مسیر داخل سایت (مثل /shop) یا https؛ نه javascript: و نه //سایت-دیگر
            'link'  => ['nullable', 'string', 'max:500', 'regex:/^(\/(?!\/)|https:\/\/)\S*$/'],
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072|dimensions:max_width=6000,max_height=6000',
        ], [
            'link.regex'  => 'لینک باید با / (مثل /shop) یا https:// شروع شود.',
            'image.image' => 'فایل انتخاب‌شده عکس نیست.',
            'image.mimes' => 'عکس باید با فرمت jpg، png یا webp باشد.',
            'image.max'   => 'حجم عکس نباید بیشتر از ۳ مگابایت باشد.',
        ]);

        $poster = Poster::firstOrNew(['slot' => $slot]);

        if (! $poster->exists && ! $request->hasFile('image')) {
            return back()->withInput()->withErrors(['image' => 'برای ساخت پوستر یک عکس انتخاب کنید.']);
        }

        if ($request->hasFile('image')) {
            $size = PosterSlots::SLOTS[$slot];

            $path = SafeImage::store($request->file('image'), 'images/posters', 'poster-' . $slot, [
                'width'   => $size['w'],
                'height'  => $size['h'],
                'fit'     => 'pad',
                'quality' => 85,
            ]);

            if (! $path) {
                return back()->withInput()->withErrors(['image' => 'این فایل عکس معتبری نیست یا پردازش نشد. یک عکس jpg، png یا webp دیگر انتخاب کنید.']);
            }

            SafeImage::delete($poster->image, 'images/posters');
            $poster->image = $path;
        }

        $poster->title = ($data['title'] ?? '') !== '' ? $data['title'] : null;
        $poster->link = ($data['link'] ?? '') !== '' ? $data['link'] : null;
        $poster->is_active = $request->boolean('is_active');
        $poster->save();

        PosterSlots::forget();

        return redirect()->route('admin.ecommerce.poster.index')->with('success', 'پوستر «' . PosterSlots::SLOTS[$slot]['label'] . '» ذخیره شد.');
    }

    public function destroy(string $slot)
    {
        abort_unless(isset(PosterSlots::SLOTS[$slot]), 404);

        $poster = Poster::where('slot', $slot)->first();

        if ($poster) {
            SafeImage::delete($poster->image, 'images/posters');
            $poster->delete();
            PosterSlots::forget();
        }

        return redirect()->route('admin.ecommerce.poster.index')->with('success', 'پوستر حذف شد و جایگاه به حالت پیش‌فرض برگشت.');
    }
}
