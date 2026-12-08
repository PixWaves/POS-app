@include('errors.layout', [
  'statusCode' => '404',
  'title' => 'Page not found',
  'message' => 'We could not find the page you are looking for.',
  'image' => 'assets/img/illustrations/errors/404.png',
])
