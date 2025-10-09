@php
    $setting = App\Models\Setting::first();
@endphp

<div class="main-sidebar">
  <aside id="sidebar-wrapper">
    <div class="sidebar-brand">
      <a href="{{ route('admin.dashboard') }}">
        <img class="logo" src="{{ asset($setting->logo) }}" alt="logo"/>
      </a>
    </div>
    <div class="sidebar-brand sidebar-brand-sm">
      <a href="{{ route('admin.dashboard') }}">{{ $setting->sidebar_sm_header }}</a>
    </div>
    <ul class="sidebar-menu">
      <li class="{{ Route::is('admin.dashboard') ? 'active' : '' }}">
        <a class="nav-link" href="{{ route('admin.dashboard') }}">
          <div class="icon">
            <i class="fas fa-home"></i>
          </div>
          <span>{{__('admin.Dashboard')}}</span>
        </a>
      </li>
      <li class="nav-item dropdown {{ Route::is('admin.family-heads.index') || Route::is('admin.family-members.index') ? 'active' : '' }}">
        <a href="#" class="nav-link has-dropdown">
          <div class="icon">
            <i class="fas fa-user"></i>
          </div>
          <span>{{ __('admin.Users') }}</span>
        </a>
        <ul class="dropdown-menu">
            <li class="{{ Route::is('admin.family-heads.index') ? 'active' : '' }}">
              <a class="nav-link" href="{{ route('admin.family-heads.index') }}">{{ __('admin.Family Head') }}</a>
            </li>
            <li class="{{ Route::is('admin.family-members.index') ? 'active' : '' }}">
              <a class="nav-link" href="{{ route('admin.family-members.index') }}">{{ __('admin.Family Member') }}</a>
            </li>
          </ul>
      </li>
      <li class="{{ Route::is('admin.roles') ? 'active' : '' }}">
        <a class="nav-link" href="{{ route('admin.roles') }}">
          <div class="icon">
            <i class="fas fa-globe"></i>
          </div>
          <span>{{__('admin.Roles')}}</span>
        </a>
      </li>
      <li class="nav-item dropdown {{Route::is('admin.expense-categories.index') || Route::is('admin.expense-categories.create') || Route::is('admin.expense-categories.edit') ? 'active' : '' }}">
        <a class="nav-link" href="{{ route('admin.expense-categories.index') }}">
          <div class="icon">
            <i class="fas fa-th-large"></i>
          </div>
          <span>{{__('admin.Manage Categories')}}</span>
        </a>
      </li>
      <li class="nav-item dropdown {{Route::is('admin.total_expenses') || Route::is('admin.head_expenses.show') || Route::is('admin.members_expenses.memberExpenses') ? 'active' : '' }}">
        <a class="nav-link" href="{{ route('admin.total_expenses') }}">
          <div class="icon">
            <i class="far fa-newspaper"></i>
          </div>
          <span>{{__('admin.Expense')}}</span>
        </a>
      </li>

      <li class="nav-item dropdown {{Route::is('admin.payment-method') || Route::is('admin.flash-sale-product') ? 'active' : '' }}">
        <p class="s-divide">{{__('admin.Shop Setup')}}</p>
        <a href="#" class="nav-link has-dropdown">
        <div class="icon">
          <i class="fas fa-shopping-cart"></i>
        </div>
        <span>{{__('admin.Ecommerce')}}</span></a>
        <ul class="dropdown-menu">
          <li class="{{ Route::is('admin.payment-method') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.payment-method') }}">{{__('admin.Payment Method')}}</a>
          </li>
        </ul>
      </li>
      <li class="nav-item dropdown {{ Route::is('admin.withdraw-method.*') || Route::is('admin.seller-withdraw') || Route::is('admin.pending-seller-withdraw') || Route::is('admin.show-seller-withdraw')  ? 'active' : '' }}">
        <a href="#" class="nav-link has-dropdown">
        <div class="icon">
          <i class="far fa-newspaper"></i>
        </div>
        <span>{{__('admin.Withdraw Payment')}}</span></a>
        <ul class="dropdown-menu">
          <li class="{{ Route::is('admin.withdraw-method.*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.withdraw-method.index') }}">{{__('admin.Withdraw Method')}}</a>
          </li>
        </ul>
      </li>
      <li class="nav-item dropdown {{ Route::is('admin.custom-page.*') || Route::is('admin.terms-and-condition.*') || Route::is('admin.privacy-policy.*') || Route::is('admin.error-page.*') || Route::is('admin.contact-us.*')}}">
        <a href="#" class="nav-link has-dropdown">
        <div class="icon">
          <i class="fas fa-columns"></i>
        </div>
        <span>{{__('admin.Pages')}}</span></a>
        <ul class="dropdown-menu">
          <li class="{{ Route::is('admin.custom-page.*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.custom-page.index') }}">{{__('admin.Custom Page')}}</a>
          </li>
          <li class="{{ Route::is('admin.footer.*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.footer.index') }}">{{__('admin.Footer')}}</a>
          </li>
          <li class="{{ Route::is('admin.terms-and-condition.*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.terms-and-condition.index') }}">{{__('admin.Terms And Conditions')}}</a>
          </li>
          <li class="{{ Route::is('admin.privacy-policy.*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.privacy-policy.index') }}">{{__('admin.Privacy Policy')}}</a>
          </li>
          <li class="{{ Route::is('admin.error-page.*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.error-page.index') }}">{{__('admin.Error Page')}}</a>
          </li>
        </ul>
      </li>
      <li class="nav-item dropdown {{ Route::is('admin.email-configuration') || Route::is('admin.email-template') || Route::is('admin.edit-email-template') || Route::is('admin.email-template-config.index') ? 'active' : '' }}">
        <p class="s-divide">{{__('admin.Configuration')}}</p>
        <a href="#" class="nav-link has-dropdown">
          <div class="icon">
            <i class="fas fa-envelope"></i>
          </div>
          <span>{{__('admin.Email Configuration')}}</span>
        </a>
        <ul class="dropdown-menu">
          <li class="{{ Route::is('admin.email-configuration') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.email-configuration') }}">{{__('admin.Setting')}}</a>
          </li>
          <li class="{{ Route::is('admin.email-template') || Route::is('admin.edit-email-template') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.email-template') }}">{{__('admin.Email Template')}}</a>
          </li>

          <li class="{{ Route::is('admin.email-template-config.index') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.email-template-config.index') }}">
                Email Template Config
            </a>
          </li> 
        </ul>
      </li>
      <li class="nav-item dropdown {{ Route::is('admin.sms-notification') || Route::is('admin.sms-template') || Route::is('admin.edit-sms-template') ? 'active' : '' }}">
        <a href="#" class="nav-link has-dropdown">
          <div class="icon">
            <i class="fas fa-envelope"></i>
          </div>
          <span>{{__('admin.Sms Configuration')}}</span>
        </a>
        <ul class="dropdown-menu">
          <li class="{{ Route::is('admin.sms-notification') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.sms-notification') }}">{{__('admin.Setting')}}</a>
          </li>
          <li class="{{ Route::is('admin.sms-template') || Route::is('admin.edit-sms-template') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.sms-template') }}">{{__('admin.Sms Template')}}</a>
          </li>
        </ul>
      </li>
      <li class="{{ Route::is('admin.general-setting') ? 'active' : '' }}">
        <p class="s-divide">{{__('admin.Settings')}}</p>
        <a class="nav-link" href="{{ route('admin.general-setting') }}">
          <div class="icon">
            <i class="fas fa-cog"></i>
          </div>
          <span>{{__('admin.Setting')}}</span>
        </a>
      </li>
      @php
        $logedInAdmin = Auth::guard('admin')->user();
      @endphp

      @if ($logedInAdmin->admin_type == 1)
        <li class="{{ Route::is('admin.admin.index') ? 'active' : '' }}"><a class="nav-link" href="{{ route('admin.admin.index') }}">
          <div class="icon">
            <i class="fas fa-user"></i>
          </div>
          <span>{{__('admin.Admin list')}}</span></a>
        </li>
      @endif
    </ul>
  </aside>
</div>
