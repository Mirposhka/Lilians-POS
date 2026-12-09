<aside class="main-sidebar">
    <section class="sidebar">
        <ul class="sidebar-menu" data-widget="tree">
            <li class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <a href="{{ route('dashboard') }}">
                    <i class="fa fa-dashboard"></i> <span>Dashboard</span>
                </a>
            </li>

            @if ((int) auth()->user()->role === 1)
                <li class="header">CATALOG</li>
                <li class="{{ request()->routeIs('categories.*') ? 'active' : '' }}">
                    <a href="{{ route('categories.index') }}">
                        <i class="fa fa-cube"></i> <span>Categories</span>
                    </a>
                </li>
                <li class="{{ request()->routeIs('products.*') ? 'active' : '' }}">
                    <a href="{{ route('products.index') }}">
                        <i class="fa fa-cubes"></i> <span>Products</span>
                    </a>
                </li>
                <li class="{{ request()->routeIs('members.*') ? 'active' : '' }}">
                    <a href="{{ route('members.index') }}">
                        <i class="fa fa-id-card"></i> <span>Members</span>
                    </a>
                </li>
                <li class="{{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
                    <a href="{{ route('suppliers.index') }}">
                        <i class="fa fa-truck"></i> <span>Suppliers</span>
                    </a>
                </li>

                <li class="header">TRANSACTIONS</li>
                <li class="{{ request()->routeIs('expenses.*') ? 'active' : '' }}">
                    <a href="{{ route('expenses.index') }}">
                        <i class="fa fa-money"></i> <span>Expenses</span>
                    </a>
                </li>
                <li class="{{ request()->routeIs('purchases.*', 'purchase_details.*') ? 'active' : '' }}">
                    <a href="{{ route('purchases.index') }}">
                        <i class="fa fa-download"></i> <span>Purchases</span>
                    </a>
                </li>
                <li class="{{ request()->routeIs('sales.*') ? 'active' : '' }}">
                    <a href="{{ route('sales.index') }}">
                        <i class="fa fa-money"></i> <span>Sales History</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('pos.new') }}">
                        <i class="fa fa-cart-plus"></i> <span>New Sale</span>
                    </a>
                </li>
                <li class="{{ request()->routeIs('pos.index') ? 'active' : '' }}">
                    <a href="{{ route('pos.index') }}">
                        <i class="fa fa-cart-arrow-down"></i> <span>Active Sale</span>
                    </a>
                </li>

                <li class="header">REPORTS</li>
                <li class="{{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    <a href="{{ route('reports.index') }}">
                        <i class="fa fa-file-pdf-o"></i> <span>Income Report</span>
                    </a>
                </li>

                <li class="header">SYSTEM</li>
                <li class="{{ request()->routeIs('users.*') ? 'active' : '' }}">
                    <a href="{{ route('users.index') }}">
                        <i class="fa fa-users"></i> <span>Users</span>
                    </a>
                </li>
                <li class="{{ request()->routeIs('settings.*') ? 'active' : '' }}">
                    <a href="{{ route('settings.index') }}">
                        <i class="fa fa-cogs"></i> <span>Settings</span>
                    </a>
                </li>
            @else
                <li class="header">POINT OF SALE</li>
                <li>
                    <a href="{{ route('pos.new') }}">
                        <i class="fa fa-cart-plus"></i> <span>New Sale</span>
                    </a>
                </li>
                <li class="{{ request()->routeIs('pos.index') ? 'active' : '' }}">
                    <a href="{{ route('pos.index') }}">
                        <i class="fa fa-cart-arrow-down"></i> <span>Active Sale</span>
                    </a>
                </li>
            @endif
        </ul>
    </section>
</aside>
