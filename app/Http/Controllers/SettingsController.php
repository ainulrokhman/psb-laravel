<?php

namespace App\Http\Controllers;

use App\Models\Settings;
use App\Helpers\SettingsHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

class SettingsController extends Controller
{
    /**
     * Display settings management page
     */
    public function index()
    {
        $settings = Settings::orderBy('group')->orderBy('key')->get();
        $groups = $settings->groupBy('group');
        $page_title = 'Pengaturan Sistem';

        return view('admin.settings', compact('settings', 'groups', 'page_title'));
    }

    /**
     * Update settings
     */
    public function update(Request $request)
    {
        $request->validate([
            'settings' => 'required|array',
            'settings.*.key' => 'required|string',
            'settings.*.value' => 'nullable',
            'settings.*.type' => 'required|in:string,number,boolean,json',
            'settings.*.group' => 'required|string',
            'settings.*.description' => 'nullable|string',
            'settings.*.is_public' => 'boolean',
            'logo_file' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'favicon_file' => 'nullable|image|mimes:ico,png,jpg,jpeg|max:1024',
            'background_file' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:5120'
        ]);

        try {
            // Handle file uploads
            if ($request->hasFile('logo_file')) {
                $logoFile = $request->file('logo_file');
                $logoFileName = 'logo.' . $logoFile->getClientOriginalExtension();
                $logoPath = public_path('assets/media/');

                // Create directory if it doesn't exist
                if (!file_exists($logoPath)) {
                    mkdir($logoPath, 0755, true);
                }

                // Move file to public/assets/media/
                $logoFile->move($logoPath, $logoFileName);
                $logoUrl = '/assets/media/' . $logoFileName;

                // Update logo_url setting
                Settings::updateOrCreate(
                    ['key' => 'logo_url'],
                    [
                        'value' => $logoUrl,
                        'type' => 'string',
                        'group' => 'theme',
                        'description' => 'URL logo aplikasi',
                        'is_public' => true
                    ]
                );
            }

            if ($request->hasFile('favicon_file')) {
                $faviconFile = $request->file('favicon_file');
                $faviconFileName = 'favicon.' . $faviconFile->getClientOriginalExtension();
                $faviconPath = public_path('assets/media/');

                // Create directory if it doesn't exist
                if (!file_exists($faviconPath)) {
                    mkdir($faviconPath, 0755, true);
                }

                // Move file to public/assets/media/
                $faviconFile->move($faviconPath, $faviconFileName);
                $faviconUrl = '/assets/media/' . $faviconFileName;

                // Update favicon_url setting
                Settings::updateOrCreate(
                    ['key' => 'favicon_url'],
                    [
                        'value' => $faviconUrl,
                        'type' => 'string',
                        'group' => 'theme',
                        'description' => 'URL favicon',
                        'is_public' => true
                    ]
                );
            }

            // Handle background image upload
            if ($request->hasFile('background_file')) {
                $backgroundFile = $request->file('background_file');
                $backgroundFileName = 'bg.jpg'; // Always use bg.jpg to replace existing
                $backgroundPath = public_path('assets/media/images/');

                // Create directory if it doesn't exist
                if (!file_exists($backgroundPath)) {
                    mkdir($backgroundPath, 0755, true);
                }

                // Remove old background if exists
                $oldBackgroundPath = $backgroundPath . 'bg.jpg';
                if (file_exists($oldBackgroundPath)) {
                    unlink($oldBackgroundPath);
                }

                // Move new file to public/assets/media/images/
                $backgroundFile->move($backgroundPath, $backgroundFileName);
                $backgroundUrl = '/assets/media/images/' . $backgroundFileName;

                // Update background_url setting
                Settings::updateOrCreate(
                    ['key' => 'background_url'],
                    [
                        'value' => $backgroundUrl,
                        'type' => 'string',
                        'group' => 'theme',
                        'description' => 'URL background login',
                        'is_public' => true
                    ]
                );
            }

            // Update other settings
            foreach ($request->settings as $settingData) {
                // Skip logo_url, favicon_url, and background_url if they were handled by file uploads
                if (($settingData['key'] === 'logo_url' && $request->hasFile('logo_file')) ||
                    ($settingData['key'] === 'favicon_url' && $request->hasFile('favicon_file')) ||
                    ($settingData['key'] === 'background_url' && $request->hasFile('background_file'))
                ) {
                    continue;
                }

                Settings::updateOrCreate(
                    ['key' => $settingData['key']],
                    [
                        'value' => $settingData['value'] ?? null,
                        'type' => $settingData['type'],
                        'group' => $settingData['group'],
                        'description' => $settingData['description'] ?? null,
                        'is_public' => $settingData['is_public'] ?? false
                    ]
                );
            }

            // Clear all settings cache
            Settings::clearCache();

            return redirect()->back()->with('success', 'Pengaturan berhasil diperbarui!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memperbarui pengaturan: ' . $e->getMessage());
        }
    }

