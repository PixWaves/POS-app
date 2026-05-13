@extends('layouts.layoutmaster')

@section('content')
  <div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

      {{-- Header --}}
      <div class="flex items-center justify-between mb-8">
        <div>
          <h1 class="text-3xl font-bold text-gray-900">Super Admin Dashboard</h1>
          <p class="text-gray-600 mt-1">Welcome back! Here's what's happening with your platform today.</p>
        </div>
        <div class="flex items-center gap-3">
          <span class="text-sm text-gray-500">{{ now()->format('F d, Y') }}</span>
          <a href="{{ route('super-admin.businesses.index') }}"
            class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-xl flex items-center gap-2 transition">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
              stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Manage All Businesses
          </a>
        </div>
      </div>

      {{-- Stats Cards --}}
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6 mb-10">

        {{-- Total Businesses --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 hover:shadow transition">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-500">Total Businesses</p>
              <p class="text-4xl font-semibold text-gray-900 mt-2">{{ $dashboard['businesses_count'] }}</p>
            </div>
            <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-2xl flex items-center justify-center">
              🏢
            </div>
          </div>
          <div class="mt-4 text-xs text-gray-500 flex items-center gap-1">
            <span class="text-green-500">↑ 12%</span>
            <span>from last month</span>
          </div>
        </div>

        {{-- Active Businesses --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 hover:shadow transition">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-500">Active Businesses</p>
              <p class="text-4xl font-semibold text-emerald-600 mt-2">{{ $dashboard['active_businesses_count'] }}</p>
            </div>
            <div class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-2xl flex items-center justify-center">
              ✅
            </div>
          </div>
          <div class="mt-4 flex items-center gap-2">
            <div class="text-xs bg-emerald-100 text-emerald-700 px-3 py-1 rounded-2xl font-medium">
              {{ $dashboard['businesses_count'] > 0 ? round(($dashboard['active_businesses_count'] / $dashboard['businesses_count']) * 100) : 0 }}%
              of total
            </div>
          </div>
        </div>

        {{-- Inactive Businesses --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 hover:shadow transition">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-500">Inactive Businesses</p>
              <p class="text-4xl font-semibold text-amber-600 mt-2">{{ $dashboard['inactive_businesses_count'] }}</p>
            </div>
            <div class="w-12 h-12 bg-amber-100 text-amber-600 rounded-2xl flex items-center justify-center">
              ⏸️
            </div>
          </div>
          <div class="mt-4 text-xs text-gray-500">
            Requires attention
          </div>
        </div>

        {{-- Total Users --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 hover:shadow transition">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-500">Total Users</p>
              <p class="text-4xl font-semibold text-gray-900 mt-2">{{ $dashboard['users_count'] }}</p>
            </div>
            <div class="w-12 h-12 bg-purple-100 text-purple-600 rounded-2xl flex items-center justify-center">
              👥
            </div>
          </div>
          <div class="mt-4 text-xs text-gray-500">Platform users</div>
        </div>

        {{-- Total Branches --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 hover:shadow transition">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-500">Total Branches</p>
              <p class="text-4xl font-semibold text-gray-900 mt-2">{{ $dashboard['branches_count'] }}</p>
            </div>
            <div class="w-12 h-12 bg-orange-100 text-orange-600 rounded-2xl flex items-center justify-center">
              🌳
            </div>
          </div>
          <div class="mt-4 text-xs text-gray-500">Across all businesses</div>
        </div>
      </div>

      {{-- Recent Businesses --}}
      <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-8 py-5 border-b flex items-center justify-between bg-gray-50">
          <h2 class="text-lg font-semibold text-gray-900">Recent Businesses</h2>
          <a href="{{ route('super-admin.businesses.index') }}"
            class="text-indigo-600 hover:text-indigo-700 text-sm font-medium flex items-center gap-1">
            View All
            <span class="text-xl leading-none">→</span>
          </a>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full">
            <thead>
              <tr class="border-b bg-white">
                <th class="px-8 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-widest">ID</th>
                <th class="px-8 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-widest">Business Name
                </th>
                <th class="px-8 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-widest">Status</th>
                <th class="px-8 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-widest">Created</th>
                <th class="px-8 py-4 text-right text-xs font-medium text-gray-500 uppercase tracking-widest">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y">
              @forelse($recentBusinesses as $business)
                <tr class="hover:bg-gray-50 transition">
                  <td class="px-8 py-5 text-sm font-mono text-gray-500">#{{ $business->id }}</td>
                  <td class="px-8 py-5">
                    <div class="font-medium text-gray-900">{{ $business->name ?? 'Unnamed Business' }}</div>
                    @if ($business->email)
                      <div class="text-xs text-gray-500">{{ $business->email }}</div>
                    @endif
                  </td>
                  <td class="px-8 py-5">
                    @if ($business->status == 1)
                      <span
                        class="inline-flex items-center px-3 py-1 rounded-3xl text-xs font-medium bg-emerald-100 text-emerald-700">
                        <span class="w-2 h-2 bg-emerald-500 rounded-full mr-1"></span>
                        Active
                      </span>
                    @else
                      <span
                        class="inline-flex items-center px-3 py-1 rounded-3xl text-xs font-medium bg-amber-100 text-amber-700">
                        Inactive
                      </span>
                    @endif
                  </td>
                  <td class="px-8 py-5 text-sm text-gray-500">
                    {{ $business->created_at->format('M d, Y') }}
                  </td>
                  <td class="px-8 py-5 text-right">
                    <a href="{{ route('super-admin.businesses.show', $business->id) }}"
                      class="text-indigo-600 hover:text-indigo-700 font-medium text-sm">
                      View →
                    </a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="px-8 py-12 text-center text-gray-400">
                    No businesses found yet.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </div>
@endsection
