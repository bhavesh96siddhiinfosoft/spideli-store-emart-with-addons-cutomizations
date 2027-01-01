<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" <?php if (str_replace('_', '-', app()->getLocale()) == 'ar' || @$_COOKIE['is_rtl'] == 'true') { ?> dir="rtl" <?php } ?>>

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <!-- CSRF Token -->
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @include('layouts.network')

        <title>{{ config('app.name', 'Laravel') }}</title>
        <link rel="icon" type="image/x-icon" href="{{ asset('images/spideli-circle.png') }}">
        <!-- Fonts -->
        <link rel="dns-prefetch" href="//fonts.gstatic.com">
        <link href="https://fonts.googleapis.com/css?family=Nunito" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-timepicker/0.5.2/css/bootstrap-timepicker.min.css">

        <link href="{{ asset('assets/plugins/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
        <?php if (str_replace('_', '-', app()->getLocale()) == 'ar' || @$_COOKIE['is_rtl'] == 'true') { ?>
        <link href="{{ asset('assets/plugins/bootstrap/css/bootstrap-rtl.min.css') }}" rel="stylesheet">
        <?php } ?>
        <link href="{{ asset('css/style.css') }}" rel="stylesheet">
        <?php if (str_replace('_', '-', app()->getLocale()) == 'ar' || @$_COOKIE['is_rtl'] == 'true') { ?>
        <link href="{{ asset('css/style_rtl.css') }}" rel="stylesheet">
        <?php } ?>
        <link href="{{ asset('css/icons/font-awesome/css/font-awesome.css') }}" rel="stylesheet">
        <link href="{{ asset('assets/plugins/toast-master/css/jquery.toast.css') }}" rel="stylesheet">
        <link href="{{ asset('css/colors/blue.css') }}" rel="stylesheet">
        <link href="{{ asset('css/chosen.css') }}" rel="stylesheet">
        <link href="{{ asset('css/bootstrap-tagsinput.css') }}" rel="stylesheet">
        <link href="{{ asset('assets/plugins/select2/dist/css/select2.min.css') }}" rel="stylesheet">

        <link href="https://fonts.googleapis.com/css2?family=Urbanist:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
        {{-- F112: pinned (same file; cached a year instead of a week) --}}
        <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker@4.0.2/daterangepicker.css" />

        <!-- Datatable css -->

        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
        <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/buttons/2.2.3/css/buttons.dataTables.min.css">
        <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.4.1/css/responsive.dataTables.min.css">
        <link href="{{ asset('css/toastr.min.css')}}" rel="stylesheet">
        <!-- @yield('style') -->
        <?php if (isset($_COOKIE['store_panel_color'])) { ?>
        <style type="text/css">
            .topbar {
                background: <?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            .sidebar-nav ul li a {
                border-bottom: <?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            .sidebar-nav ul li a:hover i {
                color: <?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            .vendor_payout_create-inner fieldset legend {
                background: <?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            a {
                color: <?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            a:hover,
            a:focus {
                color: <?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            a.link:hover,
            a.link:focus {
                color: <?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            html body blockquote {
                border-left: 5px solid<?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            .text-warning {
                color: <?php echo $_COOKIE['store_panel_color'];
                ?> !important;
            }

            .text-info {
                color: <?php echo $_COOKIE['store_panel_color'];
                ?> !important;
            }

            .sidebar-nav ul li a:hover {
                color: <?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            .btn-primary {
                background: <?php echo $_COOKIE['store_panel_color'];
                ?>;
                border: 1px solid<?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            .sidebar-nav>ul>li.active>a {
                color: <?php echo $_COOKIE['store_panel_color'];
                ?>;
                border-left: 3px solid<?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            .sidebar-nav>ul>li.active>a i {
                color: <?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            .bg-info {
                background-color: <?php echo $_COOKIE['store_panel_color'];
                ?> !important;
            }

            .bellow-text ul li>span {
                color: <?php echo $_COOKIE['store_panel_color'];
                ?>
            }

            .table tr td.redirecttopage {
                color: <?php echo $_COOKIE['store_panel_color'];
                ?>
            }

            ul.rating {
                color: <?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            nav-link.active {
                background-color: <?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            .nav-tabs.card-header-tabs .nav-link:hover {
                background: <?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            .nav-tabs .nav-item.show .nav-link,
            .nav-tabs .nav-link.active {
                color: #fff;
                background: <?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            .btn-warning,
            .btn-warning.disabled {
                background: <?php echo $_COOKIE['store_panel_color'];
                ?>;
                border: 1px solid<?php echo $_COOKIE['store_panel_color'];
                ?>;
                box-shadow: none;
            }

            .payment-top-tab .nav-tabs.card-header-tabs .nav-link.active,
            .payment-top-tab .nav-tabs.card-header-tabs .nav-link:hover {
                border-color: <?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            .nav-tabs.card-header-tabs .nav-link span.badge-success {
                background: <?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            .nav-tabs.card-header-tabs .nav-link.active span.badge-success,
            .nav-tabs.card-header-tabs .nav-link:hover span.badge-success,
            .sidebar-nav ul li a.active,
            .sidebar-nav ul li a.active:hover,
            .sidebar-nav ul li.active a.has-arrow:hover,
            .topbar ul.dropdown-user li a:hover {
                color: <?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            .sidebar-nav ul li a.has-arrow:hover::after,
            .sidebar-nav .active>.has-arrow::after,
            .sidebar-nav li>.has-arrow.active::after,
            .sidebar-nav .has-arrow[aria-expanded="true"]::after,
            .sidebar-nav ul li a:hover {
                border-color: <?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            [type="checkbox"]:checked+label::before {
                border-right: 2px solid<?php echo $_COOKIE['store_panel_color'];
                ?>;
                border-bottom: 2px solid<?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            .btn-primary:hover,
            .btn-primary.disabled:hover {
                background: <?php echo $_COOKIE['store_panel_color'];
                ?>;
                border: 1px solid<?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            .btn-primary.active,
            .btn-primary:active,
            .btn-primary:focus,
            .btn-primary.disabled.active,
            .btn-primary.disabled:active,
            .btn-primary.disabled:focus,
            .btn-primary.active.focus,
            .btn-primary.active:focus,
            .btn-primary.active:hover,
            .btn-primary.focus:active,
            .btn-primary:active:focus,
            .btn-primary:active:hover,
            .open>.dropdown-toggle.btn-primary.focus,
            .open>.dropdown-toggle.btn-primary:focus,
            .open>.dropdown-toggle.btn-primary:hover,
            .btn-primary.focus,
            .btn-primary:focus,
            .btn-primary:not(:disabled):not(.disabled).active:focus,
            .btn-primary:not(:disabled):not(.disabled):active:focus,
            .show>.btn-primary.dropdown-toggle:focus,
            .btn-warning:hover,
            .btn-warning:hover,
            .btn-warning.disabled:hover,
            .btn-warning.active.focus,
            .btn-warning.active:focus,
            .btn-warning.active:hover,
            .btn-warning.focus:active,
            .btn-warning:active:focus,
            .btn-warning:active:hover,
            .open>.dropdown-toggle.btn-warning.focus,
            .open>.dropdown-toggle.btn-warning:focus,
            .open>.dropdown-toggle.btn-warning:hover,
            .btn-warning.focus,
            .btn-warning:focus {
                background: <?php echo $_COOKIE['store_panel_color'];
                ?>;
                border-color: <?php echo $_COOKIE['store_panel_color'];
                ?>;
                box-shadow: 0 0 0 0.2rem<?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            .language-options select option,
            .pagination>li>a.page-link:hover {
                background: <?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            .nav-tabs.card-header-tabs .active.nav-item .nav-link {
                background: <?php echo $_COOKIE['store_panel_color'];
                ?>;
            }

            .print-btn button {
                border: 2px solid<?php echo $_COOKIE['store_panel_color'];
                ?>;
                color: <?php echo $_COOKIE['store_panel_color'];
                ?>;
            }
            .review-rating-demo{background: <?php echo $_COOKIE['store_panel_color'];
                ?>;}
                .restaurant_payout_create-inner fieldset legend {
                background: <?php echo $_COOKIE['store_panel_color'];
                ?>;
            }
            .table tr td > span.badge {
    display: inline-block;
    padding: 10px 15px 10px 15px;
    line-height: 1;
    text-transform: capitalize;
    border-radius: 50px;
    text-align: center;
    font-size: 13px;
}
        </style>
        <?php } ?>

        <?php $id = Auth::user()->getvendorId(); ?>
        <script type="text/javascript">
            var cuser_id = '<?php echo $id; ?>';
        </script>

    </head>

    <body>

        <div id="app" class="fix-header fix-sidebar card-no-border">

            <div id="main-wrapper">
                <div id="data-table_processing" class="page-overlay" style="display:none;">
                    <div class="overlay-text">
                        <img src="{{ asset('images/spinner.gif') }}">
                    </div>
                </div>

                {{-- Before the header and the menu, both of which call these while
                     they run. The menu asks whether the store is subscribed as
                     soon as Firestore answers, which on a cached answer is
                     sooner than the rest of the page parses. --}}
                @include('layouts.store_helpers')

                <header class="topbar">

                    <nav class="navbar top-navbar navbar-expand-md navbar-light">
                        @include('layouts.header')
                    </nav>

                </header>

                <aside class="left-sidebar">
                    <!-- Sidebar scroll-->
                    <div class="scroll-sidebar">
                        @include('layouts.menu')
                    </div>
                    <!-- End Sidebar scroll-->
                </aside>
            </div>

            <main class="py-4">
                @yield('content')
            </main>
            <div class="modal fade" id="notification_order" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered notification-main" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title order_subject" id="exampleModalLongTitle"></h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <h6><span id="auth_accept_name" class="order_message"></span></h6>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-primary"><a href="{{ route('orders') }}" id="notification_url">{{trans('lang.go')}}</a></button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="notification_book_table_order" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered notification-main" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title dinein_order_subject" id="exampleModalLongTitle"></h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <h6><span id="auth_accept_name_book_table" class="dinein_order_msg"></span></h6>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-primary"><a href="{{ route('booktable') }}" id="notification_book_table_url">{{trans('lang.go')}}</a>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal fade" id="notification_accepted_order" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered notification-main" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title driver_accepted_subject" id="exampleModalLongTitle"></h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <h6><span id="np_accept_name" class="driver_accepted_msg"></span></h6>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-primary"><a href="{{ route('orders') }}" id="notification_accepted_a">{{trans('lang.go')}}</a></button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal fade" id="advertisement_accepted_notification" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered notification-main" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title advertisement_accepted_sub" id="exampleModalLongTitle"></h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <h6><span id="advertisement_accepted_msg" class="advertisement_accepted_msg"></span></h6>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-primary"><a href="{{ route('advertisements') }}" id="advertisement_accepted_route">{{trans('lang.go')}}</a></button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal fade" id="advertisement_canceled_notification" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered notification-main" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title advertisement_cancelled_sub" id="exampleModalLongTitle"></h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <h6><span id="advertisement_cancelled_msg" class="advertisement_cancelled_msg"></span></h6>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-primary"><a href="{{ route('advertisements') }}" id="advertisement_canceled_route">{{trans('lang.go')}}</a></button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal fade" id="advertisement_paused_notification" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered notification-main" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title advertisement_paused_sub" id="exampleModalLongTitle"></h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <h6><span id="advertisement_paused_msg" class="advertisement_paused_msg"></span></h6>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-primary"><a href="{{ route('advertisements') }}" id="advertisement_paused_route">{{trans('lang.go')}}</a></button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal fade" id="advertisement_resumed_notification" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered notification-main" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title advertisement_resumed_sub" id="exampleModalLongTitle"></h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <h6><span id="advertisement_resumed_msg" class="advertisement_resumed_msg"></span></h6>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-primary"><a href="{{ route('advertisements') }}" id="advertisement_resumed_route">{{trans('lang.go')}}</a></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <script src="{{ asset('assets/plugins/jquery/jquery.min.js') }}"></script>
        <script src="{{ asset('assets/plugins/bootstrap/js/popper.min.js') }}"></script>
        <script src="{{ asset('assets/plugins/bootstrap/js/bootstrap.min.js') }}"></script>
        <script src="{{ asset('js/jquery.slimscroll.js') }}"></script>
        <script src="{{ asset('js/waves.js') }}"></script>
        <script src="{{ asset('js/sidebarmenu.js') }}"></script>
        <script src="{{ asset('assets/plugins/sticky-kit-master/dist/sticky-kit.min.js') }}"></script>
        <script src="{{ asset('assets/plugins/sparkline/jquery.sparkline.min.js') }}"></script>
        <script src="{{ asset('js/custom.min.js') }}"></script>
        <script src="{{ asset('assets/plugins/select2/dist/js/select2.min.js') }}"></script>
        <script src="{{ asset('js/toastr.min.js') }}"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

        <!-- Datatable script -->

        <script type="text/javascript" src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
        <script type="text/javascript" src="https://cdn.datatables.net/responsive/2.4.1/js/dataTables.responsive.min.js"></script>
        <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-timepicker/0.5.2/js/bootstrap-timepicker.min.js"></script>
        <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/2.2.3/js/dataTables.buttons.min.js"></script>
        {{-- F112: the export libraries (xlsx 0.9 MB, jsPDF + autotable 0.4 MB) load only when "Export as" is clicked
             (spideliLoadScripts in exportData below); jszip and pdfmake + its fonts (2.1 MB) are not needed at all: every
             export goes through exportData(), never DataTables' own Excel / PDF code. --}}
        <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/2.2.3/js/buttons.html5.min.js"></script>
        <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/2.2.3/js/buttons.print.min.js"></script>
        <script type="text/javascript">
            /* F112: the Excel / PDF buttons are shown without jszip / pdfmake (their action is always exportData()) */
            ['excelHtml5', 'pdfHtml5'].forEach(function (name) {
                var b = $.fn.dataTable && $.fn.dataTable.ext.buttons[name];
                if (b) { b.available = function () { return true; }; }
            });
        </script>
        <script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
        <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker@4.0.2/daterangepicker.min.js"></script>

        <script type="text/javascript">
            
            jQuery(window).scroll(function() {
                var scroll = jQuery(window).scrollTop();
                if (scroll <= 60) {
                    jQuery("body").removeClass("sticky");
                } else {
                    jQuery("body").addClass("sticky");
                }
            });           
            const datatableLang = {
                "decimal":        "",
                "emptyTable":     "{{ trans('lang.no_record_found') }}",
                "info":           "{{ trans('lang.datatable_info') }}", 
                "infoEmpty":      "{{ trans('lang.datatable_info_empty') }}", 
                "infoFiltered":   "{{ trans('lang.datatable_info_filtered') }}", 
                "lengthMenu":     "{{ trans('lang.datatable_length_menu') }}",
                "loadingRecords": "{{ trans('lang.loading') }}",
                "processing":     "{{ trans('lang.processing') }}",
                "search":         "{{ trans('lang.search') }}",
                "zeroRecords":    "{{ trans('lang.no_record_found') }}",
                "paginate": {
                    "first":      "{{ trans('lang.first') }}",
                    "last":       "{{ trans('lang.last') }}",
                    "next":       "{{ trans('lang.next') }}",
                    "previous":   "{{ trans('lang.previous') }}"
                },
                "aria": {
                    "sortAscending":  ": {{ trans('lang.sort_asc') }}",
                    "sortDescending": ": {{ trans('lang.sort_desc') }}"
                }
            };
        </script>

        <script src="{{ asset('js/chosen.jquery.js') }}"></script>
        <script src="{{ asset('js/bootstrap-tagsinput.js') }}"></script>

        {{-- Defined BEFORE @yield('scripts'): page scripts call these while they
             run, and anything declared after the yield does not exist yet. --}}
        <script type="text/javascript">


            /* Switches the panel to another of this account's stores. Writes the
             * selection and reloads - every screen reads the selected store, so
             * the whole panel follows. */
            async function selectStore(ownerUserId, storeId) {
                const db = firebase.firestore();

                const stores = await db.collection('vendors')
                    .where('author', '==', ownerUserId).get();

                const owns = stores.docs.some(function (doc) {
                    return (doc.data().id || doc.id) === storeId;
                });

                if (!owns) {
                    return false;
                }

                await db.collection('users').doc(ownerUserId).update({ 'vendorID': storeId });

                /* The paywall flag is a MySQL column, written once at login. The
                 * store has just changed, so the answer may have changed with it
                 * - without this a vendor could switch from a subscribed store to
                 * an unsubscribed one and keep the access they had. */
                await refreshSubscriptionFlag(ownerUserId);

                return true;
            }

            /* Recomputes the paywall flag for the store now selected and records
             * it against the logged-in session. Failing to reach the server is
             * not fatal: the page still reloads and the flag is corrected at the
             * next login, so the vendor is never stranded by a network blip. */
            async function refreshSubscriptionFlag(ownerUserId) {
                try {
                    const subscribed = await storeIsSubscribed(ownerUserId);

                    await $.ajax({
                        type: 'POST',
                        url: "{{ route('setSubcriptionFlag') }}",
                        data: {
                            isSubscribed: subscribed ? 'true' : 'false'
                        },
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        }
                    });
                } catch (err) {
                    console.error("Could not refresh the subscription flag:", err);
                }
            }


            /* Fills the header's region list with the regions this account's
             * stores are in - not every region on the platform, which would
             * mostly be places the vendor does not trade in.
             *
             * An owner may hold stores in several regions; an employee belongs
             * to one store and sees that store's region alone.
             *
             * Choosing a region moves the panel to a store in it - see
             * switchToRegion() below. The panel works on one store at a time, so
             * "show me France" means "work on my France store".
             *
             * The header markup is included before this script block, so it
             * cannot call this itself - the ready handler below does, once
             * everything is parsed. */
            /* The account's stores, kept so the region picker can move between
             * them without asking Firestore again. */
            var headerRegionStores = [];

            async function loadHeaderRegions(ownerUserId) {
                const $select = $('#region_dropdown');

                if (!$select.length) {
                    return;
                }

                try {
                    const db = firebase.firestore();
                    const role = "{{ $authRole ?? '' }}";
                    const employeeStoreId = "{{ $empVendorId ?? '' }}";

                    /* A Real Estate agency (or its agent) or property owner has no store: the header shows the region
                     * chosen at sign-up, changed in My agency / My profile (user, 9 Dec). null = not one of them. */
                    const reRegionId = @json(isset($reAgency) ? (string)($reAgency['regionId'] ?? '') : (isset($reOwner) ? (string)($reOwner['regionId'] ?? '') : (isset($ptPartner) ? (string)(((array)($ptPartner['regionIds'] ?? []))[0] ?? '') : (isset($trCompany) ? (string)($trCompany['regionId'] ?? '') : (isset($rmCompany) ? (string)($rmCompany['regionId'] ?? '') : null)))));
                    if (reRegionId !== null) {
                        if (!reRegionId) {
                            return;
                        }
                        const reRegion = await db.collection('regions').doc(reRegionId).get();
                        if (!reRegion.exists) {
                            return;
                        }
                        $select.empty().append($('<option></option>').attr('value', reRegionId).text(reRegion.data().name || ''));
                        $select.val(reRegionId);
                        $('#region_dropdown_box').css('display', 'flex');
                        return;
                    }

                    let stores;

                    if (role === 'vendor') {
                        if (!ownerUserId) {
                            return;
                        }
                        stores = await db.collection('vendors').where('author', '==', ownerUserId).get();
                    } else {
                        if (!employeeStoreId) {
                            return;
                        }
                        stores = await db.collection('vendors').where('id', '==', employeeStoreId).get();
                    }

                    const regionIds = [];

                    headerRegionStores = [];

                    stores.docs.forEach(function (doc) {
                        const store = doc.data();
                        const regionId = store.regionId;

                        headerRegionStores.push({
                            id: store.id || doc.id,
                            regionId: regionId || '',
                            title: store.title || ''
                        });

                        if (regionId && regionIds.indexOf(regionId) === -1) {
                            regionIds.push(regionId);
                        }
                    });

                    if (!regionIds.length) {
                        return;
                    }

                    const regions = [];

                    for (const regionId of regionIds) {
                        const snapshot = await db.collection('regions').doc(regionId).get();

                        if (snapshot.exists) {
                            regions.push({ id: regionId, name: snapshot.data().name || '' });
                        }
                    }

                    if (!regions.length) {
                        return;
                    }

                    regions.sort(function (a, b) {
                        return a.name.localeCompare(b.name);
                    });

                    regions.forEach(function (region) {
                        $select.append($('<option></option>').attr('value', region.id).text(region.name));
                    });

                    /* Opens on the region the panel is working in. */
                    const current = await resolveCurrentStore(ownerUserId);

                    if (current && current.regionId) {
                        $select.val(current.regionId);
                    }

                    /* An employee belongs to one store and has nothing to move
                     * between, so the picker stays a label for them. */
                    if (role === 'vendor') {
                        $select.on('change', function () {
                            switchToRegion(ownerUserId, $(this).val());
                        });
                    }

                    $('#region_dropdown_box').css('display', 'flex');
                } catch (err) {
                    console.error("Could not load the header regions:", err);
                }
            }

            /* Moves the panel to a store in the chosen region.
             *
             * The panel works on one store at a time, so "show me France" means
             * "work on my France store". Everything - items, orders, point of
             * sale, coupons - follows the store, and so follows the region.
             *
             * With more than one store in that region the first by name is
             * taken; the vendor can pick a specific one from My Stores. If the
             * store already selected is in that region, nothing moves. */
            async function switchToRegion(ownerUserId, regionId) {
                if (!regionId) {
                    return;
                }

                const inRegion = headerRegionStores.filter(function (store) {
                    return store.regionId === regionId;
                });

                if (!inRegion.length) {
                    return;
                }

                const currentId = await resolveCurrentStoreId(ownerUserId);

                if (inRegion.some(function (store) { return store.id === currentId; })) {
                    return;
                }

                inRegion.sort(function (a, b) {
                    return a.title.localeCompare(b.title);
                });

                jQuery("#data-table_processing").show();

                const switched = await selectStore(ownerUserId, inRegion[0].id);

                if (!switched) {
                    jQuery("#data-table_processing").hide();
                    return;
                }

                window.location.reload();
            }

            $(document).ready(function () {
                loadHeaderRegions("{{ $vendorUserId ?? '' }}");
            });



        </script>

        @if (session('mycoolpay_error'))
        <script>
            /* #92: why a MyCoolPay payment did not start or was not accepted. */
            (function (msg) {
                var show = function () { if (window.Swal) { Swal.fire({icon: 'error', text: msg}); } else { alert(msg); } };
                if (document.readyState === 'complete') { show(); } else { window.addEventListener('load', show); }
            })({!! json_encode((string)session('mycoolpay_error')) !!});
        </script>
        @endif
        @auth
        @if (in_array($authRole ?? '', ['vendor', 'employee'], true))
        @include('layouts._web_push_panel', ['spPanel' => 'store'])   {{-- F83: browser notifications --}}
        @endif
        @endauth
        @yield('scripts')

        <script type="text/javascript">
        
            var route1 = '{{ route('orders.edit', ':id') }}';
            var booktable = '{{ route('booktable.edit', ':id') }}';

            var languages_list_main = [];
            var database = firebase.firestore();

            var version = database.collection('settings').doc("Version");

            version.get().then(async function(snapshots) {
                var version_data = snapshots.data();
                if (version_data == undefined) {
                    database.collection('settings').doc('Version').set({});
                }
                try {
                    $('.web_version').html("V:" + version_data.web_version);
                } catch (error) {

                }
            });

            var orderPlacedSubject = '';
            var orderPlacedMsg = '';
            var dineInPlacedSubject = '';
            var dineInPlacedMsg = '';
            var driverAcceptedMsg = '';
            var driverAcceptedSubject = '';
            var scheduleOrderPlacedSubject = '';
            var scheduleOrderPlacedMsg = '';
            var storeOrderCompletedSubject = '';
            var storeOrderCompletedMsg = '';
            var storeOrderAcceptedSubject = '';
            var storeOrderAcceptedMsg = '';

            var storeOrderInTransitSubject = "";
            var storeOrderInTransitMsg = "";
            var authRole = "{{ $authRole }}";
            var empVendorId = "{{ $empVendorId }}";
            
            database.collection('dynamic_notification').get().then(async function(snapshot) {
                if (snapshot.docs.length > 0) {
                    snapshot.docs.map(async (listval) => {
                        val = listval.data();

                        if (val.type == "dinein_placed") {

                            dineInPlacedSubject = val.subject;
                            dineInPlacedMsg = val.message;

                        } else if (val.type == "order_placed") {

                            orderPlacedSubject = val.subject;
                            orderPlacedMsg = val.message;

                        } else if (val.type == "driver_accepted") {

                            driverAcceptedSubject = val.subject;
                            driverAcceptedMsg = val.message;

                        } else if (val.type == "schedule_order") {

                            scheduleOrderPlacedSubject = val.subject;
                            scheduleOrderPlacedMsg = val.message;
                        } else if (val.type == "store_completed") {
                            storeOrderCompletedSubject = val.subject;
                            storeOrderCompletedMsg = val.message;

                        } else if (val.type == "store_accepted") {
                            storeOrderAcceptedSubject = val.subject;
                            storeOrderAcceptedMsg = val.message;

                        } else if (val.type == "store_intransit") {
                            storeOrderInTransitSubject = val.subject;
                            storeOrderInTransitMsg = val.message;

                        } else if (val.type == "advertisement_approved") {
                            advApprovedSub = val.subject;
                            advApprovedMsg = val.message;
                        } else if (val.type == "advertisement_cancelled") {
                            advCancelledSub = val.subject;
                            advCancelledMsg = val.message;
                        } else if (val.type == "advertisement_paused") {
                            advPausedSub = val.subject;
                            advPausedMsg = val.message;
                        } else if (val.type == "advertisement_resumed") {
                            advResumedSub = val.subject;
                            advResumedMsg = val.message;
                        }
                    });
                }
            });

            var pageloadded = 0;
            database.collection('vendor_orders').where('vendor.author', "==", cuser_id).onSnapshot(function(doc) {
                if (pageloadded) {
                    doc.docChanges().forEach(function(change) {
                        val = change.doc.data();
                        if (section_id == val.section_id) {
                            if (change.type == "added") {
                                if (val.status == "Order Placed") {

                                    if (val.scheduleTime != undefined && val.scheduleTime != null && val
                                        .scheduleTime != '') {
                                        $('.order_subject').text(scheduleOrderPlacedSubject);
                                        $('.order_message').text(scheduleOrderPlacedMsg);
                                    } else {
                                        $('.order_subject').text(orderPlacedSubject);
                                        $('.order_message').text(orderPlacedMsg);
                                    }
                                    if (route1) {
                                        jQuery("#notification_url").attr("href", route1.replace(':id', val.id));
                                    }
                                    jQuery("#notification_order").modal('show');

                                }
                            } else if (change.type == "modified") {

                                if (val.status == "Order Placed") {

                                    if (!val.hasOwnProperty('estimatedTimeToPrepare')) {

                                        if (route1) {
                                            jQuery("#notification_url").attr("href", route1.replace(':id', val
                                                .id));
                                        }
                                        if (val.scheduleTime != undefined && val.scheduleTime != null && val
                                            .scheduleTime != '') {
                                            $('.order_subject').text(scheduleOrderPlacedSubject);
                                            $('.order_message').text(scheduleOrderPlacedMsg);
                                        } else {
                                            $('.order_subject').text(orderPlacedSubject);
                                            $('.order_message').text(orderPlacedMsg);
                                        }
                                        jQuery("#notification_order").modal('show');
                                    }

                                } else if (val.status == "Driver Accepted") {
                                    $('.driver_accepted_subject').text(driverAcceptedSubject);
                                    $('.driver_accepted_msg').text(driverAcceptedMsg);
                                    if (route1) {
                                        jQuery("#notification_accepted_a").attr("href", route1.replace(':id',
                                            val.id));
                                    }
                                    jQuery("#notification_accepted_order").modal('show');
                                }
                            }
                        }
                    });
                } else {
                    pageloadded = 1;
                }
            });

            var pageloadded_book = 0;
            
            let vendorIdForDineIn = '';          

            var pageLoadedAdvertisement = 0;           
           
            database.collection('users').where('id', '==', cuser_id).get().then(async function(snapshots) {
                
                var userData = snapshots.docs[0].data();

                setCookie('isStoreDocumentVerify_'+userData.id, userData.isDocumentVerify, 365);
                setCookie('isAutoVerify_'+userData.id, userData.isAutoVerify, 365);
                setCookie('isvendorID_'+userData.id, userData.vendorID, 365);

                var photoURL = userData.profilePictureURL 
                    ? userData.profilePictureURL 
                    : "{{ asset('images/users/user-2.png') }}";

                document.querySelectorAll('.userimage').forEach(function(img) {
                    img.src = photoURL;
                    img.onerror = function() {
                        this.onerror = null;
                        this.src = "{{ asset('images/users/user-2.png') }}";
                    };
                });

                if (userData.hasOwnProperty('vendorID') && userData.vendorID != '' && userData.vendorID != null) {
                    vendorId = userData.vendorID;
                    database.collection('advertisements').where('vendorId', "==", vendorId).onSnapshot(function(doc) {
                        if (pageLoadedAdvertisement) {
                            doc.docChanges().forEach(function(change) {
                                val = change.doc.data();
                                var recentlyModifiedAd = localStorage.getItem('storeModifiedAd');

                                if (recentlyModifiedAd === val.id) {
                                    localStorage.removeItem('storeModifiedAd');
                                    return;
                                }
                                if (change.type == "modified") {
                                    var routeAdview = "{{ route('advertisements.view', ':id') }}";
                                    routeAdview = routeAdview.replace(':id', val.id);
                                    if (val.status == 'approved') {
                                        if (val.status == 'approved' && val.isPaused) {
                                            $('.advertisement_paused_sub').html(advPausedSub);
                                            $('.advertisement_paused_msg').html(advPausedMsg);
                                            $('#advertisement_paused_notification').modal('show');
                                            $('#advertisement_paused_route').attr('href', routeAdview);
                                        } else if (val.status == 'approved' && val.isPaused == null) {
                                            $('.advertisement_accepted_msg').html(advApprovedMsg);
                                            $('.advertisement_accepted_sub').html(advApprovedSub);
                                            $('#advertisement_accepted_notification').modal('show');
                                            $('#advertisement_accepted_route').attr('href', routeAdview);
                                        } else {
                                            $('.advertisement_resumed_sub').html(advResumedSub);
                                            $('.advertisement_resumed_msg').html(advResumedMsg);
                                            $('#advertisement_resumed_notification').modal('show');
                                            $('#advertisement_resumed_route').attr('href', routeAdview);
                                        }
                                    } else if (val.status == 'canceled') {
                                        $('.advertisement_cancelled_sub').html(advCancelledSub);
                                        $('.advertisement_cancelled_msg').html(advCancelledMsg);
                                        $('#advertisement_canceled_notification').modal('show');
                                        $('#advertisement_canceled_route').attr('href', routeAdview);
                                    }
                                }
                            })
                        } else {
                            pageLoadedAdvertisement = 1;
                        }
                    })
                }
                

                let vendorIdForOrders = '';

                if (authRole === 'vendor') {
                    vendorIdForOrders = cuser_id;           // Most common case
                    
                } 
                else if (authRole === 'employee') {
                    vendorIdForOrders = empVendorId;        // This is the vendor's ID for the employee
                }

                if (!vendorIdForOrders) {
                    console.log("No vendor ID found for notifications");
                    return;
                }

                let shouldListen = true;

                if (authRole === 'employee') {
                    const permResult = await getEmployeePermissionForTitle(cuser_id, 'Manage Order');
                    
                    if (permResult && permResult.isActive === true) {
                        shouldListen = true;                        
                    } else {
                        shouldListen = false;                       
                    }
                }

                if (shouldListen) {
                    var pageloadded = 0;

                    database.collection('vendor_orders')
                        .where('vendor.id', '==', vendorIdForOrders)     
                        .onSnapshot(function(doc) {

                            if (pageloadded) {
                                doc.docChanges().forEach(function(change) {
                                    val = change.doc.data();

                                    if (section_id == val.section_id) {

                                        if (change.type == "added") {
                                            if (val.status == "Order Placed") {

                                                if (val.scheduleTime != undefined && val.scheduleTime != null && val.scheduleTime != '') {
                                                    $('.order_subject').text(scheduleOrderPlacedSubject);
                                                    $('.order_message').text(scheduleOrderPlacedMsg);
                                                } else {
                                                    $('.order_subject').text(orderPlacedSubject);
                                                    $('.order_message').text(orderPlacedMsg);
                                                }
                                                if (route1) {
                                                    jQuery("#notification_url").attr("href", route1.replace(':id', val.id));
                                                }
                                                jQuery("#notification_order").modal('show');
                                            }
                                        } 
                                        else if (change.type == "modified") {

                                            if (val.status == "Order Placed" && !val.hasOwnProperty('estimatedTimeToPrepare')) {

                                                if (route1) {
                                                    jQuery("#notification_url").attr("href", route1.replace(':id', val.id));
                                                }
                                                if (val.scheduleTime != undefined && val.scheduleTime != null && val.scheduleTime != '') {
                                                    $('.order_subject').text(scheduleOrderPlacedSubject);
                                                    $('.order_message').text(scheduleOrderPlacedMsg);
                                                } else {
                                                    $('.order_subject').text(orderPlacedSubject);
                                                    $('.order_message').text(orderPlacedMsg);
                                                }
                                                jQuery("#notification_order").modal('show');

                                            } else if (val.status == "Driver Accepted") {
                                                $('.driver_accepted_subject').text(driverAcceptedSubject);
                                                $('.driver_accepted_msg').text(driverAcceptedMsg);
                                                if (route1) {
                                                    jQuery("#notification_accepted_a").attr("href", route1.replace(':id', val.id));
                                                }
                                                jQuery("#notification_accepted_order").modal('show');
                                            }
                                        }
                                    }
                                });
                            } else {
                                pageloadded = 1;
                            }
                        });
                }
                //Dine in request notification
                if (authRole === 'vendor') {
                    vendorIdForDineIn = cuser_id;          
                } 
                if (authRole === 'employee') {
                    let snapshot = await database.collection('vendors').doc(empVendorId).get();

                    if (snapshot.exists) {
                        let data = snapshot.data();
                        vendorIdForDineIn = data.author;  
                    } else {
                        console.log('Vendor not found');
                    }
                            
                }
                if (vendorIdForDineIn) {
                    let shouldListenDineIn = true;

                    if (authRole === 'employee') {
                        const permResult = await getEmployeePermissionForTitle(cuser_id, 'Dine in Request');
                        
                        if (permResult && permResult.isActive === true) {
                            shouldListenDineIn = true;
                        } else {
                            shouldListenDineIn = false;
                        }
                    }

                    if (shouldListenDineIn) {
                        var pageloadded_book = 0;

                        database.collection('booked_table')
                            .where('vendor.author', '==', vendorIdForDineIn)     
                            .onSnapshot(function(doc) {

                                if (pageloadded_book) {
                                    doc.docChanges().forEach(function(change) {
                                        val = change.doc.data();

                                        if (change.type == "added") {
                                            if (val.status == "Order Placed") {

                                                if (booktable) {
                                                    jQuery("#notification_book_table_url").attr("href", booktable.replace(':id', val.id));
                                                }
                                                $('.dinein_order_subject').text(dineInPlacedSubject);
                                                $('.dinein_order_msg').text(dineInPlacedMsg);
                                                jQuery("#notification_book_table_order").modal('show');
                                            }
                                        }
                                    });
                                } else {
                                    pageloadded_book = 1;
                                }
                            });
                    }
                }
            });

            var langcount = 0;
            var languages_list = database.collection('settings').doc('languages');
            languages_list.get().then(async function(snapshotslang) {
                snapshotslang = snapshotslang.data();
                if (snapshotslang != undefined) {
                    snapshotslang = snapshotslang.list;
                    languages_list_main = snapshotslang;
                    snapshotslang.forEach((data) => {
                        if (data.isActive == true) {
                            langcount++;
                            $('#language_dropdown').append($("<option></option>").attr("value", data.slug)
                                .text(data.title));
                        }
                    });
                    if (langcount > 1) {
                        $("#language_dropdown_box").css('visibility', 'visible');
                    }
                    <?php if (session()->get('locale')) { ?>
                    $("#language_dropdown").val("<?php echo session()->get('locale'); ?>");
                    <?php } ?>

                }
            });

            var url = "{{ route('changeLang') }}";

            $(".changeLang").change(function() {
                var slug = $(this).val();
                languages_list_main.forEach((data) => {
                    if (slug == data.slug) {
                        if (data.is_rtl == undefined) {
                            setCookie('is_rtl', 'false', 365);
                        } else {

                            setCookie('is_rtl', data.is_rtl.toString(), 365);
                        }
                        window.location.href = url + "?lang=" + slug;
                    }
                });
            });

            function getCookie(cname) {
                let name = cname + "=";
                let ca = document.cookie.split(';');
                for (let i = 0; i < ca.length; i++) {
                    let c = ca[i];
                    while (c.charAt(0) == ' ') {
                        c = c.substring(1);
                    }
                    if (c.indexOf(name) == 0) {
                        return c.substring(name.length, c.length);
                    }
                }
                return "";
            }
    
            function setCookie(cname, cvalue, exdays) {
                const d = new Date();
                d.setTime(d.getTime() + (exdays * 24 * 60 * 60 * 1000));
                let expires = "expires=" + d.toUTCString();
                document.cookie = cname + "=" + cvalue + ";" + expires + ";path=/";
            }

            database.collection('settings').doc("notification_setting").get().then(async function(snapshots) {
                var data = snapshots.data();
                serviceJson = data.serviceJson;
                if (serviceJson != '' && serviceJson != null) {
                    $.ajax({
                        type: 'POST',
                        data: {
                            serviceJson: btoa(serviceJson),
                        },
                        url: "{{ route('storeServiceFile') }}",
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(data) {
                            checkFlag = true;
                        }
                    });
                }
            });

            //On delete item delete image also from bucket general code
            const deleteDocumentWithImage = async (collection, id, singleImageField, arrayImageField) => {
                // Reference to the Firestore document
                const docRef = database.collection(collection).doc(id);
                try {
                    const doc = await docRef.get();
                    if (!doc.exists) {
                        console.log("No document found for deletion");
                        return;
                    }

                    const data = doc.data();

                    // Handle single image deletion
                    const item_file_name = data[singleImageField] || ''; // Single image field
                    if (item_file_name) {
                        await deleteImageFromBucket(item_file_name);
                    }

                    // Handle array of images deletion
                    const item_photos = data[arrayImageField] || []; // Photos array field
                    if (item_photos.length > 0) {
                        for (let i = 0; i < item_photos.length; i++) {
                            const photoUrl = item_photos[i];
                            if (photoUrl) {
                                await deleteImageFromBucket(photoUrl);
                            }
                        }
                    }

                    // Handle variant images deletion            
                    const item_attribute = data.item_attribute || {}; // Access item_attribute
                    const variants = item_attribute.variants || []; // Access variants array inside item_attribute
                    if (variants.length > 0) {
                        for (let i = 0; i < variants.length; i++) {
                            const variantImageUrl = variants[i].variant_image;
                            if (variantImageUrl) {
                                await deleteImageFromBucket(variantImageUrl);
                            }
                        }
                    }

                    // Optionally delete the Firestore document after image deletion
                    await docRef.delete();
                } catch (error) {
                    console.error("Error deleting document and images:", error);
                }
            };

            const deleteImageFromBucket = async (imageUrl) => {
                try {
                    const storageRef = firebase.storage().ref();

                    // Check if the imageUrl is a full URL or just a child path
                    let oldImageUrlRef;
                    if (imageUrl.includes('https://')) {
                        // Full URL
                        oldImageUrlRef = storageRef.storage.refFromURL(imageUrl);
                    } else {
                        // Child path, use ref instead of refFromURL
                        oldImageUrlRef = storageRef.storage.ref(imageUrl);
                    }
                    var envBucket = "<?php echo env('FIREBASE_STORAGE_BUCKET'); ?>";
                    var imageBucket = oldImageUrlRef.bucket;
                    // Check if the bucket name matches
                    if (imageBucket === envBucket) {
                        // Delete the image
                        await oldImageUrlRef.delete();
                        console.log("Image deleted successfully.");
                    }
                } catch (error) {

                }
            };

            /* F112: scripts loaded on demand, once (a second call waits for the first). */
            var spideliScriptLoads = {};
            function spideliLoadScripts(urls) {
                return urls.reduce(function (p, url) {
                    return p.then(function () {
                        if (!spideliScriptLoads[url]) {
                            spideliScriptLoads[url] = new Promise(function (resolve, reject) {
                                var s = document.createElement('script');
                                s.src = url;
                                s.onload = resolve;
                                s.onerror = function () { delete spideliScriptLoads[url]; reject(new Error('Could not load ' + url)); };
                                document.head.appendChild(s);
                            });
                        }
                        return spideliScriptLoads[url];
                    });
                }, Promise.resolve());
            }
            var SPIDELI_EXPORT_LIBS = {
                excel: ['https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.1/xlsx.full.min.js'],
                pdf: ['https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js', 'https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.24/jspdf.plugin.autotable.min.js']
            };
            /* F112: a file download without FileSaver (exportData's CSV called saveAs(), defined nowhere: the CSV export failed). */
            function spideliSaveBlob(blob, name) {
                var a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = name;
                document.body.appendChild(a);
                a.click();
                setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1000);
            }
            if (typeof window.saveAs !== 'function') {
                window.saveAs = spideliSaveBlob;
            }

            /* F113: a section's amounts per region (sections/{id}.regionAmounts {regionId: {platformFee, referralAmount,
             * adminCommission, productServiceCommission}}, each optional). Returns the section as it applies in that region
             * (a copy; the same keys): the region's platform fee and referral amount, and its admin / product commission when
             * the section's type is "fixed" (a percentage is the same in every currency). Missing = the section's own amount.
             * The same rule as App\Helpers\SectionRegion::forRegion() and the other panels / apps. */
            function spideliSectionForRegion(section, regionId) {
                var a = section && regionId && section.regionAmounts ? section.regionAmounts[regionId] : null;
                if (!a) {
                    return section;
                }
                var amount = function (v) {
                    if (v === null || v === undefined || v === '' || typeof v === 'boolean' || isNaN(parseFloat(v)) || !isFinite(v) || parseFloat(v) < 0) {
                        return null;
                    }
                    return parseFloat(v);
                };
                var like = function (old, v) { return typeof old === 'string' ? String(v) : v; };
                var out = Object.assign({}, section);
                var v;
                if ((v = amount(a.platformFee)) !== null && out.platformFee && typeof out.platformFee === 'object') {
                    out.platformFee = Object.assign({}, out.platformFee, { fee: like(out.platformFee.fee, v) });
                }
                if ((v = amount(a.referralAmount)) !== null) {
                    out.referralAmount = like(out.referralAmount === undefined ? '' : out.referralAmount, v);
                }
                if ((v = amount(a.adminCommission)) !== null && out.adminCommision && out.adminCommision.type === 'fixed') {
                    out.adminCommision = Object.assign({}, out.adminCommision, { commission: like(out.adminCommision.commission, v) });
                }
                if ((v = amount(a.productServiceCommission)) !== null && out.productServiceCommission && out.productServiceCommission.type === 'fixed') {
                    out.productServiceCommission = Object.assign({}, out.productServiceCommission, { commission: like(out.productServiceCommission.commission, v) });
                }
                return out;
            }

            function exportData(dt, format, config) {
                var libs = SPIDELI_EXPORT_LIBS[format] || [];
                if (!libs.length) {
                    return exportDataNow(dt, format, config);
                }
                $('body').css('cursor', 'progress');
                return spideliLoadScripts(libs).then(function () {
                    $('body').css('cursor', '');
                    return exportDataNow(dt, format, config);
                }, function (e) {
                    $('body').css('cursor', '');
                    alert(e.message);
                });
            }

            function exportDataNow(dt, format, config) {
                const {
                    columns,
                    fileName = 'Export',
                } = config;

                const filteredRecords = dt.ajax.json().filteredData;

                const fieldTypes = {};
                const dataMapper = (record) => {
                    return columns.map((col) => {
                        const value = record[col.key];
                        if (!fieldTypes[col.key]) {
                            if (value === true || value === false) {
                                fieldTypes[col.key] = 'boolean';
                            } else if (value && typeof value === 'object' && value.seconds) {
                                fieldTypes[col.key] = 'date';
                            } else if (typeof value === 'number') {
                                fieldTypes[col.key] = 'number';
                            } else if (typeof value === 'string') {
                                fieldTypes[col.key] = 'string';
                            } else {
                                fieldTypes[col.key] = 'string';
                            }
                        }

                        switch (fieldTypes[col.key]) {
                            case 'boolean':
                                return value ? 'Yes' : 'No';
                            case 'date':
                                return value ? new Date(value.seconds * 1000).toLocaleString() : '-';
                            case 'number':
                                return typeof value === 'number' ? value : 0;
                            case 'string':
                            default:
                                return value || '-';
                        }
                    });
                };

                const tableData = filteredRecords.map(dataMapper);

                const data = [columns.map(col => col.header), ...tableData];

                const columnWidths = columns.map((_, colIndex) =>
                    Math.max(...data.map(row => row[colIndex]?.toString().length || 0))
                );

                if (format === 'csv') {
                    const csv = data.map(row => row.map(cell => {
                        if (typeof cell === 'string' && (cell.includes(',') || cell.includes('\n') || cell.includes(
                                '"'))) {
                            return `"${cell.replace(/"/g, '""')}"`;
                        }
                        return cell;
                    }).join(',')).join('\n');

                    const blob = new Blob([csv], {
                        type: 'text/csv;charset=utf-8;'
                    });
                    saveAs(blob, `${fileName}.csv`);
                } else if (format === 'excel') {
                    const ws = XLSX.utils.aoa_to_sheet(data, {
                        cellDates: true
                    });

                    ws['!cols'] = columnWidths.map(width => ({
                        wch: Math.min(width + 5, 30)
                    }));

                    const wb = XLSX.utils.book_new();
                    XLSX.utils.book_append_sheet(wb, ws, 'Data');
                    XLSX.writeFile(wb, `${fileName}.xlsx`);
                } else if (format === 'pdf') {

                    const {
                        jsPDF
                    } = window.jspdf;
                    const doc = new jsPDF('l', 'mm', 'a4'); // Landscape for more width

                    doc.setFontSize(12);
                    doc.text(fileName, 14, 16);

                    doc.autoTable({
                        head: [columns.map(col => col.header)],
                        body: tableData,
                        startY: 20,
                        theme: 'striped',
                        styles: {
                            cellPadding: 1,
                            fontSize: 8,
                            overflow: 'linebreak',
                        },
                        columnStyles: {
                            0: {
                                cellWidth: 'auto'
                            }, // Adjust first column automatically
                        },
                        margin: {
                            top: 30,
                            bottom: 30
                        },
                        pageBreak: 'auto', // Ensures page break for long content
                    });

                    doc.save(`${fileName}.pdf`);

                } else {
                    console.error('Unsupported format');
                }
            }
            /* ---- The global Admin Commission switch (client, 14 Oct, option A) -----
             * Settings > Admin Commission > "Enable Admin Commission" is the MASTER of
             * ALL admin commission - a section's, and a store's or provider's own rate.
             * Off (or not saved yet): no commission is charged anywhere. On: as before.
             * Spec for the apps: admin docs/APP-SPEC-GLOBAL-COMMISSION-SWITCH.md. */
            var globalAdminCommissionPromise = null;

            function globalAdminCommissionOn() {
                if (!globalAdminCommissionPromise) {
                    globalAdminCommissionPromise = firebase.firestore().collection('settings').doc('AdminCommission').get()
                        .then(function (snap) { return !!(snap.exists && snap.data().isEnabled === true); })
                        .catch(function (err) { console.error('global commission switch could not be read', err); return false; });
                }
                return globalAdminCommissionPromise;
            }

            async function getEmployeePermissionForTitle(userId, permissionTitle) {
                if (!userId || !permissionTitle) {
                    return { isActive: false };
                }

                try {
                    // 1. Get user
                    const userSnap = await database.collection('users')
                        .where('id', '==', userId)
                        .limit(1)
                        .get();

                    if (userSnap.empty) {
                        return { isActive: false };
                    }

                    const userData = userSnap.docs[0].data();

                    if (!userData.employeePermissionId) {
                        return { isActive: false };
                    }

                    // 2. Get role
                    const roleSnap = await database.collection('vendor_employee_roles')
                        .doc(userData.employeePermissionId)
                        .get();

                    if (!roleSnap.exists) {
                        return { isActive: false };
                    }

                    const roleData = roleSnap.data();

                    if (roleData.isEnable !== true) {
                        return { isActive: false };
                    }

                    // 3. Find permission
                    const perm = (roleData.permissions || []).find(p => p.title === permissionTitle);

                    if (!perm) {
                        return { isActive: false };
                    }

                    // Return the same field name you're already using
                    return {
                        isActive: !!perm.isActive
                    };

                } catch (err) {
                    console.error("Error fetching employee permission:", err);
                    return { isActive: false };
                }
            }
            async function getCountryFromLatLng(lat, lng) {
                const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`;
                const response = await fetch(url, {
                    headers: {
                        'Accept': 'application/json'
                    }
                });
                const data = await response.json();
                return data?.address?.country || '';
            }

            /* A store's region: its own regionId, else the region its zone belongs
             * to. Anything a store creates inherits this, otherwise the record is
             * invisible once an admin filters by region.
             *
             * The zone fallback covers stores stamped before regions existed that
             * have not saved their profile since. */
            /* The regions a zone serves.
             *
             * `regionIds` is the array a zone carries today; the legacy
             * `regionId` is read only when the array is absent, which is the
             * rule APP-SPEC-ADMIN.md section 1 sets and the admin panel's own
             * copy of this function follows. KEEP THE TWO IN STEP.
             *
             * A zone with neither returns [], which every caller must read as
             * "serves everywhere" rather than "serves nowhere" - otherwise one
             * unassigned zone disappears from the panel entirely. */
            function zoneRegionIds(zone) {
                if (!zone) {
                    return [];
                }

                if (Array.isArray(zone.regionIds)) {
                    return zone.regionIds;
                }

                return zone.regionId ? [zone.regionId] : [];
            }

            /* Whether a zone may be offered to a store working in `regionId`.
             *
             * FAILS OPEN on purpose. No region resolved, or a zone that has
             * never been assigned to one, means the zone is offered - the same
             * rule the rest of the panel uses for an unresolved region. An
             * empty zone dropdown stops a vendor working altogether, which is
             * far worse than offering one zone too many. */
            function zoneServesRegion(zone, regionId) {
                if (!regionId) {
                    return true;
                }

                var regions = zoneRegionIds(zone);

                if (regions.length === 0) {
                    return true;
                }

                return regions.indexOf(regionId) !== -1;
            }

            async function resolveVendorRegionId(vendor) {
                if (!vendor) {
                    return '';
                }

                if (vendor.regionId) {
                    return vendor.regionId;
                }

                if (vendor.zoneId) {
                    try {
                        const zoneSnap = await database.collection('zone').doc(vendor.zoneId).get();
                        if (zoneSnap.exists) {
                            const zoneData = zoneSnap.data();
                            return zoneData.regionId ? zoneData.regionId : '';
                        }
                    } catch (err) {
                        console.error("Error resolving store region:", err);
                    }
                }

                return '';
            }

            function formatCurrency(amount, currency = {}) {
                const symbol = currency.symbol || '';
                const decimals = currency.decimal_degits ?? 2;
                const symbolAtRight = Boolean(currency.symbolAtRight);
                const formatted = parseFloat(amount).toFixed(decimals);
                return symbolAtRight
                    ? formatted + ' ' + symbol
                    : symbol + formatted;
            }



        /* ---- Add-ons at their own quantity (client point 68) -------------
         *
         * Every add-on on an order line has its own quantity, independent of
         * the product's: 2 Organic Eggs, 3 Cold Pack, 1 Insulated Bag.
         *   line total = unit x quantity + sum(addon.price x addon.quantity)
         * Contract: ADDON-QUANTITY-SPEC.md (30 Oct 2026), section 3. These
         * are byte-identical in the website footer and the admin and store
         * layouts, so a basket totals the same wherever it is opened.
         *
         * A line WITHOUT `addons` is a legacy line: its add-ons are the names
         * in `extras`, charged `extras_price` once per product unit. A line
         * WITH it still carries extras / extras_price (= add-ons total /
         * quantity) for readers that predate it - never compute from those.
         * ------------------------------------------------------------------ */
        function lineAddonsTotal(line) {
            if (line && Array.isArray(line.addons)) {
                return line.addons.reduce(function (sum, a) {
                    return sum + (parseFloat(a && a.price) || 0) * (parseInt(a && a.quantity, 10) || 0);
                }, 0);
            }
            return (parseFloat(line && line.extras_price) || 0) * (parseInt(line && line.quantity, 10) || 0); // legacy
        }

        /* The add-ons to list on a line. A legacy line charged each once per
         * product unit, so each shows at the product's quantity and only the
         * group total is priced. */
        function lineAddonRows(line) {
            if (line && Array.isArray(line.addons)) {
                return line.addons
                    .filter(function (a) { return a && String(a.name || '').trim() !== '' && (parseInt(a.quantity, 10) || 0) > 0; })
                    .map(function (a) { return { name: String(a.name).trim(), quantity: parseInt(a.quantity, 10), unit: parseFloat(a.price) || 0, priced: true }; });
            }
            var extras = line && line.extras;
            if (typeof extras === 'string') {
                extras = extras.split(',');
            }
            return (Array.isArray(extras) ? extras : [])
                .map(function (n) { return String(n).replace(/"/g, '').trim(); })
                .filter(function (n) { return n !== ''; })
                .map(function (n) { return { name: n, quantity: parseInt(line.quantity, 10) || 0, unit: null, priced: false }; });
        }

        function lineTotal(line) {
            var unit = (parseFloat(line.discountPrice) || 0) > 0 ? parseFloat(line.discountPrice) : (parseFloat(line.price) || 0);
            return unit * (parseInt(line.quantity, 10) || 0) + lineAddonsTotal(line);
        }

        /* For a screen that CREATES an order line (website checkout, POS). */
        function writeAddons(line, addons) {
            var kept = (addons || []).filter(function (a) { return a && String(a.name || '').trim() !== '' && (parseInt(a.quantity, 10) || 0) > 0; });
            var total = kept.reduce(function (s, a) { return s + (parseFloat(a.price) || 0) * parseInt(a.quantity, 10); }, 0);
            var quantity = parseInt(line.quantity, 10) || 0;
            line.addons = kept.map(function (a) { return { name: String(a.name).trim(), price: String(a.price), quantity: parseInt(a.quantity, 10) }; });
            line.extras = line.addons.map(function (a) { return a.name; });
            line.extras_price = quantity > 0 ? String(total / quantity) : "0";
            return line;
        }

        function lineAddonEscape(text) {
            return String(text).replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        }

        /* The add-on block under a product: each add-on with its own quantity
         * first (x3), its name, quantity x unit and subtotal, then the total.
         * `money` formats an amount in the order's currency. '' when none. */
        function lineAddonsHtml(line, money, title) {
            var rows = lineAddonRows(line);
            if (!rows.length) {
                return '';
            }
            var html = '<div class="line-addons">';
            html += '<div class="line-addons-head"><span>' + lineAddonEscape(title || 'Addons') + '</span><span>' + money(lineAddonsTotal(line)) + '</span></div>';
            rows.forEach(function (r) {
                html += '<div class="line-addon"><span class="line-addon-qty">&times;' + r.quantity + '</span>';
                html += '<span class="line-addon-name">' + lineAddonEscape(r.name);
                if (r.priced) {
                    html += '<small>' + r.quantity + ' &times; ' + money(r.unit) + '</small>';
                }
                html += '</span><span class="line-addon-sub">' + (r.priced ? money(r.unit * r.quantity) : '') + '</span></div>';
            });
            return html + '</div>';
        }

        /* "Cold Pack x 3; Insulated Bag x 1" - for exports and short lists. */
        function lineAddonsText(line) {
            return lineAddonRows(line).map(function (r) { return r.name + ' x ' + r.quantity; }).join('; ');
        }

        (function () {
            if (document.getElementById('line-addons-style')) {
                return;
            }
            var css = '.line-addons{margin:4px 0 2px;font-size:12px;line-height:1.35}'
                + '.line-addons-head{display:flex;justify-content:space-between;font-weight:700;text-transform:uppercase;letter-spacing:.04em;font-size:11px;opacity:.8}'
                + '.line-addon{display:flex;align-items:flex-start;gap:6px;padding:2px 0}'
                + '.line-addon-qty{flex:0 0 auto;font-weight:700;border:1px solid currentColor;border-radius:10px;padding:0 6px;font-size:11px}'
                + '.line-addon-name{flex:1 1 auto;min-width:0}'
                + '.line-addon-name small{display:block;opacity:.7}'
                + '.line-addon-sub{flex:0 0 auto;white-space:nowrap}';
            var style = document.createElement('style');
            style.id = 'line-addons-style';
            style.appendChild(document.createTextNode(css));
            (document.head || document.documentElement).appendChild(style);
        })();

        /* ---- Admin Product & Service Commission, taken (client point 87) ------
         *
         * A second commission, paid by the store or provider out of their
         * earnings; the customer's price does not change. Byte-identical in the
         * website footer and the admin, store and provider layouts. Spec:
         * APP-SPEC-ADMIN-PRODUCT-SERVICE-COMMISSION.md.
         *
         * Placing an order records the RULE that applies (master switch, then
         * the store's / provider's own setting, then the section's):
         *   productServiceCommissionType   "percentage" | "fixed" | null
         *   productServiceCommissionValue  the rate, or the fixed value
         * The screen that credits the earnings works out the AMOUNT on the base
         * it credits - the store's / provider's own price after discounts, no
         * tax, delivery, packaging or customer-paid commission - and takes it:
         *   productServiceCommission       the amount, on the order
         *   a wallet row "Admin Product & Service Commission Deducted"
         * ------------------------------------------------------------------ */
        function productServiceCommissionAmount(order, base, quantity) {
            var value = parseFloat(order && order.productServiceCommissionValue) || 0;
            base = Math.max(0, parseFloat(base) || 0);
            if (!order || !order.productServiceCommissionType || !(value > 0) || !(base > 0)) {
                return 0;
            }
            if (quantity == null) {
                quantity = Array.isArray(order.products)
                    ? order.products.reduce(function (t, p) { return t + (parseFloat(p && p.quantity) || 0); }, 0)
                    : (parseFloat(order.quantity) || 1);
            }
            var amount = order.productServiceCommissionType === 'fixed' ? value * quantity : base * value / 100;
            return Math.min(Math.round(amount * 100) / 100, base);
        }

        /* Takes it once, in a transaction: re-reads the order (never charges an
         * order already charged), writes the amount and the wallet row, and
         * lowers each `wallets` document's wallet_amount by it. Resolves to the
         * amount taken (0 when none applies); never rejects, so it cannot
         * block the status change it follows.
         *   opts: { collection, orderId, base, quantity?, userId,
         *           transactionUser: "vendor" | "provider", serviceType?, wallets? } */
        function takeProductServiceCommission(opts) {
            var db = firebase.firestore();
            var orderRef = db.collection(opts.collection).doc(opts.orderId);
            var walletRefs = (opts.wallets || []).map(function (path) { return db.doc(path); });
            return db.runTransaction(function (tx) {
                return Promise.all([tx.get(orderRef)].concat(walletRefs.map(function (r) { return tx.get(r); }))).then(function (snaps) {
                    var order = snaps[0].exists ? snaps[0].data() : null;
                    if (!order || (parseFloat(order.productServiceCommission) || 0) > 0) {
                        return 0;
                    }
                    var amount = productServiceCommissionAmount(order, opts.base, opts.quantity);
                    if (!(amount > 0)) {
                        return 0;
                    }
                    var wId = db.collection('temp').doc().id;
                    var row = {
                        'amount': amount,
                        'date': firebase.firestore.FieldValue.serverTimestamp(),
                        'id': wId,
                        'isTopUp': false,
                        'note': 'Admin Product & Service Commission Deducted',
                        'order_id': opts.orderId,
                        'payment_method': 'Wallet',
                        'payment_status': 'success',
                        'transactionUser': opts.transactionUser,
                        'user_id': opts.userId
                    };
                    if (opts.serviceType) {
                        row.serviceType = opts.serviceType;
                    }
                    tx.set(db.collection('wallet').doc(wId), row);
                    tx.update(orderRef, { 'productServiceCommission': amount });
                    walletRefs.forEach(function (ref, i) {
                        var snap = snaps[i + 1];
                        if (snap.exists) {
                            var balance = parseFloat(snap.data().wallet_amount) || 0;
                            tx.update(ref, { 'wallet_amount': Number((balance - amount).toFixed(2)) });
                        }
                    });
                    return amount;
                });
            }).catch(function (err) {
                console.error('Admin Product & Service Commission not taken', err);
                return 0;
            });
        }

        /* A row for an order's totals: the rule, and the amount once taken. */
        function productServiceCommissionRow(order, label, money) {
            var value = parseFloat(order && order.productServiceCommissionValue) || 0;
            if (!order || !order.productServiceCommissionType || !(value > 0)) {
                return '';
            }
            var rate = order.productServiceCommissionType === 'fixed' ? money(value) + ' x' : value + '%';
            var taken = parseFloat(order.productServiceCommission) || 0;
            return '<tr><td class="label"><small>' + label + ' (' + rate + ')</small></td>'
                + '<td style="color:red"><small>' + (taken > 0 ? '( ' + money(taken) + ' )' : '-') + '</small></td></tr>';
        }

        /* ---- Addresses: never print the word "null" ----------------------
         *
         * Bug report 02 point 18: *"123 Yaounde St, null, Tsinga"*.
         *
         * There are TWO sources of that word and this handles both.
         *
         * 1. THE PANELS PRODUCE IT. Every address join here is guarded with
         *    `hasOwnProperty('address')`, which is TRUE when the field exists
         *    and holds null - so `'' + order.address.address` appends the
         *    string "null". Live on 2 Oct: `address` is null on 56 of 123
         *    orders and `landmark` on 66, so this is the common case by far.
         *
         * 2. IT IS BAKED INTO THE STORED TEXT. `locality` arrives from the
         *    phone already joined, with "null" where the geocoder had no
         *    component: "18, null, Yaounde, Region du Centre, null, Cameroun".
         *    27 orders carry that exact string. NO GUARD CAN FIX THOSE - the
         *    word is inside the value - so the segments are dropped here
         *    instead, which repairs the history on screen without a migration.
         *
         * Keeping both in one place matters: there are 25 of these joins
         * across the three panels, and they had all drifted apart.
         * ------------------------------------------------------------------ */

        /* One address component, cleaned. Splits on commas because the value
         * is often itself a joined string (see 2 above). */
        function spideliCleanAddressPart(value) {
            if (value === null || value === undefined) {
                return '';
            }

            var text = String(value).trim();

            if (text === '') {
                return '';
            }

            var parts = text.split(',').map(function (part) {
                return part.trim();
            }).filter(function (part) {
                var lower = part.toLowerCase();
                return part !== '' && lower !== 'null' && lower !== 'undefined' && lower !== 'nil';
            });

            return parts.join(', ');
        }

        /* The whole address as one line. `keys` picks which parts and in what
         * order; the default is how an address reads aloud.
         *
         * Returns '' when there is nothing to show, so the caller can hide the
         * row rather than print an empty label. */
        function spideliFormatAddress(address, keys) {
            if (!address || typeof address !== 'object') {
                return '';
            }

            var order = keys || ['address', 'locality', 'landmark'];
            var seen = {};
            var out = [];

            order.forEach(function (key) {
                var cleaned = spideliCleanAddressPart(address[key]);

                if (cleaned === '') {
                    return;
                }

                /* The same text is often held in two of these fields. Print it
                 * once: "Tsinga, Tsinga" reads like a different kind of bug. */
                var fingerprint = cleaned.toLowerCase();

                if (seen[fingerprint]) {
                    return;
                }

                seen[fingerprint] = true;
                out.push(cleaned);
            });

            return out.join(', ');
        }

        /* ---- Point 83: giving a prepaid order back to the customer's wallet ----
         *
         * Client point 83: the wallet was not refunded when a shop rejected an
         * order. The store panel's reject refund used `orderPaytableAmount`, which
         * was declared 0 and never set, so it refunded 0 - and only if the push
         * notification request succeeded. The cancel refunds guessed the amount
         * from the store's credit, or left the coupon out. One rule now, in the
         * admin and store panels alike (byte-identical copies):
         *
         *   - cash on delivery: nothing was paid, nothing is refunded;
         *   - the amount is what the customer paid: the order's own wallet debit
         *     ("Order Amount debited") when there is one, otherwise the order's
         *     total worked out from the order itself (spideliOrderPaidTotal);
         *   - ONCE: not when the apps or a panel already refunded this order, and
         *     the row's fixed id `refund_{orderId}` stops a second click;
         *   - the balance is read and written in one transaction - a few
         *     customers hold `wallet_amount` as text, which an increment would
         *     overwrite.
         *
         * Returns the amount refunded, 0 when nothing was due. */
        function spideliOrderPaidTotal(order) {
            function num(v) {
                var n = parseFloat(v);
                return isNaN(n) ? 0 : n;
            }
            function taxesOn(list, base, fixedTimes) {
                var total = 0;
                (Array.isArray(list) ? list : []).forEach(function (tax) {
                    if (tax && (tax.enable === true || tax.enable === 'true')) {
                        total += tax.type === 'percentage' ? num(tax.tax) / 100 * base : num(tax.tax) * (fixedTimes || 1);
                    }
                });
                return total;
            }
            function itemGross(product) {
                var price = num(product.discountPrice) > 0 ? num(product.discountPrice) : num(product.price);
                return (price + num(product.extras_price)) * num(product.quantity);
            }

            var products = Array.isArray(order.products) ? order.products : [];
            var subtotal = 0;
            products.forEach(function (product) { subtotal += itemGross(product); });

            var discount = num(order.discount) + num(order.specialDiscount && order.specialDiscount.special_discount);
            var tax = 0;
            if (order.taxScope === 'product') {
                products.forEach(function (product) {
                    var gross = itemGross(product);
                    var share = subtotal > 0 ? gross / subtotal * discount : 0;
                    tax += taxesOn(product.taxSetting, Math.max(0, gross - share), num(product.quantity));
                });
            } else {
                /* 'order', and older orders saved before taxScope existed */
                tax += taxesOn(order.taxSetting, Math.max(0, subtotal - discount));
            }

            var packaging = (order.packagingChargeEnable === true || order.packagingChargeEnable === 'true')
                ? num(order.vendor && order.vendor.packagingCharge) : 0;
            var delivery = num(order.deliveryCharge);
            var platform = num(order.platformFee);
            tax += taxesOn(order.driverDeliveryTax, delivery) + taxesOn(order.platformTax, platform)
                + (packaging ? taxesOn(order.packagingTax, packaging) : 0);

            return Math.round((subtotal - discount + delivery + num(order.tip_amount) + packaging + platform + tax) * 100) / 100;
        }

        async function spideliRefundOrderToWallet(order) {
            if (!order || !order.id) {
                return 0;
            }
            var method = String(order.payment_method || '').toLowerCase();
            if (method === '' || method === 'cod') {
                return 0;
            }
            var customerId = order.authorID || (order.author && order.author.id) || '';
            if (!customerId) {
                return 0;
            }

            var rows = await database.collection('wallet').where('order_id', '==', order.id).get();
            var paidFromWallet = 0;
            var alreadyRefunded = false;
            rows.forEach(function (doc) {
                var row = doc.data() || {};
                if (row.user_id !== customerId) {
                    return;
                }
                var note = String(row.note || '');
                /* A refund row of 0 (the old reject bug) is not a refund. */
                if (row.isTopUp === true && (parseFloat(row.amount) || 0) > 0 && /refund|cancelled order payment/i.test(note)) {
                    alreadyRefunded = true;
                }
                if (note === 'Order Amount debited') {
                    paidFromWallet += parseFloat(row.amount) || 0;
                }
            });
            if (alreadyRefunded) {
                return 0;
            }

            var amount = Math.round((paidFromWallet > 0 ? paidFromWallet : spideliOrderPaidTotal(order)) * 100) / 100;
            if (!(amount > 0)) {
                return 0;
            }

            var refundRef = database.collection('wallet').doc('refund_' + order.id);
            var userRef = database.collection('users').doc(customerId);
            return database.runTransaction(async function (transaction) {
                var existing = await transaction.get(refundRef);
                if (existing.exists) {
                    return 0;
                }
                var user = await transaction.get(userRef);
                if (!user.exists) {
                    return 0;
                }
                var balance = parseFloat((user.data() || {}).wallet_amount);
                balance = isNaN(balance) ? 0 : balance;
                transaction.set(refundRef, {
                    'amount': amount,
                    'date': firebase.firestore.FieldValue.serverTimestamp(),
                    'id': refundRef.id,
                    'isTopUp': true,
                    'order_id': order.id,
                    'payment_method': 'Wallet',
                    'payment_status': 'success',
                    'transactionUser': 'customer',
                    'user_id': customerId,
                    'note': 'Order amount refunded'
                });
                transaction.update(userRef, { 'wallet_amount': Math.round((balance + amount) * 100) / 100 });
                return amount;
            });
        }


        /* ---- Showing a store's location, instead of three unrelated boxes ----
         *
         * Bug report 02 point 2: *"when creating a store, display the selected
         * store location clearly."*
         *
         * NOTHING IS SELECTED TODAY. The form has a free-text address box and
         * two number boxes for latitude and longitude, with a link out to
         * latlong.net. The three are typed by hand and NOTHING CHECKS THEY
         * AGREE - you can save "Yaounde" at coordinates in Gujarat and the
         * panel will not notice.
         *
         * Live on 2 Oct: 23 of 26 stores have coordinates, 3 have an EMPTY
         * STRING for both. Those three cannot be found on a map at all.
         *
         * So this does two things: it lets a place be PICKED (filling all
         * three at once from the same source), and it SHOWS the result on a
         * map so a human can see whether it landed where they meant.
         *
         * EVERYTHING DEGRADES. If Google Maps is unavailable - no key, a key
         * restricted to another domain, the network - the three boxes still
         * work exactly as they do today and the store still saves. A store
         * form that cannot be submitted because a map failed would be far
         * worse than the bug being fixed.
         * ------------------------------------------------------------------ */

        /* A latitude/longitude pair, or why it is not one.
         *
         * Blank is NOT an error here - a half-filled form is normal while
         * someone is typing. The existing save validation still rejects it. */
        function spideliParseLatLng(latValue, lngValue) {
            var rawLat = (latValue === null || latValue === undefined) ? '' : String(latValue).trim();
            var rawLng = (lngValue === null || lngValue === undefined) ? '' : String(lngValue).trim();

            if (rawLat === '' || rawLng === '') {
                return { ok: false, reason: 'empty' };
            }

            var lat = Number(rawLat);
            var lng = Number(rawLng);

            if (!isFinite(lat) || !isFinite(lng)) {
                return { ok: false, reason: 'not_a_number' };
            }

            if (lat < -90 || lat > 90) {
                return { ok: false, reason: 'latitude_out_of_range' };
            }

            if (lng < -180 || lng > 180) {
                return { ok: false, reason: 'longitude_out_of_range' };
            }

            /* Exactly 0,0 is in the Atlantic off Ghana. It is never a real
             * store and always means "nothing was entered". */
            if (lat === 0 && lng === 0) {
                return { ok: false, reason: 'null_island' };
            }

            return { ok: true, lat: lat, lng: lng };
        }

        /* ---- 02#56: how short a password is too short ----
         *
         * Reported on the vendor's employee form: "if the password does not
         * meet the required length, the validation fails without displaying
         * any error message. This lack of feedback leaves the user blocked
         * without explanation."
         *
         * The screens only ever checked that the box was NOT EMPTY. A short
         * password therefore passed, went to Firebase, and came back rejected
         * - at which point the person had already waited, and whatever they
         * were told arrived too late to be useful while typing.
         *
         * SIX IS NOT OUR NUMBER. It is Firebase's floor, and this product has
         * been quoting it for a long time in lang.password_too_weak
         * ("Password should be at least 6 characters long"). Defined once here
         * so a screen can state the requirement and check it with the same
         * figure - a form that asks for one length and enforces another is
         * the fault being reported, in a new costume.
         *
         * NO PASSWORD FIELD IN ANY OF THE FOUR PANELS CHECKS LENGTH TODAY.
         * This is the shared piece; applying it to the rest is follow-up work
         * the client has been told about. */
        var SPIDELI_PASSWORD_MIN_LENGTH = 6;

        /* The message to show, or '' when the password is acceptable.
         *
         * Says nothing about an EMPTY box: each screen already has its own
         * wording for that, shown earlier in its own checks, and two messages
         * for one empty field reads as a broken form. */
        function spideliPasswordLengthError(password) {
            var value = (password === null || password === undefined) ? '' : String(password);

            if (value === '' || value.length >= SPIDELI_PASSWORD_MIN_LENGTH) {
                return '';
            }

            return "{{ trans('lang.password_min_length') }}"
                .replace(':count', SPIDELI_PASSWORD_MIN_LENGTH);
        }

        /* What a Google place gives us, with nothing assumed to be present.
         *
         * An existing screen in this panel does
         *     place.address_components.filter(...)[0].long_name
         * which throws the moment a component is missing - and for a plus-code
         * or a rural address, one usually is. Not copied. */
        function spideliPlaceToLocation(place) {
            if (!place || typeof place !== 'object') {
                return { ok: false };
            }

            var geometry = place.geometry;
            var location = geometry && geometry.location;

            if (!location || typeof location.lat !== 'function' || typeof location.lng !== 'function') {
                /* A place chosen by typing rather than from the list has no
                 * geometry. The address is still worth keeping. */
                return { ok: false, address: place.formatted_address || place.name || '' };
            }

            return {
                ok: true,
                address: place.formatted_address || place.name || '',
                lat: location.lat(),
                lng: location.lng()
            };
        }

        /* Six decimal places is about 10cm. More is noise and makes the box
         * look broken. */
        function spideliRoundCoordinate(value) {
            return Math.round(Number(value) * 1000000) / 1000000;
        }

        /* A link anyone can open, used when there is no map to draw. */
        function spideliMapLink(lat, lng) {
            return 'https://www.google.com/maps/search/?api=1&query=' +
                encodeURIComponent(lat + ',' + lng);
        }

        /* The preview itself. Call it once the form is on screen; it is safe
         * to call when there is no #store_location_preview, which is how every
         * other screen in the panel is left alone. */
        var spideliStoreMap = null;
        var spideliStoreMarker = null;

        function spideliStoreLocationInputs() {
            return {
                address: $('.vendor_address, #vendor_address, [name="address"]').first(),
                lat: $('.vendor_latitude, #vendor_latitude, [name="latitude"]').first(),
                lng: $('.vendor_longitude, #vendor_longitude, [name="longitude"]').first()
            };
        }

        /* Redraws the words under the boxes, and the map when there is one.
         * This is the whole point of 02#2: say plainly what is currently
         * chosen, including when the answer is "nothing usable". */
        function spideliRenderStoreLocation() {
            var panel = $('#store_location_preview');

            if (!panel.length) {
                return;
            }

            var inputs = spideliStoreLocationInputs();
            var parsed = spideliParseLatLng(inputs.lat.val(), inputs.lng.val());
            var address = $.trim(inputs.address.val() || '');

            $('#store_location_address').text(
                address === '' ? "{{ trans('lang.store_location_no_address') }}" : address);

            if (!parsed.ok) {
                $('#store_location_coords').text("{{ trans('lang.store_location_none') }}");
                $('#store_location_link').hide();
                $('#store_location_map').hide();
                $('#store_location_warning')
                    .text("{{ trans('lang.store_location_not_set') }}")
                    .show();
                return;
            }

            $('#store_location_coords').text(parsed.lat + ', ' + parsed.lng);
            $('#store_location_link').attr('href', spideliMapLink(parsed.lat, parsed.lng)).show();
            $('#store_location_warning').hide();

            /* No Google Maps on this page - the link above is the whole
             * preview, and that is a complete answer rather than a broken
             * one. */
            if (typeof google === 'undefined' || !google.maps) {
                $('#store_location_map').hide();
                return;
            }

            $('#store_location_map').show();

            var position = { lat: parsed.lat, lng: parsed.lng };

            try {
                var mapEl = document.getElementById('store_location_map');
                if (!mapEl) {
                    return;
                }

                if (!spideliStoreMap) {
                    spideliStoreMap = new google.maps.Map(mapEl, {
                        center: position,
                        zoom: 16,
                        mapTypeControl: false,
                        streetViewControl: false
                    });

                    spideliStoreMarker = new google.maps.Marker({
                        map: spideliStoreMap,
                        position: position,
                        draggable: true
                    });

                    /* Dragging the pin is the quickest correction there is, so it
                     * writes straight back into the boxes the form saves from. */
                    spideliStoreMarker.addListener('dragend', function (event) {
                        inputs.lat.val(spideliRoundCoordinate(event.latLng.lat()));
                        inputs.lng.val(spideliRoundCoordinate(event.latLng.lng()));
                        spideliRenderStoreLocation();
                    });
                } else {
                    spideliStoreMap.setCenter(position);
                    if (spideliStoreMarker) {
                        spideliStoreMarker.setPosition(position);
                    }
                    if (typeof google !== 'undefined' && google.maps && google.maps.event) {
                        google.maps.event.trigger(spideliStoreMap, 'resize');
                    }
                }
            } catch (err) {
                console.warn('Google Maps rendering failed:', err);
                $('#store_location_map').hide();
            }
        }

        /* Picking a place fills the address AND both coordinates from the same
         * source, which is the only way they can be trusted to agree. */
        function spideliAttachStoreAutocomplete() {
            var input = $('.vendor_address, #vendor_address').get(0);

            if (!input || typeof google === 'undefined' || !google.maps || !google.maps.places) {
                return;
            }

            if ($(input).data('spideli-autocomplete')) {
                return;
            }

            $(input).data('spideli-autocomplete', true);

            try {
                var autocomplete = new google.maps.places.Autocomplete(input);

                autocomplete.addListener('place_changed', function () {
                    var picked = spideliPlaceToLocation(autocomplete.getPlace());

                    if (picked.address) {
                        $('.vendor_address').val(picked.address);
                    }

                    if (picked.ok) {
                        $('.vendor_latitude').val(spideliRoundCoordinate(picked.lat));
                        $('.vendor_longitude').val(spideliRoundCoordinate(picked.lng));
                    }

                    spideliRenderStoreLocation();
                });
            } catch (err) {
                console.warn('Google Places Autocomplete failed:', err);
            }

            /* The browser's own suggestions sit on top of Google's. */
            $(input).attr('autocomplete', 'off');
        }

        function spideliInitStoreLocation() {
            if (!$('#store_location_preview').length) {
                return;
            }

            /* Draw what we have straight away - the address, the coordinates
             * and the link need no map at all. */
            spideliRenderStoreLocation();

            /* Typed coordinates must move the pin too - plenty of stores were
             * set up from latlong.net and that has to keep working. */
            $(document).on('change keyup input paste', '.vendor_latitude, .vendor_longitude, .vendor_address, #vendor_latitude, #vendor_longitude, #vendor_address',
                function () {
                    setTimeout(function () {
                        spideliRenderStoreLocation();
                    }, 20);
                });

            /* GOOGLE MAPS IS NOT READY YET AND USUALLY WILL NOT BE.
             *
             * The admin layout reads the key out of Firestore and only then
             * appends the script, with async and defer - so on a normal load
             * `google` is still undefined when the page is ready. Attaching
             * the autocomplete here and walking away would mean it never
             * attached at all.
             *
             * So wait for it, briefly, and give up quietly. Giving up is a
             * supported outcome: the panel above already shows the address,
             * the coordinates and a link out. */
            var waited = 0;
            var waitForMaps = setInterval(function () {
                var ready = typeof google !== 'undefined' && google.maps && google.maps.places;

                if (ready) {
                    clearInterval(waitForMaps);
                    spideliAttachStoreAutocomplete();
                    spideliRenderStoreLocation();
                    return;
                }

                waited += 250;

                if (waited >= 15000) {
                    clearInterval(waitForMaps);
                    console.warn('Google Maps did not load; the store location is shown without a map');
                }
            }, 250);
        }

        /* Point #111: green "Verified" badge helper (#0FBF00); F33: grey when not verified. */
        function spideliVerifiedBadge(isVerified, title) {
            var label = isVerified ? (title || "{{ trans('lang.verified') }}") : "{{ trans('lang.not_verified') }}";
            var safe = String(label).replace(/"/g, '&quot;');
            return ' <i class="mdi mdi-verified ' + (isVerified ? 'spideli-verified-badge' : 'spideli-unverified-badge') + '" data-toggle="tooltip" title="' + safe + '" data-bs-original-title="' + safe + '" style="color:' + (isVerified ? '#0FBF00' : '#9E9E9E') + ' !important;font-size:16px;vertical-align:middle;margin-left:4px;border:0;width:auto;height:auto;padding:0;display:inline-block;"></i>';
        }
        </script>
        <script>
            /* F33: the black badge of a deleted account (names marked with spideliMarkAccount / data-spideli-account). */
            window.SPIDELI_ACCOUNTS = {
                pages: [],
                deleted: {!! json_encode(trans('lang.deleted_account')) !!},
                badge: ' <i class="mdi mdi-close-circle spideli-deleted-badge" role="img" title="{title}" aria-label="{title}" style="color:#000 !important;font-size:16px;vertical-align:middle;margin-left:4px;border:0;width:auto;height:auto;padding:0;display:inline-block;"></i>'
            };
        </script>
        <script src="{{ asset('js/spideli-accounts.js') }}?v={{ @filemtime(public_path('js/spideli-accounts.js')) }}"></script>
    </body>

</html>
