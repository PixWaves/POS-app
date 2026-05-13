<!-- BEGIN: Vendor JS-->

@vite(['resources/assets/vendor/libs/jquery/jquery.js', 'resources/assets/vendor/libs/popper/popper.js', 'resources/assets/vendor/js/bootstrap.js', 'resources/assets/vendor/libs/node-waves/node-waves.js'])

@if ($configData['hasCustomizer'])
  @vite('resources/assets/vendor/libs/pickr/pickr.js')
@endif

@vite(['resources/assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js', 'resources/assets/vendor/libs/hammer/hammer.js', 'resources/assets/vendor/js/menu.js'])
@vite(['resources/assets/vendor/libs/sweetalert2/sweetalert2.js'])

@yield('vendor-script')
<!-- END: Page Vendor JS-->

<!-- BEGIN: Theme JS-->
@vite(['resources/assets/js/main.js'])
<!-- END: Theme JS-->

<!-- Pricing Modal JS-->
@stack('pricing-script')
<!-- END: Pricing Modal JS-->

@php
  $sweetAlertPayload = null;

  if (session('success')) {
      $sweetAlertPayload = ['icon' => 'success', 'title' => session('success')];
  } elseif (session('error')) {
      $sweetAlertPayload = ['icon' => 'error', 'title' => 'Error', 'text' => session('error')];
  } elseif (session('warning')) {
      $sweetAlertPayload = ['icon' => 'warning', 'title' => 'Warning', 'text' => session('warning')];
  } elseif ($errors->any()) {
      $sweetAlertPayload = [
          'icon' => 'error',
          'title' => 'Please fix the form',
          'html' => '<ul class="text-start mb-0 ps-3">' . collect($errors->all())->map(fn ($error) => '<li>' . e($error) . '</li>')->implode('') . '</ul>',
      ];
  }
@endphp

@if ($sweetAlertPayload)
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      if (!window.Swal) return;

      const payload = @json($sweetAlertPayload);

      window.Swal.fire({
        ...payload,
        toast: false,
        position: 'center',
        showConfirmButton: true
      });
    });
  </script>
@endif

<!-- BEGIN: Page JS-->
@yield('page-script')
<!-- END: Page JS-->

<!-- app JS -->
@vite(['resources/js/app.js'])
<!-- END: app JS-->
