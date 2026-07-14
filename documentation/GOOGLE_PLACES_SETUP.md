# Google Places API Setup

The Malaysia-wide search uses **Places API (New) Text Search** from the PHP server. The website does not contain a fixed list of Malaysian workshops and does not pretend that sample database workshops are live Google results.

## What this provides

- Search by any Malaysian city, town, area or postcode.
- Real business names, addresses, Google ratings, review counts, opening status, phone details and Google Maps links when available.
- Only listings currently reported as `OPERATIONAL` by Google are shown.
- More-results paging when Google supplies a next-page token.
- Live details are not copied into MySQL. Appointment requests store only the Google place ID.

Google Text Search has a result limit and relevance ranking, so no third-party API can guarantee that one query returns every workshop in Malaysia. The system supports any Malaysian location and provides the live matches returned by Google for that search.

## 1. Create a Google Cloud project

1. Sign in to Google Cloud Console.
2. Create a new project, for example `DH Motorsport Workshop Finder`.
3. Select the new project.

## 2. Enable billing

Google Maps Platform requires a billing account even when your usage remains within any available monthly credit or no-cost threshold.

1. Open **Billing**.
2. Link a billing account to the project.
3. Set a budget and billing alerts so unexpected usage is visible.

## 3. Enable Places API (New)

1. Open **APIs & Services → Library**.
2. Search for **Places API (New)**.
3. Open it and click **Enable**.
4. Do not enable unused Maps APIs for this server-side implementation.

## 4. Create and restrict the API key

1. Open **APIs & Services → Credentials**.
2. Select **Create credentials → API key**.
3. Rename it, for example `DH Motorsport server Places key`.
4. Under **API restrictions**, select **Restrict key**.
5. Allow only **Places API (New)**.
6. For a server-side web-service key, Google recommends an IP-address application restriction when the hosting server has a stable public outbound IP.
7. InfinityFree shared hosting may not give you a dedicated stable outbound IP. At minimum, use the Places API restriction, set conservative quotas and monitor usage. A paid host with a stable server IP is safer for production.
8. Save the restriction.

Never place this key in JavaScript, HTML, screenshots, GitHub, or a public ZIP.

## 5. Add the key to the project

Open:

```text
config/google_places.php
```

Replace:

```php
'api_key' => 'PASTE_YOUR_GOOGLE_PLACES_API_KEY_HERE',
```

with:

```php
'api_key' => 'YOUR_REAL_RESTRICTED_API_KEY',
```

Save the file. Do not share the edited file publicly.

## 6. Database update

### Existing local database

If you already imported the previous project database, import this file once:

```text
database/upgrade_live_google_search.sql
```

It adds:

- `vehicles.custom_make`
- `vehicles.custom_model`
- the `Other` vehicle make
- `external_booking_requests`

Do not run the upgrade file twice because the columns already exist after the first run.

### New installation

For a clean installation, create an empty database and import:

```text
database/infinityfree.sql
```

The full file already contains all new columns and tables.

## 7. Test locally

1. Start Apache and MySQL in XAMPP.
2. Open the homepage.
3. Enter a location such as `Kuala Selangor`, `Kota Bharu`, `Johor Bahru`, `Kuching`, or a Malaysian postcode.
4. Select a service and priority.
5. Click **Search workshops**.
6. Confirm that results are labelled **Google Maps** and that **Open in Google Maps** opens the same business listing.
7. Try **More live results** when available.
8. Select **Request appointment** while logged out. The system should ask you to sign in or register.
9. After authentication, add or select a vehicle and submit a preferred appointment request.

## 8. Google Maps content rules implemented

- Google Maps content is visually separated and attributed.
- Google place content is requested live and sent with `Cache-Control: no-store`.
- The database stores only the Google place ID for appointment requests.
- Google place IDs may be stored; names, addresses, ratings, phone numbers and opening hours are not permanently copied.
- Google results are not displayed on an OpenStreetMap/Leaflet map. Each result links to its Google Maps listing.
- Public Privacy and Terms pages are included.

## 9. Troubleshooting

### “Google Places API setup is required”

The placeholder key is still present. Add the real restricted key.

### `REQUEST_DENIED`, `PERMISSION_DENIED`, or API not enabled

Confirm that:

- Places API (New) is enabled.
- Billing is linked.
- The key belongs to the same project.
- API restrictions allow Places API (New).
- Application restrictions are compatible with server-side web-service requests.

### No results

- Use a broader Malaysian location name.
- Check spelling.
- Try another related service.
- Clear rating, distance and open-now filters.
- Confirm the API has quota remaining.

### Search works in XAMPP but not InfinityFree

- Confirm PHP cURL or outbound HTTPS requests work.
- Check production error logs.
- Verify the key restriction does not allow only your home IP.
- Check Google Cloud API metrics for rejected requests.

## Official references

- Text Search (New): https://developers.google.com/maps/documentation/places/web-service/text-search
- Places policies: https://developers.google.com/maps/documentation/places/web-service/policies
- API key security: https://developers.google.com/maps/api-security-best-practices
