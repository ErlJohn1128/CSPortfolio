<?php

namespace App\Http\Middleware;

use App\Services\ProfileImages;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * How Profile Upload Processing Works
 *
 * When students upload profile images through direct uploads (like S3), the images
 * are stored temporarily in the browser session with metadata. This middleware
 * intercepts requests marked with 'staged' slots (profile_photo, desktop_1-6).
 *
 * It validates that the staged slots exist and are legitimate, downloads the
 * temporary uploaded files from cloud storage, creates local UploadedFile objects
 * for Laravel form validation, and attaches them to the request. The finally block
 * ensures all temporary files are cleaned up after the request completes, whether
 * the request succeeded or failed.
 */
class ProcessProfileUploads
{
    public function __construct(private ProfileImages $images) {}

    /*
        Handle an incoming request before going to Controllers.

        Checks if any profile images were staged for upload. If yes:
        1. Validates the staged slot selections
        2. Downloads temporary files from cloud storage
        3. Creates UploadedFile objects for the request
        4. Passes the request to the controller
        5. Cleans up all temporary files (always, via finally)
    */
    public function handle(Request $request, Closure $next): Response
    {
        /*
            Define all valid image slots a user can upload
        */
        $slots = [
            'profile_photo', 'desktop_1', 'desktop_2', 'desktop_3',
            'desktop_4', 'desktop_5', 'desktop_6',
        ];

        /*
            Defines the base rule for the outer 'staged' array.

            Expects a 'staged' input that is either:
            - Null (no images being staged)
            - An array with keys limited to the defined slots above

            Example valid input:
            'staged' => [
                'profile_photo' => '1',
                'desktop_1' => '1',
            ]
        */
        $rules = [
            'staged' => ['nullable', 'array:'.implode(',', $slots)],
        ];

        /*
            Adds a new validation rule for each slot (e.g., 'staged.desktop_1').

            For each slot that appears in $staged, the value must be exactly '1'.
            This is a flag indicating "this slot has a staged image ready for processing".

            The 'sometimes' rule means: "only validate this if the key exists"
            The 'required' rule means: "if it exists, it must have a value"
            The Rule::in(['1']) means: "the value must be exactly the string '1'"
        */
        foreach ($slots as $slot) {
            $rules['staged.'.$slot] = ['sometimes', 'required', Rule::in(['1'])];
        }

        /*
            Validate only the 'staged' input from $request and store the clean result.

            This stores just the slot flags (the '1' values), not the actual image files.
            If validation fails, an exception is thrown before we get here.
            If no 'staged' input is provided, $validated['staged'] is null.
        */
        $validated = $request->validate($rules);
        $staged = $validated['staged'] ?? [];

        /*
            If no images are staged for upload, skip processing and move to next middleware/controller
        */
        if ($staged === []) {
            return $next($request);
        }

        /*
            Ensure we're using direct uploads (e.g., S3) not local storage.
            If not configured for direct uploads, abort with 422 Unprocessable Entity.
        */
        abort_unless($this->images->usesDirectUploads(), 422);

        /*
            Initialize arrays to track:
            - $temporaryFiles: Local temp file paths to delete later
            - $temporaryObjects: Remote object paths to delete from cloud storage
            - $stagedFiles: Laravel UploadedFile objects to attach to the request
        */
        $temporaryFiles = [];
        $temporaryObjects = [];
        $stagedFiles = [];

        try {
            /*
                Process each staged slot one by one
            */
            foreach (array_keys($staged) as $slot) {
                /*
                    Retrieve the upload metadata from the session.

                    When a user uploads via the browser, the file is stored temporarily
                    in cloud storage and the metadata (path, mime type, expiration) is
                    saved in the session at 'profile_uploads.{slot_name}'.
                */
                $upload = $request->session()->get('profile_uploads.'.$slot);

                /*
                    Validate the upload metadata for security:
                    1. Must be an array (not null, not a string)
                    2. User ID must match the current user (can't process another user's upload)
                    3. Upload must not be expired (timestamp must still be in the future)

                    If any check fails, throw a validation error with a user-friendly message
                */
                if (! is_array($upload) || ($upload['user_id'] ?? null) !== $request->user()->getKey() || ($upload['expires_at'] ?? 0) < now()->timestamp) {
                    throw ValidationException::withMessages([(string) $slot => 'The uploaded image has expired. Please select it again.']);
                }

                /*
                    Store the remote object path for cleanup later (in the finally block).
                    This path is used to delete the file from cloud storage after request completes.
                */
                $temporaryObjects[$slot] = $upload['path'];

                /*
                    Download the temporary file from cloud storage to a local temp file.

                    This is necessary because Laravel form validation and file processing
                    expect local UploadedFile objects. The file won't be large (images only),
                    so keeping it in memory/temp is acceptable.
                */
                $contents = $this->images->downloadTemporary($upload['path'], (string) $slot);

                /*
                    Create a temporary file on disk using PHP's temp directory.

                    tempnam() creates a unique filename with 'profile-upload-' prefix
                    Returns the full path like: /tmp/profile-upload-abc123
                */
                $path = tempnam(sys_get_temp_dir(), 'profile-upload-');
                if ($path === false) {
                    throw new RuntimeException('Unable to create a temporary image file.');
                }

                /*
                    Track this temp file so we can delete it later in the finally block
                */
                $temporaryFiles[] = $path;

                /*
                    Write the downloaded image contents to the temporary file.

                    This creates the actual file on disk that Laravel will use for validation
                    and processing. If writing fails, an error is thrown.
                */
                if (file_put_contents($path, $contents) === false) {
                    throw new RuntimeException('Unable to save a temporary image file.');
                }

                /*
                    Determine the file extension based on MIME type.

                    Maps:
                    - image/jpeg → jpg
                    - image/png → png
                    - image/webp → webp
                    - anything else → error

                    This ensures the UploadedFile has the correct extension for validation
                */
                $extension = match ($upload['mime']) {
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                    default => throw new RuntimeException('Unsupported image MIME type: '.$upload['mime']),
                };

                /*
                    Create a Laravel UploadedFile object from the temporary file.

                    Parameters:
                    - $path: Full path to the temp file on disk
                    - 'image.' . $extension: Filename (e.g., 'image.jpg')
                    - $upload['mime']: MIME type (e.g., 'image/jpeg')
                    - null: No error (this is a successful upload)
                    - true: Mark as "test mode" so Laravel knows it's a temp file (won't move it)

                    This UploadedFile object will be treated by Laravel like a normal HTTP upload
                */
                $file = new UploadedFile($path, 'image.'.$extension, $upload['mime'], null, true);

                /*
                    Map the file to the correct request input name for the controller.

                    - profile_photo → 'profile_photo' (matches form input name)
                    - desktop_1 → 'previews[desktop_1]' (array notation for multiple items)

                    This allows the controller to access files using the standard
                    $request->file('profile_photo') or $request->file('previews.desktop_1')
                */
                if ($slot === 'profile_photo') {
                    $stagedFiles['profile_photo'] = $file;
                } else {
                    $stagedFiles['previews['.$slot.']'] = $file;
                }
            }

            /*
                Attach all processed UploadedFile objects to the request.

                The controller can now access them via:
                $request->attribute('profile_staged_files')

                These files are ready for Laravel's file validation rules
            */
            $request->attributes->set('profile_staged_files', $stagedFiles);

            /*
                Pass the request to the next middleware/controller with the staged files attached
            */
            return $next($request);
        } finally {
            /*
                ALWAYS clean up temporary files, whether the request succeeded or failed.

                The finally block runs regardless of:
                - Successful file processing
                - Validation errors
                - Runtime exceptions
                - Controller errors

                This ensures we never leave orphaned temp files on disk
            */
            foreach ($temporaryFiles as $path) {
                /*
                    Delete each temporary file from the local filesystem.

                    Check that it still exists before trying to delete.
                    Log a warning if deletion fails (but don't throw an error,
                    since we're already in cleanup mode).
                */
                if (is_file($path) && ! unlink($path)) {
                    Log::warning('Failed to remove a temporary profile image.');
                }
            }

            /*
                Clean up the uploaded files from cloud storage.

                For each slot that was processed, delete the remote temporary file
                from cloud storage (e.g., from S3). Also remove the metadata from
                the session so it can't be reused.
            */
            foreach ($temporaryObjects as $slot => $path) {
                /*
                    Remove the metadata from the session.

                    This prevents someone from trying to reuse the same upload
                    by modifying their session. After this request completes,
                    the upload metadata is gone.
                */
                $request->session()->forget('profile_uploads.'.$slot);

                /*
                    Delete the temporary file from cloud storage.

                    Try to delete, but catch any exceptions that might occur
                    (network issues, file already deleted, permissions, etc).

                    Report the exception via Laravel's exception reporter,
                    but don't throw it. We want cleanup to complete even if
                    some deletions fail.
                */
                try {
                    $this->images->deleteTemporary($path);
                } catch (Throwable $exception) {
                    report($exception);
                }
            }
        }
    }
}
