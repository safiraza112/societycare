<?php

namespace App\Services;

use App\Enums\ComplaintStatus;
use App\Enums\UserRole;
use App\Models\Complaint;
use App\Models\Feedback;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Live reporting queries (GROUP BY aggregations) that feed the admin dashboard
 * charts. SQL is written for MySQL; equivalent expressions are used on SQLite so
 * the automated test-suite can run in memory.
 */
class AnalyticsService
{
    protected function driver(): string
    {
        return DB::connection()->getDriverName();
    }

    protected function monthExpr(string $column): string
    {
        return $this->driver() === 'sqlite'
            ? "strftime('%Y-%m', $column)"
            : "DATE_FORMAT($column, '%Y-%m')";
    }

    protected function hoursBetweenExpr(string $from, string $to): string
    {
        return $this->driver() === 'sqlite'
            ? "((julianday($to) - julianday($from)) * 24)"
            : "(TIMESTAMPDIFF(MINUTE, $from, $to) / 60)";
    }

    public function summary(): array
    {
        $byStatus = Complaint::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $avgHours = Complaint::query()
            ->whereNotNull('resolved_at')
            ->selectRaw('AVG('.$this->hoursBetweenExpr('created_at', 'resolved_at').') as avg_hours')
            ->value('avg_hours');

        return [
            'total' => (int) $byStatus->sum(),
            'open' => (int) collect(ComplaintStatus::activeValues())->sum(fn ($s) => $byStatus[$s] ?? 0),
            'pending' => (int) ($byStatus[ComplaintStatus::Pending->value] ?? 0),
            'in_progress' => (int) ($byStatus[ComplaintStatus::InProgress->value] ?? 0),
            'resolved_month' => Complaint::whereNotNull('resolved_at')->where('resolved_at', '>=', now()->startOfMonth())->count(),
            'unassigned' => Complaint::where('status', ComplaintStatus::Pending->value)->whereNull('assigned_to')->count(),
            'urgent_open' => Complaint::active()->where('priority', 'urgent')->count(),
            'duplicates' => Complaint::where('is_duplicate', true)->count(),
            'avg_resolution_hours' => $avgHours !== null ? round((float) $avgHours, 1) : null,
            'avg_rating' => ($r = Feedback::avg('rating')) !== null ? round((float) $r, 2) : null,
            'pending_approvals' => User::pendingApproval()->count(),
        ];
    }

