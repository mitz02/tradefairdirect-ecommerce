# Google OAuth Setup Guide

## Required .env Variables

Add these variables to your `.env` file for Google OAuth to work:

```env
# Google OAuth Configuration
GOOGLE_CLIENT_ID=your_google_client_id_here.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=your_google_client_secret_here
GOOGLE_REDIRECT_URI=http://localhost:8000/buyer/auth/google/callback
```

**For Production:**
```env
GOOGLE_REDIRECT_URI=https://yourdomain.com/buyer/auth/google/callback
```

## How to Get Google OAuth Credentials

1. **Go to Google Cloud Console**
   - Visit: https://console.cloud.google.com/
   - Create a new project or select an existing one

2. **Enable Google+ API**
   - Go to "APIs & Services" > "Library"
   - Search for "Google+ API" and enable it
   - Also enable "Google Identity Services API"

3. **Create OAuth 2.0 Credentials**
   - Go to "APIs & Services" > "Credentials"
   - Click "Create Credentials" > "OAuth client ID"
   - Choose "Web application"
   - Add Authorized redirect URIs:
     - `http://localhost:8000/buyer/auth/google/callback` (for local development)
     - `https://yourdomain.com/buyer/auth/google/callback` (for production)

4. **Copy Credentials**
   - Copy the Client ID and Client Secret
   - Add them to your `.env` file

## After Configuration

1. Clear config cache:
```bash
php artisan config:clear
php artisan cache:clear
```

2. Test the Google Sign-In button on the registration/login pages

## Notes

- The redirect URI must exactly match what you configure in Google Cloud Console
- Make sure your Laravel app URL matches the redirect URI domain
- For local development, use `http://localhost:8000` (or your local port)
- For production, use your actual domain with `https://`

