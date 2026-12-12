<?php

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Http\Requests\UpdateBusinessRequest;
use Modules\Business\Models\Business;

class BusinessProfileController extends Controller
{
    public function show(Request $request): Response
    {
        $business = $this->resolveBusiness($request);
        Gate::authorize('view', $business);

        return Inertia::render('Business::Settings/BusinessProfile', [
            'business' => [
                'id' => $business->id,
                'code' => $business->code,
                'display_name' => $business->display_name,
                'legal_name' => $business->legal_name,
                'trading_name' => $business->trading_name,
                'description' => $business->description,
                'business_type' => $business->business_type,
                'cuisine_type' => $business->cuisine_type,
                'status' => $business->status,
                'logo_url' => $business->logo_path ? Storage::disk('public')->url($business->logo_path) : null,
                'phone_primary' => $business->phone_primary,
                'phone_secondary' => $business->phone_secondary,
                'email' => $business->email,
                'website' => $business->website,
                'address_line_1' => $business->address_line_1,
                'address_line_2' => $business->address_line_2,
                'city' => $business->city,
                'county' => $business->county,
                'postcode' => $business->postcode,
                'country' => $business->country,
                'legal_structure' => $business->legal_structure,
                'company_registration_number' => $business->company_registration_number,
                'vat_registered' => $business->vat_registered,
                'vat_number' => $business->vat_number,
                'vat_effective_date' => $business->vat_effective_date?->format('Y-m-d'),
                'currency' => $business->currency,
                'display_locale' => $business->display_locale,
                'timezone' => $business->timezone,
                'date_format' => $business->date_format,
                'time_format' => $business->time_format,
                'version' => $business->version,
                'updated_at' => $business->updated_at?->toIso8601String(),
            ],
        ]);
    }

    public function update(UpdateBusinessRequest $request): RedirectResponse
    {
        $business = $this->resolveBusiness($request);
        Gate::authorize('update', $business);

        if ((int) $request->validated('version') !== (int) $business->version) {
            return back()->withErrors([
                'version' => 'This business profile was updated by another administrator. Please refresh and review before saving.',
            ]);
        }

        $data = $request->validated();
        unset($data['version']);

        $business->fill($data);
        $business->version = $business->version + 1;
        $business->updated_by = $request->user()?->id;
        $business->save();

        return back()->with('status', 'Business profile updated.');
    }

    public function storeLogo(Request $request): RedirectResponse
    {
        $business = $this->resolveBusiness($request);
        Gate::authorize('update', $business);

        $request->validate([
            'logo' => ['required', 'file', 'mimetypes:image/png,image/jpeg,image/webp', 'max:2048'],
        ]);

        if ($business->logo_path) {
            Storage::disk('public')->delete($business->logo_path);
        }

        $path = $request->file('logo')->store("branding/{$business->id}", 'public');
        $business->logo_path = $path;
        $business->version = $business->version + 1;
        $business->updated_by = $request->user()?->id;
        $business->save();

        return back()->with('status', 'Logo updated.');
    }

    public function destroyLogo(Request $request): RedirectResponse
    {
        $business = $this->resolveBusiness($request);
        Gate::authorize('update', $business);

        if ($business->logo_path) {
            Storage::disk('public')->delete($business->logo_path);
            $business->logo_path = null;
            $business->version = $business->version + 1;
            $business->updated_by = $request->user()?->id;
            $business->save();
        }

        return back()->with('status', 'Logo removed.');
    }

    protected function resolveBusiness(Request $request): Business
    {
        return Business::query()->firstOrCreate(
            ['code' => 'DEFAULT'],
            [
                'display_name' => config('app.name', 'Restaurant POS'),
                'country' => 'United Kingdom',
                'legal_structure' => 'sole_trader',
                'currency' => 'GBP',
                'display_locale' => 'en-GB',
                'timezone' => 'Europe/London',
                'date_format' => 'DD/MM/YYYY',
                'time_format' => '24h',
                'created_by' => $request->user()?->id,
            ]
        );
    }
}
