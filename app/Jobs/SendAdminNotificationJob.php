<?php

namespace App\Jobs;

use App\Models\AdminNotification;
use App\Models\AdminNotificationLog;
use App\Models\FcmToken;
use App\Models\User;
use App\Services\FirebaseService;
use App\Services\MeetingStatsService;
use App\Services\NotificationTargetResolver;
use App\Services\NotificationTemplateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendAdminNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $notificationId) {}

    public function handle(
        FirebaseService $fcm,
        NotificationTargetResolver $resolver,
        MeetingStatsService $stats,
        NotificationTemplateRenderer $renderer
    ): void {
        $n = AdminNotification::query()->find($this->notificationId);
        if (!$n || $n->status === 'paused') return;

        $userIds = $resolver->userIds($n);
        if (empty($userIds)) return;

        $users = User::query()->whereIn('id', $userIds)->get(['id','name']);

        $tokenByUser = FcmToken::query()
            ->whereIn('user_id', $userIds)
            ->pluck('token', 'user_id');

        foreach ($users as $user) {
            $token = $tokenByUser[$user->id] ?? null;

            if (!$token) {
                AdminNotificationLog::create([
                    'admin_notification_id' => $n->id,
                    'user_id' => $user->id,
                    'result' => 'skipped',
                    'error' => 'No token',
                ]);

                Log::channel('admin_notifications')->info('Push skipped (no token)', [
                    'admin_notification_id' => $n->id,
                    'user_id' => $user->id,
                ]);

                continue;
            }

            $vars  = $stats->statsForUser($user, now());

            // ✅ Render placeholders in BOTH title and body
            $title = $renderer->render($n->title, $vars);
            $body  = $renderer->render($n->body_template, $vars);

            try {
                $fcm->send([
                    'token' => $token,
                    'notification' => [
                        'title' => $title,
                        'body'  => $body,
                    ],
                    'data' => [
                        'type' => 'admin_notification',
                        'notification_id' => (string) $n->id,
                    ],
                ]);

                AdminNotificationLog::create([
                    'admin_notification_id' => $n->id,
                    'user_id' => $user->id,
                    'token' => $token,
                    'result' => 'success',
                    'sent_at' => now(),
                ]);

                Log::channel('admin_notifications')->info('Push sent', [
                    'admin_notification_id' => $n->id,
                    'user_id' => $user->id,
                    'token_tail' => substr($token, -12),
                    'title' => $title,
                ]);
            } catch (\Throwable $e) {
                AdminNotificationLog::create([
                    'admin_notification_id' => $n->id,
                    'user_id' => $user->id,
                    'token' => $token,
                    'result' => 'failed',
                    'error' => $e->getMessage(),
                ]);

                Log::channel('admin_notifications')->error('Push failed', [
                    'admin_notification_id' => $n->id,
                    'user_id' => $user->id,
                    'token_tail' => substr($token, -12),
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $n->update([
            'last_sent_at' => now(),
            'status' => $n->send_once ? 'sent' : 'scheduled',
        ]);
    }
}
