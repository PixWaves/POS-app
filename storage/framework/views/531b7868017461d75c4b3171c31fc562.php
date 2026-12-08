<!-- BEGIN: Vendor JS-->

<?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/libs/jquery/jquery.js', 'resources/assets/vendor/libs/popper/popper.js', 'resources/assets/vendor/js/bootstrap.js', 'resources/assets/vendor/libs/node-waves/node-waves.js']); ?>

<?php if($configData['hasCustomizer']): ?>
  <?php echo app('Illuminate\Foundation\Vite')('resources/assets/vendor/libs/pickr/pickr.js'); ?>
<?php endif; ?>

<?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js', 'resources/assets/vendor/libs/hammer/hammer.js', 'resources/assets/vendor/js/menu.js']); ?>
<?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/libs/sweetalert2/sweetalert2.js']); ?>

<?php echo $__env->yieldContent('vendor-script'); ?>
<!-- END: Page Vendor JS-->

<!-- BEGIN: Theme JS-->
<?php echo app('Illuminate\Foundation\Vite')(['resources/assets/js/main.js']); ?>
<!-- END: Theme JS-->

<!-- Pricing Modal JS-->
<?php echo $__env->yieldPushContent('pricing-script'); ?>
<!-- END: Pricing Modal JS-->

<?php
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
?>

<?php if($sweetAlertPayload): ?>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      if (!window.Swal) return;

      const payload = <?php echo json_encode($sweetAlertPayload, 15, 512) ?>;

      window.Swal.fire({
        ...payload,
        toast: false,
        position: 'center',
        showConfirmButton: true
      });
    });
  </script>
<?php endif; ?>

<script>
  document.addEventListener('focusout', function (event) {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || input.readOnly || input.disabled) {
      return;
    }

    const isMoney = input.classList.contains('js-money')
      || input.getAttribute('inputmode') === 'decimal'
      || input.getAttribute('step') === '0.01';

    if (!isMoney) {
      return;
    }

    const raw = String(input.value || '').replace(/,/g, '').trim();
    if (raw === '') {
      return;
    }

    const parsed = parseFloat(raw);
    if (Number.isNaN(parsed)) {
      return;
    }

    input.value = (Math.round((parsed + Number.EPSILON) * 100) / 100).toFixed(2);
  }, true);
</script>

<!-- BEGIN: Page JS-->
<?php echo $__env->yieldContent('page-script'); ?>
<!-- END: Page JS-->

<!-- app JS -->
<?php echo app('Illuminate\Foundation\Vite')(['resources/js/app.js']); ?>
<!-- END: app JS-->

<?php if(auth()->guard()->check()): ?>
  <script>
    (() => {
      const timeoutMs = <?php echo e((int) config('session.inactivity_timeout', 600) * 1000); ?>;
      const keepAliveUrl = <?php echo json_encode(route('session.keep-alive'), 15, 512) ?>;
      const expireUrl = <?php echo json_encode(route('session.expire'), 15, 512) ?>;
      const expiredRedirectUrl = <?php echo json_encode(route('session.expired'), 15, 512) ?>;
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
      const nativeFetch = window.fetch.bind(window);
      let timer;
      let lastKeepAlive = 0;

      const submitExpiry = () => {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = expireUrl;
        form.innerHTML = `<input type="hidden" name="_token" value="${csrfToken}">`;
        document.body.appendChild(form);
        form.submit();
      };

      const scheduleExpiry = () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(submitExpiry, timeoutMs);
      };

      const recordActivity = (notifyServer = true) => {
        scheduleExpiry();

        const now = Date.now();
        if (!notifyServer || now - lastKeepAlive < 60000) return;

        lastKeepAlive = now;
        nativeFetch(keepAliveUrl, {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
          }
        }).then(response => {
          if (response.status === 401) window.location.assign(expiredRedirectUrl);
        }).catch(() => {});
      };

      ['click', 'keydown', 'pointerdown', 'touchstart'].forEach(eventName => {
        document.addEventListener(eventName, () => recordActivity(true), { passive: true });
      });

      window.fetch = (...args) => {
        recordActivity(false);
        return nativeFetch(...args).then(response => {
          if (response.status === 401 && response.headers.get('content-type')?.includes('application/json')) {
            response.clone().json().then(payload => {
              if (payload?.code === 'SESSION_EXPIRED') window.location.assign(expiredRedirectUrl);
            }).catch(() => {});
          }
          return response;
        });
      };

      const nativeXhrSend = window.XMLHttpRequest?.prototype.send;
      if (nativeXhrSend) {
        window.XMLHttpRequest.prototype.send = function(...args) {
          recordActivity(false);
          return nativeXhrSend.apply(this, args);
        };
      }

      scheduleExpiry();
    })();
  </script>
<?php endif; ?>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/layouts/sections/scripts.blade.php ENDPATH**/ ?>