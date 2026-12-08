<?php
  use Illuminate\Support\Facades\Route;
  use Illuminate\Support\Str;

  $rolePrefixMap = $rolePrefixMap ?? [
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
  $normalizeRoleName = $normalizeRoleName ?? function ($role) {
      return Str::of((string) $role)
          ->replace(['_', '-'], ' ')
          ->lower()
          ->squish()
          ->toString();
  };
  $normalizedUserRoles = $normalizedUserRoles ?? array_values(
      array_unique(
          array_filter(
              array_map($normalizeRoleName, (array) ($menuContext['userRoles'] ?? [])),
          ),
      ),
  );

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

<ul class="menu-sub">
  <?php if(isset($menu)): ?>
    <?php $__currentLoopData = $menu; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $submenu): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

    
    <?php
      $activeClass = null;
      $active = $configData["layout"] === 'vertical' ? 'active open':'active';
      $currentRouteName =  Route::currentRouteName();
      $submenuSlug = isset($submenu->slug)
          ? (is_array($submenu->slug)
              ? array_map($resolveMenuValue, (array) $submenu->slug)
              : $resolveMenuValue($submenu->slug))
          : null;
      $slugMatches = function ($slug) use ($currentRouteName) {
          return !empty($slug) &&
              !empty($currentRouteName) &&
              ($currentRouteName === $slug || (str_contains($currentRouteName, $slug) && strpos($currentRouteName, $slug) === 0));
      };

      if (is_array($submenuSlug)) {
        foreach ($submenuSlug as $slug) {
          if ($slugMatches($slug)) {
            $activeClass = isset($submenu->submenu) ? $active : 'active';
            break;
          }
        }
      } elseif ($slugMatches($submenuSlug)) {
        $activeClass = isset($submenu->submenu) ? $active : 'active';
      }
    ?>

    <?php
      $allowedRoles = isset($submenu->roles) ? (array) $submenu->roles : [];
      $normalizedAllowedRoles = array_values(
          array_unique(
              array_filter(
                  array_map($normalizeRoleName, $allowedRoles),
              ),
          ),
      );
      $canShowSubmenu =
          empty($normalizedAllowedRoles) || count(array_intersect($normalizedUserRoles, $normalizedAllowedRoles)) > 0;
    ?>

    <?php if(!$canShowSubmenu): ?>
      <?php continue; ?>
    <?php endif; ?>

      <li class="menu-item <?php echo e($activeClass); ?>">
        <a href="<?php echo e(isset($submenu->url) ? $resolveMenuUrl($submenu->url) : 'javascript:void(0)'); ?>" class="<?php echo e(isset($submenu->submenu) ? 'menu-link menu-toggle' : 'menu-link'); ?>" <?php if(isset($submenu->target) and !empty($submenu->target)): ?> target="_blank" <?php endif; ?>>
          <?php if(isset($submenu->icon)): ?>
          <i class="<?php echo e($submenu->icon); ?>"></i>
          <?php endif; ?>
          <div><?php echo e(isset($submenu->name) ? __($submenu->name) : ''); ?></div>
          <?php if(isset($submenu->badge)): ?>
            <div class="badge bg-<?php echo e($submenu->badge[0]); ?> rounded-pill ms-auto"><?php echo e($submenu->badge[1]); ?></div>
          <?php endif; ?>
        </a>

        
        <?php if(isset($submenu->submenu)): ?>
          <?php echo $__env->make('layouts.sections.menu.submenu',['menu' => $submenu->submenu], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endif; ?>
      </li>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  <?php endif; ?>
</ul>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/layouts/sections/menu/submenu.blade.php ENDPATH**/ ?>