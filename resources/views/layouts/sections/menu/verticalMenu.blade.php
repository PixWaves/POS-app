@php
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

      if (empty($menuContext['activeBranchId']) && session()->has('active_branch_id')) {
          $menuContext['activeBranchId'] = (int) session('active_branch_id');
      }

      if (empty($menuContext['activeBranchId']) && !empty($user->default_branch_id)) {
          $menuContext['activeBranchId'] = (int) $user->default_branch_id;
      }

      if (empty($menuContext['activeBranchId']) && !empty($user->business_id)) {
          $menuContext['activeBranchId'] = Branch::query()
              ->where('business_id', $user->business_id)
              ->where('status', true)
              ->orderBy('id')
              ->value('id');
      }

      if (empty($menuContext['activeBranchId']) && method_exists($user, 'branches')) {
          $menuContext['activeBranchId'] = $user->branches()
              ->orderByDesc('branch_user.is_primary')
              ->orderBy('branches.id')
              ->value('branches.id');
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
@endphp

<aside id="layout-menu" class="layout-menu menu-vertical menu"
  @foreach ($configData['menuAttributes'] as $attribute => $value)
  {{ $attribute }}="{{ $value }}" @endforeach>

  <!-- ! Hide app brand if navbar-full -->
  @if (!isset($navbarFull))
    <div class="app-brand demo">
      <a href="{{ url('/') }}" class="app-brand-link">
        <span class="app-brand-logo demo">@include('_partials.macros')</span>
        <span class="app-brand-text demo menu-text fw-bold ms-3">{{ config('variables.templateName') }}</span>
      </a>

      <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
        <i class="icon-base ti menu-toggle-icon d-none d-xl-block"></i>
        <i class="icon-base ti tabler-x d-block d-xl-none"></i>
      </a>
    </div>
  @endif

  <div class="menu-inner-shadow"></div>

  <ul class="menu-inner py-1">
    @foreach ($menuData[0]->menu as $menu)
      {{-- adding active and open class if child is active --}}

      {{-- menu headers --}}
      @if (isset($menu->menuHeader))
        <li class="menu-header small">
          <span class="menu-header-text">{{ __($menu->menuHeader) }}</span>
        </li>
      @else
        {{-- active menu method --}}
        @php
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
        @endphp
        @php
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
        @endphp

        @if (!$canShowMenu)
          @continue
        @endif

        {{-- main menu --}}
        <li class="menu-item {{ $activeClass }}">
          <a href="{{ isset($menu->url) ? $resolveMenuUrl($menu->url) : 'javascript:void(0);' }}"
            class="{{ isset($menu->submenu) ? 'menu-link menu-toggle' : 'menu-link' }}"
            @if (isset($menu->target) and !empty($menu->target)) target="_blank" @endif>
            @isset($menu->icon)
              <i class="{{ $menu->icon }}"></i>
            @endisset
            <div>{{ isset($menu->name) ? __($menu->name) : '' }}</div>
            @isset($menu->badge)
              <div class="badge bg-{{ $menu->badge[0] }} rounded-pill ms-auto">{{ $menu->badge[1] }}</div>
            @endisset
          </a>

          {{-- submenu --}}
          @isset($menu->submenu)
            @include('layouts.sections.menu.submenu', ['menu' => $menu->submenu])
          @endisset
        </li>
      @endif
    @endforeach
  </ul>

</aside>
