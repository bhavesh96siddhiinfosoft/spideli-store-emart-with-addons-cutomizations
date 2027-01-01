<div class="navbar-header">
    <a class="navbar-brand" href="<?php echo URL::to('/'); ?>">
        <!-- Logo icon -->
        <b>
            <!--You can put here icon as well // <i class="wi wi-sunset"></i> //-->
            <!-- Dark Logo icon -->
            <img src="{{ asset('/images/spideli_dark_logo.png') }}" onerror="this.onerror=null; this.src='{{ asset('/images/spideli_dark_logo.png') }}';" alt="homepage" class="dark-logo" width="100%" id="logo_web">
            <!-- Light Logo icon -->
            <img src="{{ asset('images/spideli_light_logo.png') }}" onerror="this.onerror=null; this.src='{{ asset('images/spideli_light_logo.png') }}';" alt="homepage" class="light-logo">
        </b>
        <!--End Logo icon -->
        <!-- Logo text -->
        <span>
            <!-- dark Logo text -->
            <!-- <img src="assets/images/logo-text.png" alt="homepage" class="dark-logo" /> -->
            <!-- Light Logo text -->    
            <!-- <img src="assets/images/logo-light-text.png" class="light-logo" alt="homepage" /> -->
        </span>
    </a>
</div>
<div class="navbar-collapse">
    <!-- ============================================================== -->
    <!-- toggle and nav items -->
    <!-- ============================================================== -->
    <ul class="navbar-nav mr-auto mt-md-0">
        <!-- This is  -->
        <li class="nav-item"> <a class="nav-link nav-toggler hidden-md-up text-muted waves-effect waves-dark" href="javascript:void(0)"><i class="mdi mdi-menu"></i></a> </li>
        <li class="nav-item m-l-10"> <a class="nav-link sidebartoggler hidden-sm-down text-muted waves-effect waves-dark" href="javascript:void(0)"><i class="ti-menu"></i></a> </li>
        <!-- ============================================================== -->
        <!-- Comment -->
    </ul>
    <!-- ============================================================== -->
    <!-- User profile and search -->
    <!-- ============================================================== -->
    {{-- The regions this account's stores are in, not every region on the
         platform. Hidden until it is filled, so an account whose stores have no
         region does not get an empty control. Populated by loadHeaderRegions()
         in layouts/app.blade.php - this file is included before that script
         block, so nothing here may call it directly. --}}
    {{-- no "d-flex" here: its display:flex !important beat display:none and showed an empty box (user, 9 Dec); the
         script shows the box with display:flex once it is filled. --}}
    <div style="display: none;" class="region-list icon align-items-center text-light ml-2" id="region_dropdown_box">
        <div class="region-select">
            <i class="mdi mdi-earth"></i>
        </div>
        <div class="region-options">
            <select class="form-control text-dark" id="region_dropdown"></select>
        </div>
    </div>

    <div style="visibility: hidden;" class="language-list icon d-flex align-items-center text-light ml-2" id="language_dropdown_box">
        <div class="language-select">
            <i class="fa fa-globe"></i>
        </div>
        <div class="language-options">
            <select class="form-control changeLang text-dark" id="language_dropdown"></select>
        </div>
    </div>
    <ul class="navbar-nav my-lg-0">
       

        <!-- Profil -->
        <li class="nav-item dropdown">

		 <a class="nav-link dropdown-toggle text-muted waves-effect waves-dark" href="" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><img src="{{ asset('images/users/user-2.png') }}" onerror="this.onerror=null; this.src='{{ asset('images/users/user-2.png') }}';" alt="user" class="profile-pic userimage"></a>
        
            <div class="dropdown-menu dropdown-menu-right scale-up">
                <ul class="dropdown-user">
                    <li>
                        <div class="dw-user-box">
                            <div class="u-img"><img src="{{ asset('images/users/user-2.png') }}" onerror="this.onerror=null; this.src='{{ asset('images/users/user-2.png') }}';"  class="userimage" alt="user" style="max-width: 45px;"></div>
                            
                            <div class="u-text">
                            <h4 id="username"></h4>
                            </div>
                        </div>
                    </li>
                    <li role="separator" class="divider"></li>
                    <li><a href="{{ route('user.profile') }}"><i class="ti-user"></i>  {!! trans('lang.user_profile') !!}</a></li>
                    @if (in_array($authRole ?? '', ['vendor', 'employee'], true))   {{-- F83: a store's owner / employees (not agencies, transport or rental companies) --}}
                    <li><a href="javascript:void(0)" id="spPushMenu"><i class="fa fa-bell"></i>  {{ trans('lang.wp_menu') }}</a></li>
                    @endif
                    <li role="separator" class="divider"></li>
                    <li><a href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();"><i class="fa fa-power-off"></i> {{ __('Logout') }}</a></li>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                    @csrf
                    </form>
                </ul>
            </div>
        </li>
    </ul>
</div>

<script src="//ajax.googleapis.com/ajax/libs/jquery/2.1.3/jquery.min.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-firestore-compat.js"></script>
{{-- F96: list queries kept 30 s in memory (page change, sort, search reuse them; any save clears them) --}}
<script src="{{ asset('js/spideli-query-cache.js') }}?v={{ @filemtime(public_path('js/spideli-query-cache.js')) }}"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-storage-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js"></script>
{{-- F112: firebase-database-compat (the Realtime Database, 0.17 MB) removed: no page of this panel uses it --}}
<script src="{{ asset('js/geofirestore.js') }}"></script>
<script src="https://cdn.firebase.com/libs/geofire/5.0.1/geofire.min.js"></script>
<script src="{{ asset('js/crypto-js.js') }}"></script>
<script src="{{ asset('js/jquery.cookie.js') }}"></script>
<script src="{{ asset('js/jquery.validate.js') }}"></script>
<script>
    var doNotDeleteAlert = "{{trans('lang.this_is_for_demo_we_can_not_allow_to_delete')}}";

    // Wait for DOM + jQuery to be fully loaded
    $(document).ready(function () {
        var database = firebase.firestore();
        let placeholderImage = '';

        // 1. Fetch placeholder from Firestore
        database.collection('settings').doc('placeHolderImage')
            .get()
            .then(function (snapshot) {
                if (snapshot.exists && snapshot.data().image) {
                    placeholderImage = snapshot.data().image;
                }
                applyGlobalPlaceholder();
                applyUserImagePlaceholder();   // Now safe to run
            })
            .catch(function (err) {
                console.error('Firestore placeholder error:', err);
                applyGlobalPlaceholder();
                applyUserImagePlaceholder();
            });

        // 2. Apply onerror fallback to ALL images
        function applyGlobalPlaceholder() {
            if (!placeholderImage) return;

            $('img').each(function () {
                var $img = $(this);
                if (!$img.data('placeholder')) {
                    $img.data('placeholder', placeholderImage);
                }

                // Replace or set onerror
                $img.off('error').on('error', function () {
                    if ($(this).data('placeholder')) {
                        this.src = $(this).data('placeholder');
                    }
                });
            });
        }

        // 3. FORCE placeholder into #user_image and #user_avatar
        function applyUserImagePlaceholder() {
            if (!placeholderImage) return;

            var $userImg   = $('#user_image');
            var $avatarImg = $('#user_avatar');

            // Update #user_image (dropdown)
            if ($userImg.length) {
                if (!$userImg.data('original-src')) {
                    $userImg.data('original-src', $userImg.attr('src'));
                }
                $userImg.attr('src', placeholderImage);   // This is what you want
            }

            // Update #user_avatar (navbar trigger) – optional but consistent
            if ($avatarImg.length) {
                if (!$avatarImg.data('original-src')) {
                    $avatarImg.data('original-src', $avatarImg.attr('src'));
                }
                $avatarImg.attr('src', placeholderImage);
            }
        }
    });
   
</script>