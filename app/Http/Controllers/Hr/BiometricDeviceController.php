<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;

use App\Models\BiometricDevice;
use Illuminate\Http\Request;

class BiometricDeviceController extends Controller
{
    public function index(Request $request)
    {
        $query = BiometricDevice::query();
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(fn ($q) => $q->where('device_name', 'like', "%{$s}%")->orWhere('ip_address', 'like', "%{$s}%")->orWhere('location', 'like', "%{$s}%"));
        }
        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }
        $devices = $query->latest()->get();
        return view('hr.biometric_devices.index', compact('devices'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'device_name' => 'required|string|max:255',
            'ip_address' => 'required|ip',
            'port' => 'required|integer|min:1|max:65535',
            'serial_number' => 'nullable|string|max:100',
            'location' => 'nullable|string|max:255',
            'status' => 'required|in:active,inactive',
        ]);

        BiometricDevice::create($data);
        return back()->with('success', 'Biometric device added.');
    }

    public function update(Request $request, BiometricDevice $biometricDevice)
    {
        $data = $request->validate([
            'device_name' => 'required|string|max:255',
            'ip_address' => 'required|ip',
            'port' => 'required|integer|min:1|max:65535',
            'serial_number' => 'nullable|string|max:100',
            'location' => 'nullable|string|max:255',
            'status' => 'required|in:active,inactive',
        ]);

        $biometricDevice->update($data);
        return back()->with('success', 'Biometric device updated.');
    }

    public function sync(BiometricDevice $biometricDevice)
    {
        $biometricDevice->update(['last_synced_at' => now()]);
        return back()->with('success', 'Device "' . $biometricDevice->device_name . '" synced timestamp updated.');
    }

    public function destroy(BiometricDevice $biometricDevice)
    {
        $biometricDevice->delete();
        return back()->with('success', 'Biometric device deleted.');
    }
}

