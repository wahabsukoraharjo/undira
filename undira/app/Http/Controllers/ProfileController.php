<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function index() {
        $users = User::all();
        return view('profile', ['users' => $users]);
    }

    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        // Validate the photo
        $request->validate([
            'photo' => ['nullable', 'image', 'max:2048'], // 2MB Max
        ]);

        $user = $request->user();
        
        // Fill user data from the original request
        $user->fill($request->validated());

        // Handle the profile photo upload
        if ($request->hasFile('photo')) {
            // Delete old photo if it exists
            if ($user->profile_photo_path) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }

            // Store the new photo
            $photoPath = $this->storeResizedPhoto($request->file('photo'));
            $user->profile_photo_path = $photoPath;
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Store and resize the profile photo.
     */
    private function storeResizedPhoto($photo, $width = 256, $height = 256)
    {
        $filename = Str::random(40) . '.' . $photo->getClientOriginalExtension();
        $path = 'profile-photos/' . $filename;
        
        // Create image resource from uploaded file
        $image = null;
        $type = exif_imagetype($photo->getRealPath());
        switch ($type) {
            case IMAGETYPE_JPEG:
                $image = imagecreatefromjpeg($photo->getRealPath());
                break;
            case IMAGETYPE_PNG:
                $image = imagecreatefrompng($photo->getRealPath());
                break;
            case IMAGETYPE_GIF:
                $image = imagecreatefromgif($photo->getRealPath());
                break;
        }

        if (!$image) {
            return null; // Or handle error
        }

        // Create a new true color image
        $resizedImage = imagecreatetruecolor($width, $height);

        // Handle transparency for PNG
        if ($type == IMAGETYPE_PNG) {
            imagealphablending($resizedImage, false);
            imagesavealpha($resizedImage, true);
            $transparent = imagecolorallocatealpha($resizedImage, 255, 255, 255, 127);
            imagefilledrectangle($resizedImage, 0, 0, $width, $height, $transparent);
        }

        // Resize and crop
        $originalWidth = imagesx($image);
        $originalHeight = imagesy($image);
        $ratio = $originalWidth / $originalHeight;

        $srcX = 0;
        $srcY = 0;
        $srcWidth = $originalWidth;
        $srcHeight = $originalHeight;

        if ($ratio > 1) { // Wider than tall
            $srcWidth = $originalHeight;
            $srcX = ($originalWidth - $originalHeight) / 2;
        } else { // Taller than wide
            $srcHeight = $originalWidth;
            $srcY = ($originalHeight - $originalWidth) / 2;
        }

        imagecopyresampled($resizedImage, $image, 0, 0, $srcX, $srcY, $width, $height, $srcWidth, $srcHeight);

        // Get image data into a buffer
        ob_start();
        switch ($type) {
            case IMAGETYPE_JPEG:
                imagejpeg($resizedImage, null, 90);
                break;
            case IMAGETYPE_PNG:
                imagepng($resizedImage, null, 9);
                break;
            case IMAGETYPE_GIF:
                imagegif($resizedImage);
                break;
        }
        $imageData = ob_get_clean();

        // Store in Laravel's storage
        Storage::disk('public')->put($path, $imageData);

        // Free memory
        imagedestroy($image);
        imagedestroy($resizedImage);

        return $path;
    }


    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /**
     * Handle CSV upload for users.
     */
    public function uploadCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt'],
        ]);

        $file = $request->file('csv_file');
        $path = $file->getRealPath();

        // Open the file for reading
        if (($handle = fopen($path, 'r')) === false) {
            return Redirect::route('profile.view')->with('error', 'Failed to open the uploaded file.');
        }

        DB::beginTransaction();
        try {
            // Skip header row
            fgetcsv($handle);

            while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                // Assuming CSV format: name,email
                if (count($data) < 2) {
                    continue; // Skip malformed rows
                }

                $name = $data[0];
                $email = $data[1];

                User::updateOrCreate(
                    ['email' => $email],
                    [
                        'name' => $name,
                        'password' => Hash::make(Str::random(10)), // Assign a random password
                        'email_verified_at' => now(), // Optionally mark as verified
                    ]
                );
            }
            DB::commit();
            $status = 'csv-success';
        } catch (\Exception $e) {
            DB::rollBack();
            // Log the error message for debugging
            Log::error('CSV Upload Failed: ' . $e->getMessage());
            $status = 'csv-error';
        } finally {
            fclose($handle);
        }

        return Redirect::route('profile.view')->with('status', $status);
    }

    /**
     * Download users as CSV.
     */
    public function downloadCsv()
    {
        $response = new StreamedResponse(function () {
            // Open output stream
            $handle = fopen('php://output', 'w');

            // Add CSV headers
            fputcsv($handle, ['id', 'name', 'email', 'created_at', 'updated_at']);

            // Get all users
            User::chunk(200, function ($users) use ($handle) {
                foreach ($users as $user) {
                    // Add a new row with data
                    fputcsv($handle, [
                        $user->id,
                        $user->name,
                        $user->email,
                        $user->created_at,
                        $user->updated_at,
                    ]);
                }
            });

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="users.csv"',
        ]);

        return $response;
    }
}
