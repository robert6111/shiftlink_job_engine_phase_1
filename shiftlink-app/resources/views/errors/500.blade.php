@include('errors.layout', [
    'title' => 'Something went wrong at our end',
    'code' => '500',
    'icon' => 'alert',
    'heading' => 'Something went wrong at our end',
    'body' => 'This is a fault on the ShiftLink TZ side, not something you did. It has been recorded and will be looked at. Please try again shortly.',
])
