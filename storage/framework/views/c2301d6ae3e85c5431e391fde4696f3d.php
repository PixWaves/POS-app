<?php
  use App\Models\Branch;
  use Illuminate\Support\Facades\Route;
  use Illuminate\Support\Str;

  $configData = Helper::appClasses();
  $menuContext = $menuContext ?? [
      'rolePrefix' => null,
      'activeBranchId' => null,
      'userRoles' => [],
  ];
  $rolePrefixMap = [
      'super-admin' => 'Super Admin',
      'admin' => 'Admin',
      'directors' => 'Directors',
      'accounts' => 'Accounts',
      'auditor' => 'Auditor',
      'store-manager' => 'Store Manager',
      'billing' => 'Billing',
      'sales' => 'Sales',
      'crm' => 'CRM',
      'delivery' => 'Delivery',
  ];
  $normalizeRoleName = function ($role) {
      return Str::of((string) $role)
          ->replace(['_', '-'], ' ')
          ->lower()
          ->squish()
          ->toString();
  };

  $currentRouteName = Route::currentRouteName();
  $currentRoutePrefix = is_string($currentRouteName) && str_contains($currentRouteName, '.')
      ? Str::before($currentRouteName, '.')
      : null;
  $currentPathPrefix = request()->segment(1);

  if (auth()->check()) {
      $user = auth()->user();
      if (empty($menuContext['userRoles'])) {
          $menuContext['userRoles'] = $user->getRoleNames()->toArray();
      }

      if (empty($menuContext['rolePrefix'])) {
          foreach ($rolePrefixMap as $prefix => $roleName) {
              if ($user->hasRole($roleName)) {
                  $menuContext['rolePrefix'] = $prefix;
                  break;
              }
          }
      }

      $routeBranch = request()->route('branch');
      if ($routeBranch) {
          $menuContext['activeBranchId'] = is_object($routeBranch) ? (int) ($routeBranch->id ?? 0) : (int) $routeBranch;
      }

      if (empty($menuContext['activeBranchId']) && method_exists($user, 'preferredBranchId')) {
          $menuContext['activeBranchId'] = $user->preferredBranchId(
              session()->has('active_branch_id') ? (int) session('active_branch_id') : null,
          );
      }
  }

  if (empty($menuContext['rolePrefix'])) {
      if (!empty($currentRoutePrefix) && isset($rolePrefixMap[$currentRoutePrefix])) {
          $menuContext['rolePrefix'] = $currentRoutePrefix;
      } elseif (!empty($currentPathPrefix) && isset($rolePrefixMap[$currentPathPrefix])) {
          $menuContext['rolePrefix'] = $currentPathPrefix;
      }
  }

  $normalizedUserRoles = array_values(
      array_unique(
          array_filter(
              array_map($normalizeRoleName, (array) ($menuContext['userRoles'] ?? [])),
          ),
      ),
  );

  if (!empty($menuContext['rolePrefix']) && isset($rolePrefixMap[$menuContext['rolePrefix']])) {
      $normalizedRoleFromPrefix = $normalizeRoleName($rolePrefixMap[$menuContext['rolePrefix']]);
      if (!in_array($normalizedRoleFromPrefix, $normalizedUserRoles, true)) {
          $normalizedUserRoles[] = $normalizedRoleFromPrefix;
      }
  }

  $resolveMenuValue = function ($value) use ($menuContext) {
      if (!is_string($value)) {
          return $value;
      }

      return str_replace(
          ['{role_prefix}', '{branch_id}'],
          [
              $menuContext['rolePrefix'] ?? '',
              (string) ($menuContext['activeBranchId'] ?? ''),
          ],
          $value,
      );
  };
  $resolveMenuUrl = function ($value) use ($resolveMenuValue, $menuContext) {
      if (!is_string($value)) {
          return 'javascript:void(0);';
      }

      if (str_contains($value, '{branch_id}') && empty($menuContext['activeBranchId'])) {
          return 'javascript:void(0);';
      }

      return url($resolveMenuValue($value));
  };
?>

