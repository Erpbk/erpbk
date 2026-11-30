<?php

namespace App\DataTables;

use App\Helpers\Common;
use App\Models\RiderEmails;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Services\DataTable;

class RiderEmailsDataTable extends DataTable
{
    /**
     * Build DataTable class.
     *
     * @param  mixed  $query  Results from query() method.
     * @return \Yajra\DataTables\DataTableAbstract
     */
    public function dataTable($query)
    {
        $dataTable = new EloquentDataTable($query);
        $dataTable->addColumn('created_at', function (RiderEmails $row) {
            return Common::DateTimeFormat($row->created_at);
        });

        $dataTable->editColumn('mail_to', function (RiderEmails $row) {
            return e((string) ($row->mail_to ?? '—'));
        });

        $dataTable->editColumn('subject', function (RiderEmails $row) {
            $subject = trim((string) ($row->subject ?? ''));

            return e($subject !== '' ? $subject : '—');
        });

        $dataTable->addColumn('action', 'rider_emails.datatables_actions');
        $dataTable->rawColumns(['action']);

        return $dataTable;
    }

    /**
     * Get query source of dataTable.
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function query(RiderEmails $model)
    {
        $query = $model->newQuery();
        if (! empty($this->rider_id)) {
            $query->where('rider_id', $this->rider_id);
        }

        return $query->orderByDesc('id');
    }

    /**
     * Optional method if you want to use html builder.
     *
     * @return \Yajra\DataTables\Html\Builder
     */
    public function html()
    {
        return $this->builder()
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->addAction(['width' => '90px', 'printable' => false, 'title' => 'Action'])
            ->parameters([
                'dom' => "<'row'<'col-md-12'tr>>" .
                    "<'row rider-inv-pager mt-3'<'col-md-5'il><'col-md-7'p>>",
                'stateSave' => false,
                'ordering' => true,
                'order' => [[2, 'desc']],
                'pageLength' => 50,
                'lengthMenu' => [[20, 50, 100, -1], [20, 50, 100, 'All']],
                'autoWidth' => false,
                'buttons' => [],
                'language' => [
                    'processing' => '<div class="rider-dt-spinner"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading…</span></div></div>',
                    'emptyTable' => 'No emails sent for this rider yet',
                    'zeroRecords' => 'No matching emails found',
                    'lengthMenu' => '_MENU_',
                    'info' => 'Showing _START_-_END_ of _TOTAL_ emails',
                    'infoEmpty' => 'Showing 0 emails',
                    'paginate' => [
                        'previous' => '‹ Previous',
                        'next' => 'Next ›',
                    ],
                ],
                'initComplete' => 'function () {
                    if (typeof window.onRiderEmailsReady === "function") {
                        window.onRiderEmailsReady(this.api());
                    }
                }',
            ]);
    }

    /**
     * Get columns.
     *
     * @return array
     */
    protected function getColumns()
    {
        return [
            'mail_to' => ['title' => 'Mail To', 'className' => 'text-start'],
            'subject' => ['title' => 'Subject', 'className' => 'text-start'],
            'created_at' => ['title' => 'Sent At', 'className' => 'text-start'],
        ];
    }

    /**
     * Get filename for export.
     */
    protected function filename(): string
    {
        return 'rider_emails_datatable_' . time();
    }
}
