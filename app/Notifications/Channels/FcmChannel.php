<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Laravel\Firebase\Facades\Firebase;
use Throwable;

/**
 * A custom notification channel that sends a push notification to the
 * borrower's phone with Firebase Cloud Messaging (US-14).
 *
 * A notification uses it by returning FcmChannel::class from via() and
 * having a toFcm() method that returns ['title' => ..., 'body' => ..., 'data' => [...]].
 *
 * The app must keep working when Firebase isn't set up (no credentials file
 * on a teammate's laptop, no internet, ...). So instead of crashing, this
 * channel writes the notification to the log (storage/logs/laravel.log).
 * The in-app notifications page still works, because the "database"
 * channel saves every notification separately.
 */
class FcmChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        /** @var array{title: string, body: string, data?: array<string, string>} $message */
        $message = $notification->toFcm($notifiable);
        $token = $notifiable->routeNotificationFor('fcm', $notification);

        if (! $token) {
            Log::info('[FCM] Skipped: the user has no device token yet.', ['user_id' => $notifiable->id, ...$message]);

            return;
        }

        if (! self::isConfigured()) {
            Log::info('[FCM] Firebase is not configured, so the push notification was only logged.', ['user_id' => $notifiable->id, ...$message]);

            return;
        }

        try {
            Firebase::messaging()->send(
                CloudMessage::new()
                    ->withToken($token)
                    ->withNotification(['title' => $message['title'], 'body' => $message['body']])
                    // FCM data values must be strings.
                    ->withData(array_map('strval', $message['data'] ?? []))
            );
        } catch (Throwable $e) {
            // A failed push must never stop the other reminders from going out.
            Log::warning('[FCM] Sending failed: '.$e->getMessage(), ['user_id' => $notifiable->id]);
        }
    }

    /**
     * True when FIREBASE_CREDENTIALS points to an existing service-account file.
     */
    public static function isConfigured(): bool
    {
        $path = config('firebase.projects.'.config('firebase.default').'.credentials');

        if (! is_string($path) || $path === '') {
            return false;
        }

        // A relative path is relative to the project folder.
        $isAbsolute = str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path);

        return is_file($isAbsolute ? $path : base_path($path));
    }
}
