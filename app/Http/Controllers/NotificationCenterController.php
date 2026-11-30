<?php

namespace App\Http\Controllers;

use App\Helpers\Currency;
use App\Models\NotificationRule;
use App\Models\UserNotification;
use App\Services\Notifications\NotificationTypeRegistry;
use App\Support\CompanyContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationCenterController extends Controller
{
    public function index(Request $request, string $company_slug, NotificationTypeRegistry $registry)
    {
        $filter = (string) $request->get('filter', '');

        $query = UserNotification::query()
            ->where('user_id', Auth::id())
            ->latest();

        if ($filter === 'dismissed') {
            $query->whereNotNull('dismissed_at');
        } else {
            $query->undismissed();
            if ($filter === 'unread') {
                $query->unread();
            } elseif ($filter === 'read') {
                $query->whereNotNull('read_at');
            }
        }

        if ($type = $request->get('type')) {
            $query->where('type', $type);
        }

        if ($severity = $request->get('severity')) {
            $query->where('severity', $severity);
        }

        $notifications = $query->paginate(25)->withQueryString();

        $typeLabels = [];
        foreach ($registry->all() as $typeKey => $def) {
            $typeLabels[$typeKey] = (string) ($def['label'] ?? $typeKey);
        }

        return view('notifications.index', compact('notifications', 'typeLabels'));
    }

    public function unreadCount(string $company_slug)
    {
        $count = UserNotification::query()
            ->where('user_id', Auth::id())
            ->unread()
            ->count();

        return response()->json(['count' => $count]);
    }

    public function dropdown(string $company_slug)
    {
        $notifications = UserNotification::query()
            ->where('user_id', Auth::id())
            ->undismissed()
            ->latest()
            ->limit(10)
            ->get();

        $unread = UserNotification::query()
            ->where('user_id', Auth::id())
            ->unread()
            ->count();

        return response()->json([
            'unread' => $unread,
            'items' => $notifications->map(fn (UserNotification $n) => $this->serialize($n))->values(),
        ]);
    }

    /**
     * Undismissed titles for rules that have Display Banner enabled.
     * Items leave the banner only when dismissed (read alone does not remove them).
     */
    public function banners(string $company_slug)
    {
        $companyId = (int) (CompanyContext::id() ?? 0);
        if ($companyId <= 0) {
            return response()->json(['items' => []]);
        }

        $bannerTypeKeys = NotificationRule::query()
            ->where('company_id', $companyId)
            ->where('enabled', true)
            ->get(['id', 'type_key', 'config'])
            ->filter(function (NotificationRule $rule) {
                $config = is_array($rule->config) ? $rule->config : [];

                return ! empty($config['display_banner']);
            })
            ->pluck('type_key')
            ->map(fn ($key) => (string) $key)
            ->unique()
            ->values()
            ->all();

        if ($bannerTypeKeys === []) {
            return response()->json(['items' => []]);
        }

        $items = UserNotification::query()
            ->where('user_id', Auth::id())
            ->where('company_id', $companyId)
            ->undismissed()
            ->whereIn('type', $bannerTypeKeys)
            ->latest()
            ->limit(25)
            ->get()
            ->map(fn (UserNotification $n) => $this->serialize($n))
            ->values();

        return response()->json(['items' => $items]);
    }

    public function markRead(Request $request, string $company_slug, UserNotification $notification)
    {
        $this->authorizeNotification($notification);
        $notification->markAsRead();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['ok' => true]);
        }

        if ($notification->action_url) {
            return redirect($notification->action_url);
        }

        $data = is_array($notification->data) ? $notification->data : [];
        if (! empty($data['delete_request_id'])) {
            return redirect()->route('settings-panel.delete-requests.index', [
                'search' => $data['delete_request_id'],
            ]);
        }

        return back();
    }

    public function markAllRead(string $company_slug)
    {
        UserNotification::query()
            ->where('user_id', Auth::id())
            ->unread()
            ->update(['read_at' => now()]);

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', __('All notifications marked as read.'));
    }

    public function dismissAll(string $company_slug)
    {
        $now = now();
        $userId = Auth::id();

        UserNotification::query()
            ->where('user_id', $userId)
            ->undismissed()
            ->whereNull('read_at')
            ->update([
                'dismissed_at' => $now,
                'read_at' => $now,
            ]);

        UserNotification::query()
            ->where('user_id', $userId)
            ->undismissed()
            ->update([
                'dismissed_at' => $now,
            ]);

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json(['ok' => true]);
        }

        return redirect()
            ->route('notifications.index')
            ->with('success', __('All notifications dismissed.'));
    }

    public function dismiss(string $company_slug, UserNotification $notification)
    {
        $this->authorizeNotification($notification);
        $notification->dismiss();

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }

    private function authorizeNotification(UserNotification $notification): void
    {
        if ((int) $notification->user_id !== (int) Auth::id()) {
            abort(403);
        }
    }

    private function serialize(UserNotification $n): array
    {
        $data = is_array($n->data) ? $n->data : [];
        $actionMode = $data['action_mode'] ?? null;
        if ($actionMode === null && is_string($n->type) && str_starts_with($n->type, 'cheques.')) {
            $actionMode = 'modal';
        }
        $actionMode = $actionMode ?: 'navigate';

        $actionUrl = $n->action_url;
        if (is_string($actionUrl) && $actionUrl !== '' && ! str_starts_with($actionUrl, 'http')) {
            $actionUrl = url($actionUrl);
        }

        return [
            'id' => $n->id,
            'type' => $n->type,
            'title' => $n->title,
            'body' => $n->body,
            'severity' => $n->severity ?? 'info',
            'action_url' => $actionUrl,
            'action_mode' => $actionMode,
            'action_size' => $data['action_size'] ?? ($actionMode === 'modal' ? 'xl' : null),
            'action_title' => $data['action_title'] ?? ($actionMode === 'modal' ? ($n->title ?: 'Details') : null),
            'source_type' => $n->source_type,
            'source_id' => $n->source_id,
            'read_at' => $n->read_at?->toIso8601String(),
            'created_at' => $n->created_at?->toIso8601String(),
            'is_unread' => $n->isUnread(),
            'mark_read_url' => route('notifications.read', $n),
            'mark_dismiss_url' => route('notifications.dismiss', $n),
            'banner' => $this->bannerCardPayload($n, $data),
        ];
    }

    /**
     * Structured fields for the navbar bulletin chips (cheque alerts design).
     *
     * @param  array<string, mixed>  $data
     * @return array{text:string,badge:string,tone:string}|null
     */
    private function bannerCardPayload(UserNotification $n, array $data): ?array
    {
        if (! is_string($n->type) || ! str_starts_with($n->type, 'cheques.')) {
            return null;
        }

        $number = trim((string) ($data['cheque_number'] ?? ''));
        if ($number === '') {
            $number = $n->source_id ? '#'.$n->source_id : '';
        }

        $currency = (string) ($data['currency'] ?? Currency::code((int) $n->company_id));
        $amount = array_key_exists('amount', $data)
            ? number_format((float) $data['amount'], 2)
            : null;

        $text = $amount !== null
            ? "Cheque {$number} - {$currency} {$amount}"
            : (string) ($n->title ?: "Cheque {$number}");

        [$badge, $tone] = $this->chequeBannerBadge($n->type, $data, (string) ($n->severity ?? 'info'));

        return [
            'text' => $text,
            'badge' => $badge,
            'tone' => $tone,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0:string,1:string}
     */
    private function chequeBannerBadge(string $type, array $data, string $severity): array
    {
        if ($type === 'cheques.due_soon') {
            $days = (int) ($data['days_before'] ?? -1);
            if ($days === 0) {
                return ['DUE TODAY', 'critical'];
            }
            if ($days === 1) {
                return ['DUE TOMORROW', 'warning'];
            }
            if ($days > 1) {
                return ['DUE IN '.$days.' DAYS', 'info'];
            }
        }

        if ($type === 'cheques.overdue') {
            $interval = (string) ($data['remind_interval'] ?? 'once');
            if ($interval === 'every_3_days') {
                return ['OVERDUE REMINDER', 'critical'];
            }
            if ($interval === 'weekly') {
                return ['WEEKLY REMINDER', 'critical'];
            }
            if ($interval === 'monthly') {
                return ['MONTHLY REMINDER', 'critical'];
            }

            return ['OVERDUE', 'critical'];
        }

        $tone = in_array($severity, ['critical', 'warning', 'danger'], true) ? $severity : 'info';
        if ($tone === 'danger') {
            $tone = 'critical';
        }

        return [strtoupper(str_replace(['cheques.', '_'], ['', ' '], $type)), $tone];
    }
}
