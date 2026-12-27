<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LogoRequest;
use App\Http\Requests\ThemeRequest;
use App\Http\Resources\SettingResource;
use App\Models\AppSetting;
use App\Services\ImageStorage;

class SettingController extends Controller
{
    public function show(): SettingResource
    {
        return SettingResource::make(AppSetting::current());
    }

    public function updateTheme(ThemeRequest $request): SettingResource
    {
        $settings = AppSetting::current();
        $settings->update($request->validated());

        return SettingResource::make($settings);
    }

    public function updateLogo(LogoRequest $request, ImageStorage $images): SettingResource
    {
        $settings = AppSetting::current();
        $settings->update(['logo_path' => $images->replace($settings->logo_path, $request->file('logo'), 'branding')]);

        return SettingResource::make($settings);
    }

    public function destroyLogo(ImageStorage $images): SettingResource
    {
        $settings = AppSetting::current();
        $images->delete($settings->logo_path);
        $settings->update(['logo_path' => null]);

        return SettingResource::make($settings);
    }
}
