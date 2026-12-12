<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        // $this->helpers = ['form', 'url'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        // $this->session = service('session');
    }

    /**
     * Narrow a query to the Year / Month picked on a list page (?year=2026&month=03), for the Excel reports.
     * Same meaning as the drop-downs on screen: Year only = that whole year, Month only = that month in every year.
     * Returns a word for the file name: "2026-03", "2026", "march" or "all".
     *
     * @param \CodeIgniter\Database\BaseBuilder $builder
     */
    protected function applyPeriod($builder, string $dateCol): string
    {
        $year  = (string) $this->request->getGet('year');
        $month = (string) $this->request->getGet('month');

        $year  = preg_match('/^\d{4}$/', $year) ? (int) $year : null;
        $month = preg_match('/^(0?[1-9]|1[0-2])$/', $month) ? (int) $month : null;

        if ($year && $month) {
            $from = sprintf('%04d-%02d-01', $year, $month);
            $builder->where($dateCol . ' >=', $from)->where($dateCol . ' <', date('Y-m-d', strtotime($from . ' +1 month')));

            return sprintf('%04d-%02d', $year, $month);
        }

        if ($year) {
            $builder->where($dateCol . ' >=', $year . '-01-01')->where($dateCol . ' <', ($year + 1) . '-01-01');

            return (string) $year;
        }

        if ($month) {
            $builder->where('MONTH(' . $dateCol . ')', $month);

            return strtolower(date('F', mktime(0, 0, 0, $month, 1)));
        }

        return 'all';
    }

    /** applyPeriod()'s result in words: "All dates", "November 2026", "Year 2026", "November, all years". */
    protected function periodLabel(string $period): string
    {
        return match (true) {
            $period === 'all'                               => 'All dates',
            (bool) preg_match('/^\d{4}-\d{2}$/', $period) => date('F Y', strtotime($period . '-01')),
            (bool) preg_match('/^\d{4}$/', $period)        => 'Year ' . $period,
            default                                         => ucfirst($period) . ', all years',
        };
    }

    /**
     * One page of a list (?q=&year=&month=&page=), so a list never sends thousands of rows to the browser.
     * The search box looks in $searchCols (LIKE), Year / Month work like applyPeriod(). 50 rows a page.
     * Returns [rows, pager]; pager = page, pages, total, from, to, filtered (true when q / year / month is set),
     * years (every year with records, for the Year drop-down; empty when there is no $dateCol).
     *
     * @param \CodeIgniter\Database\BaseBuilder $builder
     */
    protected function listPage($builder, ?string $dateCol, array $searchCols, int $perPage = 50, ?string $summarySelect = null): array
    {
        $years = [];
        if ($dateCol) {
            // the list's own query as a subquery, so Staff only get the years of their own slips
            $sql   = (clone $builder)->getCompiledSelect(false);
            $col   = substr($dateCol, strpos($dateCol, '.') + 1);
            $years = array_column(db_connect()->query("SELECT DISTINCT YEAR(t.{$col}) AS y FROM ({$sql}) t ORDER BY y DESC")->getResultArray(), 'y');
        }

        $q = trim((string) $this->request->getGet('q'));
        if ($q !== '') {
            $builder->groupStart();
            foreach ($searchCols as $c) {
                $builder->orLike($c, $q);
            }
            $builder->groupEnd();
        }
        $period = $dateCol ? $this->applyPeriod($builder, $dateCol) : 'all';

        // Totals for the summary cards over every filtered row (not just this page), e.g. "SUM(t.Qty) AS units".
        $summary = [];
        if ($summarySelect) {
            $sql     = (clone $builder)->getCompiledSelect(false);
            $summary = array_map('intval', db_connect()->query("SELECT {$summarySelect} FROM ({$sql}) t")->getRowArray() ?? []);
        }

        $total = $builder->countAllResults(false);   // false: keep the filters for the page query below
        $pages = max(1, (int) ceil($total / $perPage));
        $page  = min($pages, max(1, (int) $this->request->getGet('page')));
        $rows  = $builder->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();

        return [$rows, [
            'page' => $page, 'pages' => $pages, 'total' => $total, 'years' => $years, 'summary' => $summary,
            'scope' => $this->periodLabel($period) . ($q !== '' ? ', matching "' . $q . '"' : ''),   // what the summary counts, in words
            'from' => $total ? ($page - 1) * $perPage + 1 : 0, 'to' => ($page - 1) * $perPage + count($rows),
            'filtered' => $q !== '' || $period !== 'all',
        ]];
    }
}
