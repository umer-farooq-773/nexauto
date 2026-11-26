# GPS Tracker API v1

## Provision a device

The ingestion API does not require a user login. It does require a registered, active tracker and its bearer token. After migrations are applied, authorized staff can manage devices in the signed-in application at `/my-account/tracker-devices`. Registering or rotating a device shows its new token once. Copy it to the device's protected configuration; the database stores only a Laravel password hash in `tracker_devices.token_hash`.

This management screen is protected by the `manage_tracker_devices` permission, granted to the admin and super-admin roles by the permission migration. A device with location history cannot be deleted from this screen; deactivate it to preserve the records.

For local API testing, seed the demo tracker without using the management screen:

```text
php artisan db:seed --class=TrackerDeviceSeeder
```

The seeder is restricted to local/testing environments, creates or resets `EDEN-TRACKER-001`, and prints its bearer token. Its default token is `local-only-eden-tracker-demo-token-change-me`; you can override it with `TRACKER_DEMO_TOKEN` in your local `.env`. Do not use this demo token in production.

## Send a location

`POST /api/v1/tracker/location`

Headers:

```text
Content-Type: application/json
Accept: application/json
Authorization: Bearer <DEVICE_TOKEN>
```

Example body:

```json
{
  "device_id": "EDEN-TRACKER-001",
  "device_name": "Eden Demo Tracker",
  "latitude": 33.499453,
  "longitude": 73.058562,
  "altitude_m": 508.4,
  "speed_kmh": 42.5,
  "satellites": 16,
  "hdop": 1.7,
  "gps_fix": true,
  "source": "simulated",
  "recorded_at": "2026-11-26T09:30:00+05:00"
}
```

`device_id` identifies the registered row; the bearer token is checked against that row's stored hash. `device_name` must also exactly match the registered name. This catches device configuration mismatches; the name is not secret and is not a replacement for the token. If an administrator renames a device, update the device's configured `device_name` too. A live device should send `source: "live"`; prototype data should send `source: "simulated"` and remain labeled that way in any UI.

When `gps_fix` is false, send `latitude`, `longitude`, and `altitude_m` as `null`. `speed_kmh`, `satellites`, and `hdop` may be null if unavailable. `recorded_at` must include a timezone; the API converts it to UTC for storage. `received_at` is set by the server.

Example curl request (replace the URL and token):

```sh
curl -X POST "https://YOUR-DOMAIN.com/api/v1/tracker/location" \
  -H "Authorization: Bearer YOUR_DEVICE_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  --data '{"device_id":"EDEN-TRACKER-001","device_name":"Eden Demo Tracker","latitude":33.499453,"longitude":73.058562,"altitude_m":508.4,"speed_kmh":42.5,"satellites":16,"hdop":1.7,"gps_fix":true,"source":"simulated","recorded_at":"2026-11-26T09:30:00+05:00"}'
```

Successful requests create a new `tracker_locations` history row and update `tracker_devices.last_seen_at` in one transaction. The response is HTTP 201:

```json
{
  "success": true,
  "message": "Location received",
  "device_id": "EDEN-TRACKER-001",
  "received_at": "2026-11-26T04:30:01+00:00"
}
```

## Validation and responses

- `401`: unknown or inactive device, missing token, or token mismatch.
- `415`: request is not JSON.
- `422`: invalid or incomplete payload, including out-of-range coordinates or a position supplied with `gps_fix: false`.
- `429`: IP has exceeded the route's 120-request-per-minute limit.
- `201`: location saved.

The endpoint accepts HTTPS only in production deployment. Configure the web server with a valid TLS certificate and do not expose the Laravel development server directly to the internet. Keep device tokens out of URLs, source control, screenshots, and request logs. The IP rate limit is an additional control; bearer-token authentication remains the device-level check.
