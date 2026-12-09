<header class="main-header">
    <a href="{{ route('dashboard') }}" class="logo">
        <span class="logo-mini">
            <img src="{{ url($setting->logo_path) }}" alt="{{ $setting->company_name }}" width="26" height="26" style="vertical-align: middle;">
        </span>
        <span class="logo-lg">
            <img src="{{ url($setting->logo_path) }}" alt="" width="24" height="24" style="vertical-align: -5px; margin-right: 8px;"><b>{{ $setting->company_name }}</b>
        </span>
    </a>

    <nav class="navbar navbar-static-top">
        <a href="#" class="sidebar-toggle" data-toggle="push-menu" role="button" aria-label="Toggle navigation">
            <span class="sr-only">Toggle navigation</span>
        </a>

        <div class="navbar-custom-menu">
            <ul class="nav navbar-nav">
                <li class="dropdown user user-menu">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                        <img src="{{ url(auth()->user()->photo ?: '/img/user.png') }}" class="user-image img-profile" alt="User avatar">
                        <span class="hidden-xs">{{ auth()->user()->name }}</span>
                    </a>
                    <ul class="dropdown-menu">
                        <li class="user-header">
                            <img src="{{ url(auth()->user()->photo ?: '/img/user.png') }}" class="img-circle img-profile" alt="User avatar">
                            <p>{{ auth()->user()->name }} - {{ auth()->user()->email }}</p>
                        </li>
                        <li class="user-footer">
                            <div class="pull-left">
                                <a href="{{ route('users.profile') }}" class="btn btn-default btn-flat">My Profile</a>
                            </div>
                            <div class="pull-right">
                                <button type="button" class="btn btn-danger btn-flat" onclick="document.getElementById('logout-form').submit()">
                                    <i class="fa fa-power-off"></i> Logout
                                </button>
                            </div>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </nav>
</header>

<form action="{{ route('logout') }}" method="post" id="logout-form" style="display: none;">
    @csrf
</form>
