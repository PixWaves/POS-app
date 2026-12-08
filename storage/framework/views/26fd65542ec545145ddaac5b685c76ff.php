<?php
  use Illuminate\Support\Facades\Auth;
  use Illuminate\Support\Facades\Route;
?>

<!--  Brand demo (display only for navbar-full and hide on below xl) -->
<?php if(isset($navbarFull)): ?>
  <div class="navbar-brand app-brand demo d-none d-xl-flex py-0 me-4 ms-0">
    <a href="<?php echo e(url('/')); ?>" class="app-brand-link">
      <span class="app-brand-logo demo"><?php echo $__env->make('_partials.macros', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></span>
      <span class="app-brand-text demo menu-text fw-bold"><?php echo e(config('variables.templateName')); ?></span>
    </a>

    <!-- Display menu close icon only for horizontal-menu with navbar-full -->
    <?php if(isset($menuHorizontal)): ?>
      <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-xl-none">
        <i class="icon-base ti tabler-x icon-sm d-flex align-items-center justify-content-center"></i>
      </a>
    <?php endif; ?>
  </div>
<?php endif; ?>

<!-- ! Not required for layout-without-menu -->
<?php if(!isset($navbarHideToggle)): ?>
  <div
    class="layout-menu-toggle navbar-nav align-items-xl-center me-4 me-xl-0<?php echo e(isset($menuHorizontal) ? ' d-xl-none ' : ''); ?> <?php echo e(isset($contentNavbar) ? ' d-xl-none ' : ''); ?>">
    <a class="nav-item nav-link px-0 me-xl-6" href="javascript:void(0)">
      <i class="icon-base ti tabler-menu-2 icon-md"></i>
    </a>
  </div>
<?php endif; ?>

<div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">
  <?php if($configData['hasCustomizer'] == true): ?>
    <!-- Style Switcher -->
    <div class="navbar-nav align-items-center">
      <li class="nav-item dropdown me-2 me-xl-0">
        <a class="nav-link dropdown-toggle hide-arrow" id="nav-theme" href="javascript:void(0);"
          data-bs-toggle="dropdown">
          <i class="icon-base ti tabler-sun icon-md theme-icon-active"></i>
          <span class="d-none ms-2" id="nav-theme-text">Toggle theme</span>
        </a>
        <ul class="dropdown-menu dropdown-menu-start" aria-labelledby="nav-theme-text">
          <li>
            <button type="button" class="dropdown-item align-items-center active" data-bs-theme-value="light"
              aria-pressed="false">
              <span><i class="icon-base ti tabler-sun icon-22px me-3" data-icon="sun"></i>Light</span>
            </button>
          </li>
          <li>
            <button type="button" class="dropdown-item align-items-center" data-bs-theme-value="dark"
              aria-pressed="true">
              <span><i class="icon-base ti tabler-moon-stars icon-22px me-3" data-icon="moon-stars"></i>Dark</span>
            </button>
          </li>
          <li>
            <button type="button" class="dropdown-item align-items-center" data-bs-theme-value="system"
              aria-pressed="false">
              <span><i class="icon-base ti tabler-device-desktop-analytics icon-22px me-3"
                  data-icon="device-desktop-analytics"></i>System</span>
            </button>
          </li>
        </ul>
      </li>
    </div>
    <!-- / Style Switcher-->
  <?php endif; ?>
  <ul class="navbar-nav flex-row align-items-center ms-auto">
    <?php if(Auth::check()): ?>
      <?php
        $previousLogin = session('previous_login_at');
        $currentLogin = session('current_login_at');
      ?>
      <li class="nav-item me-3 d-none d-md-flex align-items-center">
        <span class="badge bg-label-info text-start">
          <?php if($previousLogin): ?>
            Last login:
            <?php echo e(\Carbon\Carbon::parse($previousLogin)->format('d-m-Y h:i A')); ?>

          <?php else: ?>
            First login:
            <?php echo e($currentLogin ? \Carbon\Carbon::parse($currentLogin)->format('d-m-Y h:i A') : now()->format('d-m-Y h:i A')); ?>

          <?php endif; ?>
        </span>
      </li>
    <?php endif; ?>
    <!-- User -->
    <?php
      $navbarUser = Auth::user();
      $navbarProfilePhotoUrl = $navbarUser?->profile_photo_path
          ? asset('storage/' . $navbarUser->profile_photo_path)
          : ($navbarUser?->profile_photo_url ?: asset('assets/img/avatars/1.png'));
    ?>
    <li class="nav-item navbar-dropdown dropdown-user dropdown">
      <a class="nav-link dropdown-toggle hide-arrow p-0" href="javascript:void(0);" data-bs-toggle="dropdown">
        <div class="avatar avatar-online">
          <img src="<?php echo e($navbarProfilePhotoUrl); ?>" alt class="rounded-circle" />
        </div>
      </a>
      <ul class="dropdown-menu dropdown-menu-end">
        <li>
          <a class="dropdown-item mt-0"
            href="<?php echo e(Route::has('profile.show') ? route('profile.show') : 'javascript:void(0);'); ?>">
            <div class="d-flex align-items-center">
              <div class="flex-shrink-0 me-2">
                <div class="avatar avatar-online">
                  <img src="<?php echo e($navbarProfilePhotoUrl); ?>" alt class="rounded-circle" />
                </div>
              </div>
              <div class="flex-grow-1">
                <h6 class="mb-0">
                  <?php if(Auth::check()): ?>
                    <?php echo e(Auth::user()->name); ?>

                  <?php else: ?>
                    John Doe
                  <?php endif; ?>
                </h6>
                <small class="text-body-secondary">
                  <?php echo e(Auth::check() ? Auth::user()->getRoleNames()->implode(', ') : 'Guest'); ?>

                </small>
              </div>
            </div>
          </a>
        </li>
        <li>
          <div class="dropdown-divider my-1 mx-n2"></div>
        </li>
        <li>
          <a class="dropdown-item" href="<?php echo e(route('profile.show')); ?>">
            <i class="icon-base ti tabler-lock me-3 icon-md"></i>
            <span class="align-middle">Change Password</span>
          </a>
        </li>
        <?php if(Auth::check() && Laravel\Jetstream\Jetstream::hasApiFeatures()): ?>
          <li>
            <a class="dropdown-item" href="<?php echo e(route('api-tokens.index')); ?>">
              <i class="icon-base ti tabler-settings me-3 icon-md"></i><span class="align-middle">API Tokens</span> </a>
          </li>
        <?php endif; ?>

        <?php if(Auth::User() && Laravel\Jetstream\Jetstream::hasTeamFeatures()): ?>
          <li>
            <div class="dropdown-divider my-1 mx-n2"></div>
          </li>
          <li>
            <h6 class="dropdown-header">Manage Team</h6>
          </li>
          <li>
            <div class="dropdown-divider my-1"></div>
          </li>
          <li>
            <a class="dropdown-item"
              href="<?php echo e(Auth::user() ? route('teams.show', Auth::user()->currentTeam->id) : 'javascript:void(0)'); ?>">
              <i class="icon-base bx bx-cog icon-md me-3"></i><span>Team Settings</span>
            </a>
          </li>
          <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create', Laravel\Jetstream\Jetstream::newTeamModel())): ?>
            <li>
              <a class="dropdown-item" href="<?php echo e(route('teams.create')); ?>">
                <i class="icon-base bx bx-user icon-md me-3"></i><span>Create New Team</span>
              </a>
            </li>
          <?php endif; ?>
          <?php if(Auth::user()->allTeams()->count() > 1): ?>
            <li>
              <div class="dropdown-divider my-1"></div>
            </li>
            <li>
              <h6 class="dropdown-header">Switch Teams</h6>
            </li>
            <li>
              <div class="dropdown-divider my-1"></div>
            </li>
          <?php endif; ?>
          <?php if(Auth::user()): ?>
            <?php $__currentLoopData = Auth::user()->allTeams(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $team): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              

              
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
          <?php endif; ?>
        <?php endif; ?>
        <li>
          <div class="dropdown-divider my-1 mx-n2"></div>
        </li>
        <?php if(Auth::check()): ?>
          <li>
            <a class="dropdown-item" href="<?php echo e(route('logout')); ?>"
              onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
              <i class="icon-base bx bx-power-off icon-md me-3"></i><span>Logout</span>
            </a>
          </li>
          <form method="POST" id="logout-form" action="<?php echo e(route('logout')); ?>">
            <?php echo csrf_field(); ?>
          </form>
        <?php else: ?>
          <li>
            <div class="d-grid px-2 pt-2 pb-1">
              <a class="btn btn-sm btn-danger d-flex"
                href="<?php echo e(Route::has('login') ? route('login') : url('auth/login-basic')); ?>" target="_blank">
                <small class="align-middle">Login</small>
                <i class="icon-base ti tabler-login ms-2 icon-14px"></i>
              </a>
            </div>
          </li>
        <?php endif; ?>
      </ul>
    </li>
    <!--/ User -->
  </ul>
</div>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/layouts/sections/navbar/navbar-partial.blade.php ENDPATH**/ ?>