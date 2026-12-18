<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Collection;
use App\Models\ThemeSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MobileAppController extends Controller
{
    /**
     * Display the Mobile App API Keys & Security page.
     */
    public function keys()
    {
        $settings = ThemeSetting::where('group', 'mobile_app')->pluck('value', 'key');
        
        $apiKey = $settings['api_key'] ?? null;
        $saltKey = $settings['salt_key'] ?? null;
        $buildEnabled = ($settings['build_enabled'] ?? '0') === '1';
        $bundleId = $settings['bundle_id'] ?? '';
        $keyCreatedAt = $settings['key_created_at'] ?? null;

        return view('admin.mobile-app.keys', compact(
            'apiKey',
            'saltKey',
            'buildEnabled',
            'bundleId',
            'keyCreatedAt'
        ));
    }

    /**
     * Generate new cryptographically secure API Key and Salt Key.
     */
    public function generateKey(Request $request)
    {
        $newApiKey = 'vyr_app_' . bin2hex(random_bytes(20));
        $newSaltKey = 'vyr_slt_' . bin2hex(random_bytes(24));

        ThemeSetting::updateOrCreate(
            ['group' => 'mobile_app', 'key' => 'api_key'],
            ['value' => $newApiKey]
        );

        ThemeSetting::updateOrCreate(
            ['group' => 'mobile_app', 'key' => 'salt_key'],
            ['value' => $newSaltKey]
        );

        ThemeSetting::updateOrCreate(
            ['group' => 'mobile_app', 'key' => 'key_created_at'],
            ['value' => now()->toDateTimeString()]
        );

        // Keep build disabled by default until merchant explicitly turns it on
        ThemeSetting::updateOrCreate(
            ['group' => 'mobile_app', 'key' => 'build_enabled'],
            ['value' => '0']
        );

        return redirect()->route('admin.mobile-app.keys')
            ->with('success', 'Mobile App Key and Salt Key generated successfully! Configure your Bundle ID and turn on App Build.');
    }

    /**
     * Regenerate (rotate) the API Key and Salt Key.
     */
    public function regenerateKey(Request $request)
    {
        $isBuildEnabled = ThemeSetting::where('group', 'mobile_app')->where('key', 'build_enabled')->value('value') === '1';
        if ($isBuildEnabled) {
            return redirect()->route('admin.mobile-app.keys')
                ->with('error', 'Keys cannot be rotated while App Build Mode is turned on. Please disable App Build Mode first.');
        }

        $newApiKey = 'vyr_app_' . bin2hex(random_bytes(20));
        $newSaltKey = 'vyr_slt_' . bin2hex(random_bytes(24));

        ThemeSetting::updateOrCreate(
            ['group' => 'mobile_app', 'key' => 'api_key'],
            ['value' => $newApiKey]
        );

        ThemeSetting::updateOrCreate(
            ['group' => 'mobile_app', 'key' => 'salt_key'],
            ['value' => $newSaltKey]
        );

        ThemeSetting::updateOrCreate(
            ['group' => 'mobile_app', 'key' => 'key_created_at'],
            ['value' => now()->toDateTimeString()]
        );

        return redirect()->route('admin.mobile-app.keys')
            ->with('warning', 'API Key and Salt Key have been regenerated! Make sure to update your mobile application builds with the new credentials.');
    }

    /**
     * Revoke both keys completely.
     */
    public function revokeKey(Request $request)
    {
        $isBuildEnabled = ThemeSetting::where('group', 'mobile_app')->where('key', 'build_enabled')->value('value') === '1';
        if ($isBuildEnabled) {
            return redirect()->route('admin.mobile-app.keys')
                ->with('error', 'Keys cannot be revoked while App Build Mode is turned on. Please disable App Build Mode first.');
        }

        ThemeSetting::where('group', 'mobile_app')->whereIn('key', ['api_key', 'salt_key', 'key_created_at'])->delete();
        
        ThemeSetting::updateOrCreate(
            ['group' => 'mobile_app', 'key' => 'build_enabled'],
            ['value' => '0']
        );

        return redirect()->route('admin.mobile-app.keys')
            ->with('info', 'Mobile App credentials revoked. All mobile app builds and API connections are now disabled.');
    }

    /**
     * Save Bundle ID and toggle App Build on/off.
     */
    public function updateSettings(Request $request)
    {
        if ($request->filled('api_key')) {
            ThemeSetting::updateOrCreate(
                ['group' => 'mobile_app', 'key' => 'api_key'],
                ['value' => trim((string)$request->input('api_key'))]
            );
        }

        if ($request->filled('salt_key')) {
            ThemeSetting::updateOrCreate(
                ['group' => 'mobile_app', 'key' => 'salt_key'],
                ['value' => trim((string)$request->input('salt_key'))]
            );
        }

        $apiKey = ThemeSetting::where('group', 'mobile_app')->where('key', 'api_key')->value('value');

        if (empty($apiKey) && $request->has('build_enabled')) {
            return redirect()->route('admin.mobile-app.keys')
                ->with('error', 'You must generate or enter an API Key and Salt Key before enabling App Build.');
        }

        $buildEnabled = ($request->has('build_enabled') && !empty($apiKey)) ? '1' : '0';

        ThemeSetting::updateOrCreate(
            ['group' => 'mobile_app', 'key' => 'build_enabled'],
            ['value' => $buildEnabled]
        );

        if ($request->has('bundle_id')) {
            ThemeSetting::updateOrCreate(
                ['group' => 'mobile_app', 'key' => 'bundle_id'],
                ['value' => trim((string)$request->input('bundle_id'))]
            );
        }

        $statusMsg = $buildEnabled === '1' 
            ? 'Settings saved! App Build is active and Mobile App pages are unlocked.'
            : 'Settings saved. App Build is currently off.';

        return redirect()->route('admin.mobile-app.keys')->with('success', $statusMsg);
    }

    /**
     * App Dashboard (locked if App Build is off).
     */
    public function dashboard()
    {
        $this->ensureBuildEnabled();

        $bundleId = ThemeSetting::where('group', 'mobile_app')->where('key', 'bundle_id')->value('value') ?? '';
        $keyCreatedAt = ThemeSetting::where('group', 'mobile_app')->where('key', 'key_created_at')->value('value');

        return view('admin.mobile-app.dashboard', compact('bundleId', 'keyCreatedAt'));
    }

    /**
     * App Analytics (locked if App Build is off).
     */
    public function analytics()
    {
        $this->ensureBuildEnabled();

        return view('admin.mobile-app.analytics');
    }

    /**
     * App UI Customisation (locked if App Build is off).
     */
    public function uiCustomisation(Request $request)
    {
        $this->ensureBuildEnabled();

        $savedConfigJson = ThemeSetting::where('group', 'mobile_app_ui')->where('key', 'ui_config')->value('value');
        $uiConfig = $savedConfigJson ? json_decode($savedConfigJson, true) : null;
        $defaultConfig = self::defaultUiConfig();
        if (!is_array($uiConfig) || empty($uiConfig)) {
            $uiConfig = $defaultConfig;
        } else {
            // Ensure header config exists if loaded from older draft
            if (!isset($uiConfig['header'])) {
                $uiConfig['header'] = $defaultConfig['header'];
            }
            if (!isset($uiConfig['explore_menu'])) {
                $uiConfig['explore_menu'] = $defaultConfig['explore_menu'];
            }
            if (!isset($uiConfig['bottom_nav'])) {
                $uiConfig['bottom_nav'] = $defaultConfig['bottom_nav'];
            }
            if (!isset($uiConfig['home_sections'])) {
                $uiConfig['home_sections'] = $defaultConfig['home_sections'];
            }
        }

        $storeNavbarMenu = self::getFormattedExploreMenu();
        if ($uiConfig['explore_menu']['sync_with_store_navbar'] ?? true) {
            $uiConfig['explore_menu']['items'] = $storeNavbarMenu;
        }

        $uiVersion = ThemeSetting::where('group', 'mobile_app_ui')->where('key', 'ui_version')->value('value') ?? '1000';
        $lastPublishedAt = ThemeSetting::where('group', 'mobile_app_ui')->where('key', 'last_published_at')->value('value');
        $isAlgoliaConfigured = ThemeSetting::where('group', 'integration.algolia')->where('key', 'enabled')->value('value') === '1';
        $mainLogoVal = ThemeSetting::where('group', 'logos')->where('key', 'main_logo')->value('value');
        $mainLogoUrl = $mainLogoVal ? asset(ltrim($mainLogoVal, '/')) : null;
        $activeTab = $request->query('tab', 'theme');

        return view('admin.mobile-app.ui', compact('uiConfig', 'uiVersion', 'lastPublishedAt', 'isAlgoliaConfigured', 'mainLogoUrl', 'storeNavbarMenu', 'activeTab'));
    }

    /**
     * Save draft UI Customisation configuration.
     */
    public function saveUiConfig(Request $request)
    {
        $this->ensureBuildEnabled();

        $rawJson = $request->input('ui_config_json');
        if (is_string($rawJson)) {
            $config = json_decode($rawJson, true);
        } else {
            $config = $request->input('ui_config');
        }

        if (!is_array($config)) {
            return redirect()->back()->with('error', 'Invalid UI configuration data provided.');
        }

        ThemeSetting::updateOrCreate(
            ['group' => 'mobile_app_ui', 'key' => 'ui_config'],
            ['value' => json_encode($config, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)]
        );

        $activeTab = $request->input('active_tab', $request->query('tab', 'theme'));

        return redirect()->route('admin.mobile-app.ui', ['tab' => $activeTab])
            ->with('success', 'UI customisation draft saved successfully.');
    }

    /**
     * Publish and Push OTA (Over-The-Air) update to all mobile apps.
     */
    public function publishUiConfig(Request $request)
    {
        $this->ensureBuildEnabled();

        $rawJson = $request->input('ui_config_json');
        if (is_string($rawJson)) {
            $config = json_decode($rawJson, true);
        } else {
            $config = $request->input('ui_config');
        }

        if (!is_array($config)) {
            $savedConfigJson = ThemeSetting::where('group', 'mobile_app_ui')->where('key', 'ui_config')->value('value');
            $config = $savedConfigJson ? json_decode($savedConfigJson, true) : self::defaultUiConfig();
        }

        // Generate new sequential/timestamp OTA version
        $newVersion = time();

        ThemeSetting::updateOrCreate(
            ['group' => 'mobile_app_ui', 'key' => 'ui_config'],
            ['value' => json_encode($config, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)]
        );

        ThemeSetting::updateOrCreate(
            ['group' => 'mobile_app_ui', 'key' => 'ui_version'],
            ['value' => (string)$newVersion]
        );

        ThemeSetting::updateOrCreate(
            ['group' => 'mobile_app_ui', 'key' => 'last_published_at'],
            ['value' => now()->toDateTimeString()]
        );

        $activeTab = $request->input('active_tab', $request->query('tab', 'theme'));

        return redirect()->route('admin.mobile-app.ui', ['tab' => $activeTab])
            ->with('success', "OTA Update Published! Version v{$newVersion} has been pushed. All connected mobile apps will instantly receive these UI changes on next launch.");
    }

    /**
     * Dedicated Mobile App Home Page Designer (OTA Page Studio).
     */
    public function homeDesigner()
    {
        $this->ensureBuildEnabled();

        $savedConfigJson = ThemeSetting::where('group', 'mobile_app_ui')->where('key', 'ui_config')->value('value');
        $uiConfig = $savedConfigJson ? json_decode($savedConfigJson, true) : null;
        $defaultConfig = self::defaultUiConfig();
        if (!is_array($uiConfig) || empty($uiConfig)) {
            $uiConfig = $defaultConfig;
        }
        if (!isset($uiConfig['home_sections']) || !is_array($uiConfig['home_sections'])) {
            $uiConfig['home_sections'] = $defaultConfig['home_sections'];
        }

        $uiVersion = ThemeSetting::where('group', 'mobile_app_ui')->where('key', 'ui_version')->value('value') ?? '1000';
        $lastPublishedAt = ThemeSetting::where('group', 'mobile_app_ui')->where('key', 'last_published_at')->value('value');
        $mainLogoVal = ThemeSetting::where('group', 'logos')->where('key', 'main_logo')->value('value');
        $mainLogoUrl = $mainLogoVal ? asset(ltrim($mainLogoVal, '/')) : null;

        $categories = \App\Models\Category::select('id', 'name', 'slug', 'image', 'banner_image')
            ->orderBy('name')
            ->get()
            ->map(function ($c) {
                return [
                    'id' => $c->id,
                    'name' => $c->name,
                    'slug' => $c->slug,
                    'image_url' => $c->image_url ?? $c->banner_image_url ?? '',
                ];
            });
        $products = \App\Models\Product::with('skus')
            ->select('id', 'name', 'slug', 'preview_image')
            ->where('is_active', true)
            ->orderBy('id', 'desc')
            ->take(50)
            ->get()
            ->map(function ($p) {
                $firstSku = $p->skus->first();
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'slug' => $p->slug,
                    'base_price' => $firstSku ? $firstSku->price : 0,
                    'featured_image' => $p->preview_image ? asset($p->preview_image) : null,
                ];
            });

        return view('admin.mobile-app.home-designer', compact(
            'uiConfig',
            'uiVersion',
            'lastPublishedAt',
            'mainLogoUrl',
            'categories',
            'products'
        ));
    }

    /**
     * Save draft Home Page sections.
     */
    public function saveHomeDesigner(Request $request)
    {
        $this->ensureBuildEnabled();

        $rawSections = $request->input('home_sections_json');
        $sections = is_string($rawSections) ? json_decode($rawSections, true) : $request->input('home_sections');

        if (!is_array($sections)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Invalid sections data.'], 422);
            }
            return redirect()->back()->with('error', 'Invalid sections data provided.');
        }

        $savedConfigJson = ThemeSetting::where('group', 'mobile_app_ui')->where('key', 'ui_config')->value('value');
        $config = $savedConfigJson ? json_decode($savedConfigJson, true) : self::defaultUiConfig();
        $config['home_sections'] = $sections;

        ThemeSetting::updateOrCreate(
            ['group' => 'mobile_app_ui', 'key' => 'ui_config'],
            ['value' => json_encode($config, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)]
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Home Page draft saved successfully!']);
        }

        return redirect()->route('admin.mobile-app.home-designer')
            ->with('success', 'Home Page design draft saved successfully.');
    }

    /**
     * Publish Home Page sections OTA to all mobile apps.
     */
    public function publishHomeDesigner(Request $request)
    {
        $this->ensureBuildEnabled();

        $rawSections = $request->input('home_sections_json');
        $sections = is_string($rawSections) ? json_decode($rawSections, true) : $request->input('home_sections');

        $savedConfigJson = ThemeSetting::where('group', 'mobile_app_ui')->where('key', 'ui_config')->value('value');
        $config = $savedConfigJson ? json_decode($savedConfigJson, true) : self::defaultUiConfig();

        if (is_array($sections)) {
            $config['home_sections'] = $sections;
        }

        $newVersion = time();

        ThemeSetting::updateOrCreate(
            ['group' => 'mobile_app_ui', 'key' => 'ui_config'],
            ['value' => json_encode($config, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)]
        );

        ThemeSetting::updateOrCreate(
            ['group' => 'mobile_app_ui', 'key' => 'ui_version'],
            ['value' => (string)$newVersion]
        );

        ThemeSetting::updateOrCreate(
            ['group' => 'mobile_app_ui', 'key' => 'last_published_at'],
            ['value' => now()->toDateTimeString()]
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'version' => $newVersion,
                'last_published_at' => now()->toDateTimeString(),
                'message' => "OTA Update Published! Version v{$newVersion} is now live on all mobile apps."
            ]);
        }

        return redirect()->route('admin.mobile-app.home-designer')
            ->with('success', "OTA Update Published! Version v{$newVersion} is now live on all mobile apps.");
    }

    /**
     * Upload an image for mobile app home sections.
     */
    public function uploadImage(Request $request)
    {
        $this->ensureBuildEnabled();

        $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:10240', new \App\Rules\SafeMediaFile()],
        ]);

        $file = $request->file('image');
        $ext = $file->guessExtension() ?: 'jpg';
        $filename = 'app_section_' . time() . '_' . Str::random(8) . '.' . $ext;
        $destination = public_path('storage/mobile-app/sections');
        if (!file_exists($destination)) {
            mkdir($destination, 0755, true);
        }
        $file->move($destination, $filename);

        $url = asset('storage/mobile-app/sections/' . $filename);

        return response()->json([
            'success' => true,
            'url' => $url,
            'filename' => $filename,
        ]);
    }

    /**
     * Default luxury UI & SDUI configuration for the mobile app.
     */
    public static function defaultUiConfig(): array
    {
        return [
            'header' => [
                'logo_alignment' => 'left',
                'show_search' => true,
                'search_provider' => 'regular',
                'search_placeholder' => 'Search products, collections...',
            ],
            'theme' => [
                'primary_button_bg' => '#0F1115',
                'primary_button_text' => '#FFFFFF',
                'primary_text' => '#14171A',
                'secondary_text' => '#78716C',
                'icon_color' => '#0F1115',
                'icon_bg_color' => '#F3F1EC',
                'app_bg_color' => '#FAF9F6',
                'card_bg_color' => '#FFFFFF',
                'card_border_color' => '#EBE8E2',
                'accent_gold' => '#C5A880',
            ],
            'bottom_nav' => [
                'bg_color' => '#FFFFFF',
                'border_color' => '#EBE8E2',
                'active_color' => '#0F1115',
                'inactive_color' => '#9CA3AF',
                'tabs' => [
                    [
                        'id' => 'home',
                        'label' => 'Home',
                        'icon' => 'home_outlined',
                    ],
                    [
                        'id' => 'explore',
                        'label' => 'Explore',
                        'icon' => 'grid_view',
                    ],
                    [
                        'id' => 'bag',
                        'label' => 'Bag',
                        'icon' => 'shopping_bag_outlined',
                    ],
                    [
                        'id' => 'account',
                        'label' => 'Account',
                        'icon' => 'person_outline',
                    ],
                ],
            ],
            'home_sections' => [
                [
                    'id' => 'hero_slider_1',
                    'type' => 'hero_slider',
                    'title' => 'Main Hero',
                    'is_active' => true,
                    'items' => [
                        [
                            'title' => 'AUTUMN / WINTER 2026',
                            'subtitle' => 'Discover the high-couture capsule collection',
                            'image_url' => 'https://images.unsplash.com/photo-1490481651871-ab68de25d43d?q=80&w=1200',
                            'action_type' => 'category',
                            'action_value' => 'all',
                            'button_text' => 'EXPLORE COLLECTION',
                        ],
                    ],
                ],
                [
                    'id' => 'category_grid_1',
                    'type' => 'category_grid',
                    'title' => 'Curated Collections',
                    'is_active' => true,
                ],
                [
                    'id' => 'banner_promo_1',
                    'type' => 'image_banner',
                    'title' => 'Editorial Spotlight',
                    'subtitle' => 'Handcrafted Silks & Fine Cottons',
                    'image_url' => 'https://images.unsplash.com/photo-1445205170230-053b83016050?q=80&w=1200',
                    'button_text' => 'SHOP NOW',
                    'action_type' => 'products',
                    'is_active' => true,
                ],
                [
                    'id' => 'carousel_new_1',
                    'type' => 'product_carousel',
                    'title' => 'New Arrivals',
                    'is_active' => true,
                ],
            ],
            'explore_menu' => [
                'sync_with_store_navbar' => true,
                'style' => 'accordion', // 'accordion', 'tabs', 'cards'
                'show_search' => true,
                'search_placeholder' => 'Search all categories & collections...',
                'items' => [],
            ],
        ];
    }

    /**
     * Normalize the online store navbar menu structure (/occ/online-store/navbar-settings)
     * into a streamlined mobile-first tree.
     */
    public static function formatNavbarMenuForMobile(?array $rawMenu): array
    {
        $categories = Category::select('id', 'name', 'slug', 'image', 'banner_image')->get()->keyBy('slug');
        $collections = Collection::select('id', 'name', 'slug', 'banner_image')->get()->keyBy('slug');

        if (empty($rawMenu)) {
            // Fallback to top-level categories if no navbar menu configured
            $rootCats = Category::with('children')->whereNull('parent_id')->orderBy('sort_order')->get();
            $items = [];
            foreach ($rootCats as $cat) {
                $subItems = [];
                foreach ($cat->children as $child) {
                    $subItems[] = [
                        'id' => 'cat_' . $child->id,
                        'title' => $child->name,
                        'type' => 'category',
                        'ref_id' => $child->slug,
                        'url' => '',
                        'image_url' => $child->image_url ?? $child->banner_image_url ?? '',
                    ];
                }
                $items[] = [
                    'id' => 'cat_' . $cat->id,
                    'title' => $cat->name,
                    'type' => 'mega_menu',
                    'ref_id' => $cat->slug,
                    'link' => '',
                    'image_url' => $cat->image_url ?? $cat->banner_image_url ?? '',
                    'groups' => [
                        [
                            'id' => 'grp_' . $cat->id,
                            'type' => 'group',
                            'title' => $cat->name,
                            'image_url' => $cat->image_url ?? '',
                            'items' => $subItems,
                        ]
                    ]
                ];
            }
            return $items;
        }

        $items = [];
        foreach ($rawMenu as $rawItem) {
            $topLabel = $rawItem['label'] ?? '';
            $topType = $rawItem['type'] ?? 'mega_menu';
            $topRefId = $rawItem['ref_id'] ?? '';
            $topLink = $rawItem['link'] ?? '';

            // Resolve top-level image
            $topImage = '';
            if ($topType === 'category' && isset($categories[$topRefId])) {
                $topImage = $categories[$topRefId]->image_url ?? $categories[$topRefId]->banner_image_url ?? '';
                if (empty($topLabel)) $topLabel = $categories[$topRefId]->name;
            } elseif ($topType === 'collection' && isset($collections[$topRefId])) {
                $topImage = $collections[$topRefId]->banner_image_url ?? '';
                if (empty($topLabel)) $topLabel = $collections[$topRefId]->name;
            }

            $groups = [];
            if ($topType === 'mega_menu' && !empty($rawItem['layout_columns'])) {
                foreach ($rawItem['layout_columns'] as $col) {
                    if (empty($col['blocks'])) continue;
                    foreach ($col['blocks'] as $block) {
                        $bType = $block['type'] ?? 'group';
                        if ($bType === 'group') {
                            $bTitle = !empty($block['label']) ? $block['label'] : (!empty($block['link']) ? $block['link'] : 'Categories');
                            $bImage = $block['image_url'] ?? '';
                            $sublinks = [];
                            if (!empty($block['links'])) {
                                foreach ($block['links'] as $link) {
                                    $lType = $link['type'] ?? 'category';
                                    $lLabel = $link['label'] ?? '';
                                    $lRef = $link['ref_id'] ?? '';
                                    $lUrl = $link['url'] ?? '';

                                    if (empty($lLabel)) {
                                        if ($lType === 'category' && isset($categories[$lRef])) {
                                            $lLabel = $categories[$lRef]->name;
                                        } elseif ($lType === 'collection' && isset($collections[$lRef])) {
                                            $lLabel = $collections[$lRef]->name;
                                        } else {
                                            $lLabel = ucfirst(str_replace('-', ' ', $lRef));
                                        }
                                    }

                                    $itemImage = '';
                                    if ($lType === 'category' && isset($categories[$lRef])) {
                                        $itemImage = $categories[$lRef]->image_url ?? $categories[$lRef]->banner_image_url ?? '';
                                    } elseif ($lType === 'collection' && isset($collections[$lRef])) {
                                        $itemImage = $collections[$lRef]->banner_image_url ?? '';
                                    }

                                    $sublinks[] = [
                                        'id' => $link['id'] ?? uniqid('link_'),
                                        'title' => $lLabel,
                                        'type' => $lType,
                                        'ref_id' => $lRef,
                                        'url' => $lUrl,
                                        'image_url' => $itemImage,
                                    ];
                                }
                            }

                            $groups[] = [
                                'id' => $block['id'] ?? uniqid('grp_'),
                                'type' => 'group',
                                'title' => $bTitle,
                                'image_url' => $bImage,
                                'items' => $sublinks,
                            ];
                        } elseif ($bType === 'image') {
                            $groups[] = [
                                'id' => $block['id'] ?? uniqid('img_'),
                                'type' => 'banner',
                                'title' => $block['label'] ?? '',
                                'image_url' => $block['image_url'] ?? '',
                                'link' => $block['link'] ?? '',
                                'items' => [],
                            ];
                        }
                    }
                }
            }

            $items[] = [
                'id' => $rawItem['id'] ?? uniqid('menu_'),
                'title' => $topLabel,
                'type' => $topType,
                'ref_id' => $topRefId,
                'link' => $topLink,
                'root_type' => $rawItem['root_type'] ?? '',
                'root_ref_id' => $rawItem['root_ref_id'] ?? '',
                'root_url' => $rawItem['root_url'] ?? '',
                'image_url' => $topImage,
                'groups' => $groups,
            ];
        }

        return $items;
    }

    /**
     * Get the live formatted menu from online store navbar settings.
     */
    public static function getFormattedExploreMenu(): array
    {
        $setting = ThemeSetting::where('group', 'navbar')->where('key', 'menu_structure')->first();
        $raw = $setting ? json_decode($setting->value, true) : null;
        return self::formatNavbarMenuForMobile(is_array($raw) ? $raw : null);
    }

    /**
     * Ensure that an API key exists and App Build is enabled.
     */
    protected function ensureBuildEnabled()
    {
        $apiKey = ThemeSetting::where('group', 'mobile_app')->where('key', 'api_key')->value('value');
        $buildEnabled = ThemeSetting::where('group', 'mobile_app')->where('key', 'build_enabled')->value('value') === '1';

        if (empty($apiKey) || !$buildEnabled) {
            abort(redirect()->route('admin.mobile-app.keys')
                ->with('error', 'Please generate API/Salt keys and enable App Build first to access this page.'));
        }
    }
}
