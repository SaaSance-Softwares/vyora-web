<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\Collection;
use App\Models\ThemeSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class NavbarSettingsController extends Controller
{
    const GROUP = 'navbar';

    const KEYS = [
        'navbar_style',
        'nav_alignment',
        'nav_position',
        'nav_hover_style',
        'menu_structure',
        'mobile_nav_position',
        'mobile_top_logo_mode',
        'mobile_top_short_logo',
        'mobile_top_buttons_order',
        'mobile_menu_design',
    ];

    public function index()
    {
        $rows = ThemeSetting::where('group', self::GROUP)->get()->keyBy('key');

        $settings = [];
        foreach (self::KEYS as $key) {
            $settings[$key] = $rows->get($key)?->value;
        }

        // Defaults
        $settings['navbar_style'] = $settings['navbar_style'] ?? 'default';
        $settings['nav_alignment'] = $settings['nav_alignment'] ?? 'left';
        $settings['nav_position'] = $settings['nav_position'] ?? 'inline';
        $settings['nav_hover_style'] = $settings['nav_hover_style'] ?? 'none';
        $settings['menu_structure'] = $settings['menu_structure'] ?? '[]';
        $settings['mobile_nav_position'] = $settings['mobile_nav_position'] ?? 'bottom';
        $settings['mobile_top_logo_mode'] = $settings['mobile_top_logo_mode'] ?? 'same';
        $settings['mobile_top_short_logo'] = $settings['mobile_top_short_logo'] ?? '';
        $settings['mobile_top_buttons_order'] = $settings['mobile_top_buttons_order'] ?? '["search","user","wishlist","cart","menu"]';
        $settings['mobile_menu_design'] = $settings['mobile_menu_design'] ?? 'design1';

        // Fetch all categories for the dropdown, formatted hierarchically
        $allCats = Category::orderBy('sort_order')->get();
        // Flatten into hierarchy name
        $categories = collect();
        foreach ($allCats->whereNull('parent_id') as $root) {
            $categories->push((object) [
                'id' => $root->id,
                'slug' => $root->slug,
                'name' => $root->name,
            ]);
            foreach ($allCats->where('parent_id', $root->id) as $sub) {
                $categories->push((object) [
                    'id' => $sub->id,
                    'slug' => $sub->slug,
                    'name' => $root->name.' > '.$sub->name,
                ]);
                foreach ($allCats->where('parent_id', $sub->id) as $deep) {
                    $categories->push((object) [
                        'id' => $deep->id,
                        'slug' => $deep->slug,
                        'name' => $root->name.' > '.$sub->name.' > '.$deep->name,
                    ]);
                }
            }
        }

        $collections = Collection::all();
        $pages = CmsPage::all();

        return view('admin.navbar-settings.index', compact('settings', 'categories', 'collections', 'pages'));
    }

    public function update(Request $request)
    {
        $validated = $request->strictValidate([
            'navbar_style' => 'required|string|max:255|in:default,mega_menu,custom',
            'nav_alignment' => 'required|string|max:255|in:left,center,right',
            'nav_position' => 'required|string|max:255|in:inline,below',
            'nav_hover_style' => 'nullable|string|max:255|in:none,underline,left_to_right',
            'menu_structure' => 'nullable|string|max:50000',
            'mobile_nav_position' => 'nullable|string|in:bottom,top,both',
            'mobile_top_logo_mode' => 'nullable|string|in:same,short',
            'mobile_top_short_logo' => 'nullable|string|max:1000',
            'mobile_top_short_logo_file' => ['nullable', 'file', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048', new \App\Rules\SafeMediaFile()],
            'mobile_top_buttons_order' => 'nullable|string|max:500',
            'mobile_menu_design' => 'nullable|string|in:design1,design2',
        ]);

        if ($request->hasFile('mobile_top_short_logo_file')) {
            $file = $request->file('mobile_top_short_logo_file');
            $fileName = time().'_short_logo.'.$file->getClientOriginalExtension();
            $relativePath = 'storage/theme/logos';
            $backendPath = public_path($relativePath);
            if (! file_exists($backendPath)) {
                mkdir($backendPath, 0755, true);
            }
            $file->move($backendPath, $fileName);
            $validated['mobile_top_short_logo'] = "{$relativePath}/{$fileName}";
        }
        unset($validated['mobile_top_short_logo_file']);

        foreach ($validated as $key => $value) {
            if ($value === null && in_array($key, ['mobile_top_short_logo'], true)) {
                continue;
            }
            ThemeSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => self::GROUP]
            );
        }

        Cache::forget('settings'); // Clear settings cache

        return redirect()->back()->with('success', 'Navbar settings updated successfully.');
    }
}
