# Profile Intelligence Service API - Implementation Summary

## Overview
A complete Profile Intelligence Service API built with Laravel that integrates with external APIs to enrich user data and provide RESTful endpoints for managing profiles.

## ✅ Completed Features

### 1. External API Integration
- **Genderize.io**: Fetches gender and probability data
- **Agify.io**: Retrieves age information
- **Nationalize.io**: Gets country data with probabilities

### 2. Database Schema
- UUID v7 primary key for profiles
- Supports all required fields: name, gender, gender_probability, sample_size, age, age_group, country_id, country_probability
- Timestamps (created_at, updated_at) in UTC

### 3. RESTful Endpoints

#### POST /api/profiles
- **Purpose**: Create a new profile or return existing one (idempotency)
- **Request**: `{"name": "ella"}`
- **Success Response** (201):
  ```json
  {
    "status": "success",
    "data": {
      "id": "uuid-v7-id",
      "name": "ella",
      "gender": "female",
      "gender_probability": 0.99,
      "sample_size": 1234,
      "age": 46,
      "age_group": "adult",
      "country_id": "DRC",
      "country_probability": 0.85,
      "created_at": "2026-04-17T18:15:18Z"
    }
  }
  ```
- **Idempotency**: Returns existing profile with message if name already exists

#### GET /api/profiles/{id}
- **Purpose**: Retrieve a single profile by UUID
- **Success Response** (200): Full profile data
- **Error Response** (404): Profile not found

#### GET /api/profiles
- **Purpose**: Retrieve all profiles with optional case-insensitive filters
- **Query Parameters**:
  - `gender`: Filter by gender (case-insensitive)
  - `country_id`: Filter by country (case-insensitive)
  - `age_group`: Filter by age group (case-insensitive)
- **Example**: `/api/profiles?gender=male&country_id=NG&age_group=adult`
- **Success Response** (200):
  ```json
  {
    "status": "success",
    "count": 2,
    "data": [
      {
        "id": "uuid",
        "name": "name",
        "gender": "gender",
        "age": 25,
        "age_group": "adult",
        "country_id": "NG"
      }
    ]
  }
  ```

#### DELETE /api/profiles/{id}
- **Purpose**: Delete a profile by UUID
- **Success Response**: 204 No Content
- **Error Response** (404): Profile not found

### 4. Data Processing
- Age classification:
  - 0-12: **child**
  - 13-19: **teenager**
  - 20-59: **adult**
  - 60+: **senior**
- Country selection: Highest probability country from Nationalize
- Sample size: Renamed from "count" from Genderize API

### 5. Error Handling

#### Validation Errors
- **400 Bad Request**: Missing or empty name
- **404 Not Found**: Profile or resource not found

#### API Integration Errors (502)
- Genderize returns null gender or count=0
- Agify returns null age
- Nationalize returns no country data

#### Error Response Format
```json
{
  "status": "error",
  "message": "<error message>"
}
```

### 6. Idempotency
- Same name submitted multiple times returns existing profile
- Prevents duplicate records
- Returns 201 with "Profile already exists" message

### 7. Response Consistency
- All responses follow consistent JSON format
- Timestamps in ISO 8601 UTC format
- Proper HTTP status codes (201, 200, 204, 400, 404, 502)

## 📁 Files Modified/Created

1. **app/Models/Profile.php** - Updated with UUID support and fillable attributes
2. **app/Http/Controllers/ApiController.php** - Complete implementation of all endpoints
3. **routes/api.php** - All API routes configured
4. **database/migrations/2026_04_17_172424_create_profiles_table.php** - UUID v7 primary key

## 🧪 Test Results

All endpoints have been tested and verified:
- ✅ POST /api/profiles - Create profile
- ✅ POST /api/profiles - Idempotency
- ✅ GET /api/profiles - List all profiles
- ✅ GET /api/profiles?gender=male - Filter by gender
- ✅ GET /api/profiles?gender=male&age_group=senior - Multiple filters
- ✅ GET /api/profiles/{id} - Get single profile
- ✅ GET /api/profiles/{id} - 404 error handling
- ✅ DELETE /api/profiles/{id} - Delete profile
- ✅ POST /api/profiles - Missing name error handling

## 🚀 Running the API

```bash
# Start Laravel development server
php artisan serve --host=127.0.0.1 --port=8000

# Run migrations (if needed)
php artisan migrate

# Test endpoints
curl -X POST http://127.0.0.1:8000/api/profiles \
  -H "Content-Type: application/json" \
  -d '{"name": "ella"}'
```

## 📋 Implementation Details

- **Framework**: Laravel 13
- **Database**: Uses UUID v7 for profile IDs
- **API Clients**: Guzzle HTTP (built into Laravel)
- **Response Format**: JSON
- **Error Handling**: Comprehensive with proper HTTP status codes
- **Filtering**: Case-insensitive, multiple parameters supported
