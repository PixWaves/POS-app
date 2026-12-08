@include('errors.layout', [
  'statusCode' => '500',
  'title' => 'Server error',
  'message' => 'The app ran into a problem while processing this request.',
  'image' => 'assets/img/illustrations/errors/500.png',
])
