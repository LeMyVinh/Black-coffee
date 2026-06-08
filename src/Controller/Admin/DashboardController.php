<?php
declare(strict_types=1);

namespace App\Controller\Admin;

class DashboardController extends AppController
{
    /**
     * Dashboard with date range filter + paginated daily revenue.
     *
     * Query params:
     *   from   - YYYY-MM-DD start date (default: 30 days ago)
     *   to     - YYYY-MM-DD end date (default: today)
     *   page   - pagination page (default: 1)
     */
    public function index()
    {
        $today = new \DateTimeImmutable('today');
        $defaultFrom = $today->sub(new \DateInterval('P29D'));

        $fromInput = (string)$this->request->getQuery('from', $defaultFrom->format('Y-m-d'));
        $toInput = (string)$this->request->getQuery('to', $today->format('Y-m-d'));

        try {
            $fromDate = new \DateTimeImmutable($fromInput);
        } catch (\Exception $e) {
            $fromDate = $defaultFrom;
            $fromInput = $defaultFrom->format('Y-m-d');
        }
        try {
            $toDate = new \DateTimeImmutable($toInput);
        } catch (\Exception $e) {
            $toDate = $today;
            $toInput = $today->format('Y-m-d');
        }

        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
            [$fromInput, $toInput] = [$toInput, $fromInput];
        }

        $rangeStart = $fromDate->format('Y-m-d 00:00:00');
        $rangeEnd = $toDate->format('Y-m-d 23:59:59');

        $stats = [
            'employees' => $this->fetchTable('Employees')->find()->count(),
            'products' => $this->fetchTable('Products')->find()->count(),
            'orders' => $this->fetchTable('Orders')->find()->count(),
            'reservations' => $this->fetchTable('Reservations')->find()->count(),
            'schedulesToday' => $this->fetchTable('Schedules')->find()
                ->where(['work_date' => date('Y-m-d')])
                ->count(),
            'attendanceToday' => $this->fetchTable('Attendance')->find()
                ->where(function ($exp) {
                    return $exp->between('check_in', date('Y-m-d 00:00:00'), date('Y-m-d 23:59:59'));
                })
                ->count(),
        ];

        $rangeOrders = $this->fetchTable('Orders')->find()
            ->select(['order_date', 'total_amount'])
            ->where(function ($exp) use ($rangeStart, $rangeEnd) {
                return $exp->between('order_date', $rangeStart, $rangeEnd);
            })
            ->orderAsc('order_date')
            ->all();

        $revenueDaily = [];
        $cursor = $fromDate;
        while ($cursor <= $toDate) {
            $revenueDaily[$cursor->format('Y-m-d')] = 0.0;
            $cursor = $cursor->add(new \DateInterval('P1D'));
        }

        $rangeOrderCount = 0;
        $rangeTotal = 0.0;
        foreach ($rangeOrders as $order) {
            if (!$order->order_date) {
                continue;
            }
            $date = new \DateTimeImmutable((string)$order->order_date);
            $amount = (float)$order->total_amount;
            $dayKey = $date->format('Y-m-d');
            if (isset($revenueDaily[$dayKey])) {
                $revenueDaily[$dayKey] += $amount;
                $rangeTotal += $amount;
                $rangeOrderCount++;
            }
        }

        $perPage = 10;
        $page = max(1, (int)$this->request->getQuery('page', 1));
        $totalDays = count($revenueDaily);
        $totalPages = max(1, (int)ceil($totalDays / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $revenueDailyDesc = array_reverse($revenueDaily, true);
        $revenuePaginated = array_slice($revenueDailyDesc, $offset, $perPage, true);

        $maxRevenue = $totalDays > 0 ? max($revenueDaily) : 0.0;

        $rangeSummary = [
            'from' => $fromInput,
            'to' => $toInput,
            'totalDays' => $totalDays,
            'totalOrders' => $rangeOrderCount,
            'totalRevenue' => $rangeTotal,
            'avgPerDay' => $totalDays > 0 ? $rangeTotal / $totalDays : 0.0,
            'avgPerOrder' => $rangeOrderCount > 0 ? $rangeTotal / $rangeOrderCount : 0.0,
        ];

        $pagination = [
            'page' => $page,
            'totalPages' => $totalPages,
            'perPage' => $perPage,
            'totalRows' => $totalDays,
        ];

        $bestSellers = $this->fetchTable('OrderDetails')->find()
            ->select([
                'product_id',
                'sold' => 'SUM(OrderDetails.quantity)',
                'product_name' => 'Products.name',
            ])
            ->contain(['Products', 'Orders'])
            ->where(function ($exp) use ($rangeStart, $rangeEnd) {
                return $exp->between('Orders.order_date', $rangeStart, $rangeEnd);
            })
            ->group(['OrderDetails.product_id', 'Products.name'])
            ->orderDesc('sold')
            ->limit(5)
            ->all();

        $this->set(compact(
            'stats',
            'revenuePaginated',
            'rangeSummary',
            'pagination',
            'maxRevenue',
            'bestSellers'
        ));
    }
}
