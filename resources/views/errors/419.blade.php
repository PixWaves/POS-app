@include('errors.layout', [
  'statusCode' => '419',
  'title' => 'Session expired',
  'message' => 'Please refresh the page and try again.',
  'image' => 'assets/img/illustrations/errors/generic.png',
])
