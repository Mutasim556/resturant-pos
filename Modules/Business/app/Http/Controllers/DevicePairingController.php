<?php

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Services\DeviceRegistrationService;

class DevicePairingController extends Controller
{
    public function __construct(
        protected DeviceRegistrationService $deviceService
    ) {}

    public function show(): Response
    {
        return Inertia::render('Business::Devices/Register');
    }

    public function pair(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pairing_code' => ['required', 'string', 'min:6', 'max:16'],
        ]);

        $result = $this->deviceService->submitPairingCode($validated['pairing_code'], [
            'platform' => $request->header('Sec-CH-UA-Platform') ?: 'Web',
            'browser_name' => $request->userAgent() ? substr($request->userAgent(), 0, 60) : 'Browser',
        ]);

        return back()
            ->with('registration_id', $result['registration']->id)
            ->with('registration_status', 'pending_approval')
            ->withCookie(cookie(
                'device_client_proof',
                $result['client_proof'],
                15,
                '/',
                null,
                $request->isSecure(),
                true,
                false,
                'Lax'
            ));
    }

    public function complete(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'registration_id' => ['required', 'string', 'max:26'],
        ]);

        $clientProof = (string) $request->cookie('device_client_proof', '');
        $rawCredential = $this->deviceService->completeRegistration($validated['registration_id'], $clientProof);

        return back()
            ->with('registration_status', 'completed')
            ->withCookie(cookie(
                'device_credential',
                $rawCredential,
                60 * 24 * 365,
                '/',
                null,
                $request->isSecure(),
                true,
                false,
                'Lax'
            ));
    }
}
