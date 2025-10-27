@if (is_string($item))
    <li class="nav-header">{{ $item }}</li>
@elseif (isset($item['header']))
    <li class="nav-header">{{ $item['header'] }}</li>
@elseif ($item['text'] === 'Logout')
    <li class="nav-item">
        <a class="nav-link" href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
            <i class="nav-icon {{ $item['icon'] ?? 'far fa-fw fa-circle' }} {{ isset($item['icon_color']) ? 'text-' . $item['icon_color'] : '' }}"></i>
            <p>{{ $item['text'] }}</p>
        </a>
        <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
            @csrf
        </form>
    </li>
@else
    <li class="nav-item">
        <a class="nav-link {{ $item['class'] ?? '' }} @if(isset($item['url']) && request()->is(ltrim($item['url'], '/') . '*')) active @endif" href="{{ $item['url'] ?? '#' }}" @if(isset($item['target']) && $item['target'] == '_blank') target="_blank" @endif>
            <i class="nav-icon {{ $item['icon'] ?? 'far fa-fw fa-circle' }} {{ isset($item['icon_color']) ? 'text-' . $item['icon_color'] : '' }}"></i>
            <p>
                {{ $item['text'] }}
                @if (isset($item['submenu']))
                    <i class="fas fa-angle-left right"></i>
                @endif
            </p>
        </a>
        @if (isset($item['submenu']))
            <ul class="nav nav-treeview">
                @foreach ($item['submenu'] as $submenu_item)
                    @include('vendor.adminlte.partials.sidebar.menu-item', ['item' => $submenu_item])
                @endforeach
            </ul>
        @endif
    </li>
@endif
