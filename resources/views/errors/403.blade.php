@include('errors.layout', [
  'statusCode' => '403',
  'title' => 'Access denied',
  'message' => 'You do not have permission to open this page.',
  'image' => 'assets/img/illustrations/errors/generic.png',
])
