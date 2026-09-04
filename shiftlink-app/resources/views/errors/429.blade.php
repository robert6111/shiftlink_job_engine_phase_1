@include('errors.layout', [
    'title' => 'Too many attempts',
    'code' => '429',
    'icon' => 'clock',
    'heading' => 'Too many attempts',
    'body' => 'You have made a lot of requests in a short time, so ShiftLink TZ has paused them briefly. Wait a moment and try again.',
])
