@include('rider_activities.partials.activities_strip', [
  'projects' => $projects ?? collect(),
  'dubaiNow' => $dubaiNow ?? \App\Support\AppTimezone::now(\App\Support\AppTimezone::forCompany((int) (\App\Support\CompanyContext::id() ?? 0) ?: null)),
  'listRoute' => 'rider.liveactivities',
  'listRouteParams' => [],
  'importPageUrl' => $liveImportPageUrl ?? route('rider.live_activities_import_page'),
  'importTitlePrefix' => 'Import Live Activities',
])
