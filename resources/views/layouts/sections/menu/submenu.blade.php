@php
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
@endphp

<ul class="menu-sub">
  @if (isset($menu))
    @foreach ($menu as $submenu)

    {{-- active menu method --}}
    @php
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
    @endphp

    @php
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
    @endphp

    @if (!$canShowSubmenu)
      @continue
    @endif

      <li class="menu-item {{$activeClass}}">
        <a href="{{ isset($submenu->url) ? $resolveMenuUrl($submenu->url) : 'javascript:void(0)' }}" class="{{ isset($submenu->submenu) ? 'menu-link menu-toggle' : 'menu-link' }}" @if (isset($submenu->target) and !empty($submenu->target)) target="_blank" @endif>
          @if (isset($submenu->icon))
          <i class="{{ $submenu->icon }}"></i>
          @endif
          <div>{{ isset($submenu->name) ? __($submenu->name) : '' }}</div>
          @isset($submenu->badge)
            <div class="badge bg-{{ $submenu->badge[0] }} rounded-pill ms-auto">{{ $submenu->badge[1] }}</div>
          @endisset
        </a>

        {{-- submenu --}}
        @if (isset($submenu->submenu))
          @include('layouts.sections.menu.submenu',['menu' => $submenu->submenu])
        @endif
      </li>
    @endforeach
  @endif
</ul>
