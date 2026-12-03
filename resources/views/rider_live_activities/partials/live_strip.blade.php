@include('rider_activities.partials.activities_strip', [
  'projects' => $projects ?? collect(),
  'dubaiNow' => $dubaiNow ?? now('Asia/Dubai'),
  'listRoute' => 'rider.liveactivities',
  'listRouteParams' => [],
  'importPageUrl' => $liveImportPageUrl ?? route('rider.live_activities_import_page'),
  'importTitlePrefix' => 'Import Live Activities',
])
