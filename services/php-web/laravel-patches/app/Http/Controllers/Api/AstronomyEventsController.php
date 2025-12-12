<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AstronomyEventsController extends Controller
{
    public function fetchEvents(Request $request)
    {
        $body = $request->query('body', 'sun');
        $body = strtolower($body);
        if (!in_array($body, ['sun', 'moon'])) {
            $body = 'sun';
        }
        
        $lat  = (float) $request->query('lat', 38.775867);
        $lon  = (float) $request->query('lon', -84.39733);
        
        // Date and days are required
        $fromDate = $request->query('from_date');
        $days = max(1, min(366, (int) $request->query('days', 30)));

        // Validate coordinates
        if ($lat < -90 || $lat > 90) {
            return response()->json([
                'error' => 'Invalid latitude',
                'message' => 'Latitude must be between -90 and 90 degrees',
                'provided' => $lat
            ], 422);
        }
        
        if ($lon < -180 || $lon > 180) {
            return response()->json([
                'error' => 'Invalid longitude',
                'message' => 'Longitude must be between -180 and 180 degrees',
                'provided' => $lon
            ], 422);
        }

        // Validate that date is provided
        if (!$fromDate) {
            return response()->json([
                'error' => 'Missing date',
                'message' => 'from_date is required'
            ], 422);
        }

        // Validate date format and calculate to_date
        try {
            $from = \Carbon\Carbon::parse($fromDate)->toDateString();
            $to = \Carbon\Carbon::parse($fromDate)->addDays($days)->toDateString();
            $now = now('UTC')->toDateString();
            
            // Check that calculated to_date is not in the future
            if ($to > $now) {
                $to = $now;
                // Recalculate days if to_date was adjusted
                $days = \Carbon\Carbon::parse($from)->diffInDays($to);
            }
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Invalid date format',
                'message' => 'Date must be in YYYY-MM-DD format',
                'example' => '2020-12-20'
            ], 422);
        }

        $appId  = env('ASTRO_APP_ID', '');
        $secret = env('ASTRO_APP_SECRET', '');
        if ($appId === '' || $secret === '') {
            return response()->json([
                'error' => 'Missing ASTRO_APP_ID/ASTRO_APP_SECRET',
                'appId_length' => strlen($appId),
                'secret_length' => strlen($secret),
                'note' => 'Check environment variables in docker-compose.yml'
            ], 500);
        }

        $time = now('UTC')->format('H:i:s');
        $authString = base64_encode($appId . ':' . $secret);
        
        $url = 'https://api.astronomyapi.com/api/v2/bodies/events/' . urlencode($body) . '?' . http_build_query([
            'latitude'  => $lat,
            'longitude' => $lon,
            'from_date' => $from,
            'to_date'   => $to,
            'elevation' => 0,
            'time'      => $time,
            'output'    => 'rows',
        ]);
        
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Basic ' . $authString,
                'Content-Type: application/json',
                'Accept: application/json',
                'User-Agent: monolith-iss/1.0'
            ],
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_FOLLOWLOCATION => true,
        ]);
        
        $raw  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE) ?: 0;
        $err  = curl_error($ch);
        curl_close($ch);
        
        if ($raw === false || $code >= 400) {
            $errorData = json_decode($raw, true);
            $errorMsg = $errorData['message'] ?? ($err ?: "HTTP " . $code);
            
            $validationErrors = [];
            if (isset($errorData['errors']) && is_array($errorData['errors'])) {
                foreach ($errorData['errors'] as $err) {
                    $field = $err['path'][0] ?? 'unknown';
                    $message = $err['message'] ?? 'Validation error';
                    $validationErrors[$field] = $message;
                }
            }
            
            return response()->json([
                'error' => $errorMsg,
                'code' => $code,
                'raw' => $raw,
                'validation_errors' => $validationErrors,
                'app_id_preview' => substr($appId, 0, 8) . '...',
                'note' => $code === 422 ? 'Validation error: Check your input parameters (latitude: -90 to 90, longitude: -180 to 180)' : 'AstronomyAPI request failed.',
                'hint' => $code === 422 ? 'Ensure latitude is between -90 and 90, longitude is between -180 and 180' : 'Verify 1) Origin in Dashboard = http://localhost:8080, 2) App is active, 3) Credentials are correct.',
                'docs' => 'https://docs.astronomyapi.com/'
            ], $code >= 400 ? $code : 500);
        }
        
        $json = json_decode($raw, true);
        $response = $json ?? ['raw' => $raw];
        $response['_debug'] = [
            'api_key_works' => true,
            'request_successful' => true,
            'table_has_rows' => isset($response['data']['rows']) && count($response['data']['rows']) > 0,
            'events_found' => isset($response['data']['rows']) && count($response['data']['rows']) > 0 && 
                              array_reduce($response['data']['rows'], fn($carry, $item) => $carry || (isset($item['events']) && count($item['events']) > 0), false),
            'note' => 'API key is working. Check `events_found` for actual events. If false, try: 1) Different date range, 2) Different body (Sun/Moon), 3) Different coordinates',
            'request_params' => [
                'body' => $body,
                'from_date' => $from,
                'to_date' => $to,
                'lat' => $lat,
                'lon' => $lon,
                'elevation' => 0,
                'time' => $time,
                'output' => 'rows',
            ]
        ];
        
        return response()->json($response);
    }

    public function getAuthString()
    {
        $appId  = env('ASTRO_APP_ID', '');
        $secret = env('ASTRO_APP_SECRET', '');
        if ($appId === '' || $secret === '') {
            return response()->json(['error' => 'Missing credentials'], 500);
        }
        
        $authString = base64_encode($appId . ':' . $secret);
        return response()->json(['auth_string' => $authString]);
    }
}