<aside id="layout-menu" class="layout-menu menu-vertical menu"
  <?php $__currentLoopData = $configData['menuAttributes']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $attribute => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
  <?php echo e($attribute); ?>="<?php echo e($value); ?>" <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>>

  <!-- ! Hide app brand if navbar-full -->
  <?php if(!isset($navbarFull)): ?>
    <div class="app-brand demo">
      <a href="<?php echo e(url('/')); ?>" class="app-brand-link">
        <span class="app-brand-logo demo"><?php echo $__env->make('_partials.macros', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></span>
        <span class="app-brand-text demo menu-text fw-bold ms-3"><?php echo e(config('variables.templateName')); ?></span>
      </a>

      <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
        <i class="icon-base ti menu-toggle-icon d-none d-xl-block"></i>
        <i class="icon-base ti tabler-x d-block d-xl-none"></i>
      </a>
    </div>
  <?php endif; ?>

  <div class="menu-inner-shadow"></div>

  <ul class="menu-inner py-1">
    <?php $__currentLoopData = $menuData[0]->menu; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $menu): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      

      
      <?php if(isset($menu->menuHeader)): ?>
        <li class="menu-header small">
          <span class="menu-header-text"><?php echo e(__($menu->menuHeader)); ?></span>
        </li>
      <?php else: ?>
        
        <?php
          $activeClass = null;
          $currentRouteName = Route::currentRouteName();
          $menuSlug = isset($menu->slug)
              ? (is_array($menu->slug)
                  ? array_map($resolveMenuValue, (array) $menu->slug)
                  : $resolveMenuValue($menu->slug))
              : null;

          $slugMatches = function ($slug) use ($currentRouteName) {
              return !empty($slug) &&
                  !empty($currentRouteName) &&
                  ($currentRouteName === $slug || (str_contains($currentRouteName, $slug) && strpos($currentRouteName, $slug) === 0));
          };

          if (is_array($menuSlug)) {
              foreach ($menuSlug as $slug) {
                  if ($slugMatches($slug)) {
                      $activeClass = isset($menu->submenu) ? 'active open' : 'active';
                      break;
                  }
              }
          } elseif ($slugMatches($menuSlug)) {
              $activeClass = isset($menu->submenu) ? 'active open' : 'active';
          }
        ?>
        <?php
          $allowedRoles = isset($menu->roles) ? (array) $menu->roles : [];
          $normalizedAllowedRoles = array_values(
              array_unique(
                  array_filter(
                      array_map($normalizeRoleName, $allowedRoles),
                  ),
              ),
          );
          $canShowMenu =
              empty($normalizedAllowedRoles) || count(array_intersect($normalizedUserRoles, $normalizedAllowedRoles)) > 0;
        ?>

        <?php if(!$canShowMenu): ?>
          <?php continue; ?>
        <?php endif; ?>

        
        <li class="menu-item <?php echo e($activeClass); ?>">
          <a href="<?php echo e(isset($menu->url) ? $resolveMenuUrl($menu->url) : 'javascript:void(0);'); ?>"
            class="<?php echo e(isset($menu->submenu) ? 'menu-link menu-toggle' : 'menu-link'); ?>"
            <?php if(isset($menu->target) and !empty($menu->target)): ?> target="_blank" <?php endif; ?>>
            <?php if(isset($menu->icon)): ?>
              <i class="<?php echo e($menu->icon); ?>"></i>
            <?php endif; ?>
            <div><?php echo e(isset($menu->name) ? __($menu->name) : ''); ?></div>
            <?php if(isset($menu->badge)): ?>
              <div class="badge bg-<?php echo e($menu->badge[0]); ?> rounded-pill ms-auto"><?php echo e($menu->badge[1]); ?></div>
            <?php endif; ?>
          </a>

          
          <?php if(isset($menu->submenu)): ?>
            <?php echo $__env->make('layouts.sections.menu.submenu', ['menu' => $menu->submenu], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
          <?php endif; ?>
        </li>
      <?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  </ul>

</aside>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/layouts/sections/menu/verticalMenu.blade.php ENDPATH**/ ?>