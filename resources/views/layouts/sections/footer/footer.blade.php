@php
$containerFooter =
isset($configData['contentLayout']) && $configData['contentLayout'] === 'compact'
? 'container-xxl'
: 'container-fluid';
@endphp

<footer class="content-footer footer bg-footer-theme">
  <div class="{{ $containerFooter }}">
    <div class="footer-container d-flex align-items-center justify-content-between py-4 flex-md-row flex-column">
      <div class="text-body">
        &#169;
        <script>
          document.write(new Date().getFullYear());
        </script>
        Copyright {{ config('variables.templateName', 'NextGen Pro Kitchen Solution') }}. Developed by
        <a href="{{ !empty(config('variables.creatorUrl')) ? config('variables.creatorUrl') : 'https://pixwaves.com' }}" target="_blank" class="footer-link">
          {{ !empty(config('variables.creatorName')) ? config('variables.creatorName') : 'PIX Waves Private Limited' }}
        </a>
      </div>
      <div class="d-none d-lg-inline-block">
        <a href="https://pixwaves.com/contacts" target="_blank" class="footer-link">Support</a>
      </div>
    </div>
  </div>
</footer>