    /**
     * Get single setting by key
     */
    public function getSetting($key)
    {
        $setting = Settings::where('key', $key)->first();

        if (!$setting) {
            return response()->json(['error' => 'Setting not found'], 404);
        }

        return response()->json([
            'key' => $setting->key,
            'value' => Settings::castValue($setting->value, $setting->type),
            'type' => $setting->type,
            'group' => $setting->group,
            'description' => $setting->description,
            'is_public' => $setting->is_public
        ]);
    }

    /**
     * Get public settings for API
     */
    public function getPublicSettings()
    {
        $settings = Settings::getPublic();
        $formattedSettings = [];

        foreach ($settings as $setting) {
            $formattedSettings[$setting->key] = Settings::castValue($setting->value, $setting->type);
        }

        return response()->json($formattedSettings);
    }

    /**
     * Get settings by group
     */
    public function getByGroup($group)
    {
        $settings = Settings::getByGroup($group);
        $formattedSettings = [];

        foreach ($settings as $setting) {
            $formattedSettings[$setting->key] = [
                'value' => Settings::castValue($setting->value, $setting->type),
                'description' => $setting->description,
                'is_public' => $setting->is_public
            ];
        }

        return response()->json($formattedSettings);
    }

    /**
     * Get application info for frontend
     */
    public function getAppInfo()
    {
        return response()->json([
            'app' => SettingsHelper::getAppSettings(),
            'theme' => SettingsHelper::getThemeSettings(),
            'payment' => SettingsHelper::getPaymentSettings(),
            'registration' => SettingsHelper::getRegistrationSettings(),
            'is_registration_open' => SettingsHelper::isRegistrationOpen(),
            'is_maintenance' => SettingsHelper::isMaintenanceMode()
        ]);
    }

    /**
     * Upload background image
     */
    public function uploadBackground(Request $request)
    {
        $request->validate([
            'background_file' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:5120'
        ]);

        try {
            $backgroundFile = $request->file('background_file');
            $backgroundFileName = 'bg.jpg'; // Always use bg.jpg to replace existing
            $backgroundPath = public_path('assets/media/images/');

            // Create directory if it doesn't exist
            if (!file_exists($backgroundPath)) {
                mkdir($backgroundPath, 0755, true);
            }

            // Remove old background if exists
            $oldBackgroundPath = $backgroundPath . 'bg.jpg';
            if (file_exists($oldBackgroundPath)) {
                unlink($oldBackgroundPath);
            }

            // Move new file to public/assets/media/images/
            $backgroundFile->move($backgroundPath, $backgroundFileName);
            $backgroundUrl = '/assets/media/images/' . $backgroundFileName;

            // Update background_url setting
            Settings::updateOrCreate(
                ['key' => 'background_url'],
                [
                    'value' => $backgroundUrl,
                    'type' => 'string',
                    'group' => 'theme',
                    'description' => 'URL background login',
                    'is_public' => true
                ]
            );

            // Clear cache
            Cache::forget('setting_background_url');

            return response()->json([
                'success' => true,
                'message' => 'Background berhasil diupload!',
                'background_url' => $backgroundUrl
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengupload background: ' . $e->getMessage()
            ], 500);
        }
    }
}
