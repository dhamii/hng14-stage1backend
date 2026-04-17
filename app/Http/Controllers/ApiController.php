<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class ApiController extends Controller
{
    /**
     * POST /api/profiles
     * Create a new profile or return existing one (idempotency)
     */
    public function storeDetails(Request $request)
    {
        // Validate input
        if (!$request->filled('name')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Missing or empty name'
            ], 400);
        }

        $name = trim($request->input('name'));

        // Check for existing profile (idempotency)
        $existingProfile = Profile::where('name', $name)->first();
        if ($existingProfile) {
            return response()->json([
                'status' => 'success',
                'message' => 'Profile already exists',
                'data' => $this->formatProfile($existingProfile)
            ], 201);
        }

        try {
            // Call external APIs
            $genderizeData = $this->callGenderize($name);
            $agifyData = $this->callAgify($name);
            $nationalizeData = $this->callNationalize($name);

            // Validate responses
            if ($genderizeData === null) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Genderize returned an invalid response'
                ], 502);
            }

            if ($agifyData === null) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Agify returned an invalid response'
                ], 502);
            }

            if ($nationalizeData === null) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Nationalize returned an invalid response'
                ], 502);
            }

            // Process and store data
            $profile = Profile::create([
                'name' => $name,
                'gender' => $genderizeData['gender'],
                'gender_probability' => $genderizeData['probability'],
                'sample_size' => $genderizeData['count'],
                'age' => $agifyData['age'],
                'age_group' => $this->classifyAgeGroup($agifyData['age']),
                'country_id' => $nationalizeData['country_id'],
                'country_probability' => $nationalizeData['probability'],
            ]);

            return response()->json([
                'status' => 'success',
                'data' => $this->formatProfile($profile)
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Internal server error'
            ], 500);
        }
    }

    /**
     * GET /api/profiles/{id}
     * Retrieve a single profile by ID
     */
    public function getProfile($id)
    {
        $profile = Profile::find($id);

        if (!$profile) {
            return response()->json([
                'status' => 'error',
                'message' => 'Profile not found'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $this->formatProfile($profile)
        ], 200);
    }

    /**
     * GET /api/profiles
     * Retrieve all profiles with optional filters
     */
    public function getAllProfiles(Request $request)
    {
        $query = Profile::query();

        // Apply filters
        if ($request->filled('gender')) {
            $query->where('gender', strtolower($request->input('gender')));
        }

        if ($request->filled('country_id')) {
            $query->where('country_id', strtoupper($request->input('country_id')));
        }

        if ($request->filled('age_group')) {
            $query->where('age_group', strtolower($request->input('age_group')));
        }

        $profiles = $query->get();

        $data = $profiles->map(function ($profile) {
            return [
                'id' => $profile->id,
                'name' => $profile->name,
                'gender' => $profile->gender,
                'age' => $profile->age,
                'age_group' => $profile->age_group,
                'country_id' => $profile->country_id,
            ];
        });

        return response()->json([
            'status' => 'success',
            'count' => $profiles->count(),
            'data' => $data
        ], 200);
    }

    /**
     * DELETE /api/profiles/{id}
     * Delete a profile by ID
     */
    public function deleteProfile($id)
    {
        $profile = Profile::find($id);

        if (!$profile) {
            return response()->json([
                'status' => 'error',
                'message' => 'Profile not found'
            ], 404);
        }

        $profile->delete();

        return response()->noContent();
    }

    /**
     * Call Genderize API
     */
    private function callGenderize($name)
    {
        try {
            $response = Http::get('https://api.genderize.io', ['name' => $name])->json();

            // Validate response
            if (!isset($response['gender']) || $response['gender'] === null || !isset($response['count']) || $response['count'] == 0) {
                return null;
            }

            return [
                'gender' => $response['gender'],
                'probability' => $response['probability'] ?? 0,
                'count' => $response['count'],
            ];
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Call Agify API
     */
    private function callAgify($name)
    {
        try {
            $response = Http::get('https://api.agify.io', ['name' => $name])->json();

            // Validate response
            if (!isset($response['age']) || $response['age'] === null) {
                return null;
            }

            return [
                'age' => $response['age'],
            ];
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Call Nationalize API
     */
    private function callNationalize($name)
    {
        try {
            $response = Http::get('https://api.nationalize.io', ['name' => $name])->json();

            // Validate response
            if (!isset($response['country']) || empty($response['country'])) {
                return null;
            }

            // Get country with highest probability
            $countries = $response['country'];
            usort($countries, function ($a, $b) {
                return $b['probability'] <=> $a['probability'];
            });

            $topCountry = $countries[0];

            return [
                'country_id' => $topCountry['country_id'],
                'probability' => $topCountry['probability'],
            ];
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Classify age into age_group
     */
    private function classifyAgeGroup($age)
    {
        if ($age >= 0 && $age <= 12) {
            return 'child';
        } elseif ($age >= 13 && $age <= 19) {
            return 'teenager';
        } elseif ($age >= 20 && $age <= 59) {
            return 'adult';
        } else {
            return 'senior';
        }
    }

    /**
     * Format profile response
     */
    private function formatProfile($profile)
    {
        return [
            'id' => $profile->id,
            'name' => $profile->name,
            'gender' => $profile->gender,
            'gender_probability' => $profile->gender_probability,
            'sample_size' => $profile->sample_size,
            'age' => $profile->age,
            'age_group' => $profile->age_group,
            'country_id' => $profile->country_id,
            'country_probability' => $profile->country_probability,
            'created_at' => $profile->created_at->toIso8601String(),
        ];
    }
}
