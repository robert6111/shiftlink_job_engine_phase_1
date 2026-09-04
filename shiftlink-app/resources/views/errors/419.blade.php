@include('errors.layout', [
    'title' => 'Your session expired',
    'code' => '419',
    'icon' => 'refresh',
    'heading' => 'Your session expired',
    'body' => 'For security, a form is only valid for a limited time. Nothing was saved. Go back, reload the page and submit it again.',
])
