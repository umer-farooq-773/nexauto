<x-layouts.auth page-title="GPS Tracker Devices" sub-title="Register devices and manage their API access.">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @if (session('issued_token'))
        <div class="alert alert-warning" role="alert">
            <strong>Copy this device token now.</strong> It is shown only once; rotating it will invalidate the previous token.
            <div class="mt-2"><code class="user-select-all">{{ session('issued_token') }}</code></div>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white"><strong>Register a tracker</strong></div>
        <div class="card-body">
            <form action="{{ route('tracker_device.store') }}" method="POST" class="row g-3">
                @csrf
                <div class="col-md-4">
                    <label for="device_id" class="form-label">Device ID</label>
                    <input id="device_id" name="device_id" value="{{ old('device_id') }}" class="form-control" maxlength="64" required>
                    @error('device_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-5">
                    <label for="name" class="form-label">Device name</label>
                    <input id="name" name="name" value="{{ old('name') }}" class="form-control" maxlength="120" required>
                    <div class="form-text">The device must send this exact value as <code>device_name</code>.</div>
                    @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">Register and generate token</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white"><strong>Registered trackers</strong></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Device</th>
                        <th>Status</th>
                        <th>Last seen</th>
                        <th>Latest position</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($devices as $device)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $device->name }}</div>
                                <code>{{ $device->device_id }}</code>
                                <form action="{{ route('tracker_device.update', $device) }}" method="POST" class="d-flex gap-2 mt-2">
                                    @csrf
                                    @method('PUT')
                                    <input name="name" value="{{ $device->name }}" class="form-control form-control-sm" maxlength="120" aria-label="Device name">
                                    <button class="btn btn-sm btn-outline-secondary" type="submit">Rename</button>
                                </form>
                            </td>
                            <td>
                                <span class="badge {{ $device->is_active ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $device->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>{{ $device->last_seen_at?->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s T') ?? 'Never' }}</td>
                            <td>
                                @if ($device->latestLocation?->gps_fix)
                                    {{ $device->latestLocation->latitude }}, {{ $device->latestLocation->longitude }}
                                    <div class="small text-muted">{{ ucfirst($device->latestLocation->source) }}</div>
                                @else
                                    <span class="text-muted">No GPS fix available</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                    <form action="{{ route('tracker_device.status', $device) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn btn-sm btn-outline-{{ $device->is_active ? 'warning' : 'success' }}" type="submit">
                                            {{ $device->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('tracker_device.rotate_token', $device) }}" method="POST" onsubmit="return confirm('Rotate this token? The current token will stop working immediately.');">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Rotate token</button>
                                    </form>
                                    @if (!$device->locations()->exists())
                                        <form action="{{ route('tracker_device.destroy', $device) }}" method="POST" onsubmit="return confirm('Delete this tracker?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No tracker devices registered yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($devices->hasPages())
            <div class="card-footer bg-white">{{ $devices->links() }}</div>
        @endif
    </div>
</x-layouts.auth>
