<?php

namespace App\Http\Controllers\ConsumerPortal;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\User;

class ConsumerProfileController extends ConsumerBaseController
{
    public function edit()
    {
        /** @var User $user */
        $user = Auth::guard('consumer')->user();

        return view('consumer.profile.edit', compact('user'));
    }

    public function update(Request $request)
    {
        $this->assertConsumerRole();

        /** @var User $user */
        $user = Auth::guard('consumer')->user();

        $request->validate([
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'], // 2MB
        ]);

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');

            try {
                $binary = $this->resizeToMax($file->getPathname(), 512);

                $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $ext = 'jpg';
                }

                $uid = (string) $user->getKey();
                $filename = 'avatars/' . $uid . '-' . time() . '.' . $ext;

                Storage::disk('public')->put($filename, $binary);

                $oldPath = (string) $user->getAttribute('profile_photo_path');
                if ($oldPath !== '') {
                    try {
                        Storage::disk('public')->delete($oldPath);
                    } catch (\Throwable $e) {
                        // ignore cleanup errors
                    }
                }

                $user->setAttribute('profile_photo_path', $filename);
                $user->save();
            } catch (\Throwable $e) {
                // Fallback: store original if resize fails
                $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
                $uid = (string) $user->getKey();
                $filename = 'avatars/' . $uid . '-' . time() . '.' . $ext;
                $path = $file->storeAs('avatars', basename($filename), 'public');

                $oldPath = (string) $user->getAttribute('profile_photo_path');
                if ($oldPath !== '') {
                    try {
                        Storage::disk('public')->delete($oldPath);
                    } catch (\Throwable $e2) {
                        // ignore cleanup errors
                    }
                }

                $user->setAttribute('profile_photo_path', $path);
                $user->save();
            }
        }

        return redirect()->route('consumer.profile.edit')->with('success', 'Profile photo updated.');
    }

    /**
     * Resize an image file (on disk) to a max bounding box of $max x $max.
     * Returns the resized image as binary data, preserving transparency for PNG/WebP.
     */
    private function resizeToMax(string $path, int $max): string
    {
        $info = @getimagesize($path);
        if (!$info || !isset($info[0], $info[1], $info[2])) {
            return (string) file_get_contents($path);
        }
        [$w, $h, $type] = $info;
        if ($w <= 0 || $h <= 0) {
            return (string) file_get_contents($path);
        }

        $scale = min(1.0, $max / max($w, $h));
        $nw = (int) round($w * $scale);
        $nh = (int) round($h * $scale);

        // no resize needed
        if ($nw === $w && $nh === $h) {
            return (string) file_get_contents($path);
        }

        switch ($type) {
            case IMAGETYPE_JPEG:
                $src = @imagecreatefromjpeg($path);
                $format = 'jpeg';
                break;
            case IMAGETYPE_PNG:
                $src = @imagecreatefrompng($path);
                $format = 'png';
                break;
            case IMAGETYPE_WEBP:
                if (function_exists('imagecreatefromwebp')) {
                    $src = @imagecreatefromwebp($path);
                    $format = 'webp';
                } else {
                    $src = @imagecreatefromstring((string) file_get_contents($path));
                    $format = 'jpeg';
                }
                break;
            default:
                $src = @imagecreatefromstring((string) file_get_contents($path));
                $format = 'jpeg';
                break;
        }

        if (!$src) {
            return (string) file_get_contents($path);
        }

        $dst = imagecreatetruecolor($nw, $nh);

        if (in_array($format, ['png', 'webp'], true)) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefilledrectangle($dst, 0, 0, $nw, $nh, $transparent);
        }

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        if ($format === 'png') {
            imagepng($dst, null, 6);
        } elseif ($format === 'webp' && function_exists('imagewebp')) {
            imagewebp($dst, null, 85);
        } else {
            imagejpeg($dst, null, 85);
        }
        imagedestroy($dst);
        imagedestroy($src);

        return (string) ob_get_clean();
    }
}