    public function byCategory(): array
    {
        return DB::table('complaints')
            ->join('categories', 'categories.id', '=', 'complaints.category_id')
            ->whereNull('complaints.deleted_at')
            ->select('categories.name as label', DB::raw('COUNT(*) as total'))
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['label' => $r->label, 'total' => (int) $r->total])
            ->all();
    }

    public function byStatus(): array
    {
        $counts = Complaint::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(ComplaintStatus::cases())
            ->map(fn (ComplaintStatus $s) => ['key' => $s->value, 'label' => $s->label(), 'total' => (int) ($counts[$s->value] ?? 0)])
            ->all();
    }

    /** Block-wise hotspots: total and still-open complaints per location. */
    public function byLocation(int $limit = 10): array
    {
        $active = "'".implode("','", ComplaintStatus::activeValues())."'";

        return DB::table('complaints')
            ->join('locations', 'locations.id', '=', 'complaints.location_id')
            ->whereNull('complaints.deleted_at')
            ->select(
                'locations.name as label',
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN complaints.status IN ($active) THEN 1 ELSE 0 END) as open_total"),
            )
            ->groupBy('locations.id', 'locations.name')
            ->orderByDesc('total')
            ->limit($limit)
            ->get()
            ->map(fn ($r) => ['label' => $r->label, 'total' => (int) $r->total, 'open' => (int) $r->open_total])
            ->all();
    }

    /** Duplicate / repeat report frequency per category. */
    public function duplicatesByCategory(): array
    {
        return DB::table('complaints')
            ->join('categories', 'categories.id', '=', 'complaints.category_id')
            ->whereNull('complaints.deleted_at')
            ->where('complaints.is_duplicate', true)
            ->select('categories.name as label', DB::raw('COUNT(*) as total'))
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['label' => $r->label, 'total' => (int) $r->total])
            ->all();
    }

    /** Original complaints that attracted the most repeat reports. */
    public function mostRepeated(int $limit = 5)
    {
        return Complaint::query()
            ->with(['category', 'location'])
            ->whereHas('duplicates')
            ->withCount('duplicates')
            ->orderByDesc('duplicates_count')
            ->limit($limit)
            ->get();
    }

    /** Submitted vs resolved per month for the last N months. */
    public function monthlyTrend(int $months = 6): array
    {
        $start = now()->startOfMonth()->subMonths($months - 1);

        $submitted = Complaint::query()
            ->where('created_at', '>=', $start)
            ->selectRaw($this->monthExpr('created_at').' as ym, COUNT(*) as total')
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $resolved = Complaint::query()
            ->whereNotNull('resolved_at')
            ->where('resolved_at', '>=', $start)
            ->selectRaw($this->monthExpr('resolved_at').' as ym, COUNT(*) as total')
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $rows = [];
        for ($i = 0; $i < $months; $i++) {
            $month = $start->copy()->addMonths($i);
            $key = $month->format('Y-m');
            $rows[] = [
                'label' => Carbon::parse($month)->locale(app()->getLocale())->translatedFormat('M Y'),
                'submitted' => (int) ($submitted[$key] ?? 0),
                'resolved' => (int) ($resolved[$key] ?? 0),
            ];
        }

        return $rows;
    }

    /** Staff performance: workload, resolutions, average resolution time and rating. */
    public function staffPerformance(): array
    {
        $active = "'".implode("','", ComplaintStatus::activeValues())."'";
        $hours = $this->hoursBetweenExpr('c.created_at', 'c.resolved_at');

        $rows = DB::table('users as u')
            ->leftJoin('complaints as c', function ($join) {
                $join->on('c.assigned_to', '=', 'u.id')->whereNull('c.deleted_at');
            })
            ->where('u.role', UserRole::Staff->value)
            ->select(
                'u.id', 'u.name', 'u.designation',
                DB::raw('COUNT(c.id) as assigned_total'),
                DB::raw("SUM(CASE WHEN c.status IN ($active) THEN 1 ELSE 0 END) as open_total"),
                DB::raw('SUM(CASE WHEN c.resolved_at IS NOT NULL THEN 1 ELSE 0 END) as resolved_total'),
                DB::raw("AVG(CASE WHEN c.resolved_at IS NOT NULL THEN $hours END) as avg_hours"),
            )
            ->groupBy('u.id', 'u.name', 'u.designation')
            ->orderByDesc('resolved_total')
            ->get();

        $ratings = Feedback::query()
            ->whereNotNull('staff_id')
            ->select('staff_id', DB::raw('AVG(rating) as avg_rating'), DB::raw('COUNT(*) as reviews'))
            ->groupBy('staff_id')
            ->get()
            ->keyBy('staff_id');

        return $rows->map(fn ($r) => [
            'id' => $r->id,
            'name' => $r->name,
            'designation' => $r->designation,
            'assigned' => (int) $r->assigned_total,
            'open' => (int) $r->open_total,
            'resolved' => (int) $r->resolved_total,
            'avg_hours' => $r->avg_hours !== null ? round((float) $r->avg_hours, 1) : null,
            'avg_rating' => isset($ratings[$r->id]) ? round((float) $ratings[$r->id]->avg_rating, 2) : null,
            'reviews' => isset($ratings[$r->id]) ? (int) $ratings[$r->id]->reviews : 0,
        ])->all();
    }

    public function byPriority(): array
    {
        return Complaint::active()
            ->select('priority', DB::raw('COUNT(*) as total'))
            ->groupBy('priority')
            ->pluck('total', 'priority')
            ->map(fn ($v) => (int) $v)
            ->all();
    }
}
