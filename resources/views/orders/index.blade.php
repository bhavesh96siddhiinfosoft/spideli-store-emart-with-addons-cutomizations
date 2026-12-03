@extends('layouts.app')

@section('content')

<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">{{trans('lang.order_plural')}}</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{route('dashboard')}}">{{trans('lang.dashboard')}}</a></li>
                <li class="breadcrumb-item active">{{trans('lang.order_plural')}}</li>
            </ol>
        </div>
        <div>
        </div>
    </div>
    <div class="container-fluid page-menu">
        <div id="data-table_processing" class="dataTables_processing panel panel-default" style="display: none;">
        {{trans('lang.processing')}}
        </div>
       <div class="admin-top-section"> 
        <div class="row">
            <div class="col-12">
                <div class="d-flex top-title-section pb-4 justify-content-between">
                    <div class="d-flex top-title-left align-self-center">
                        <span class="icon mr-3"><img src="{{ asset('images/order.png') }}"></span>
                        <h3 class="mb-0">{{trans('lang.order_plural')}}</h3>
                        <span class="counter ml-3 total_count"></span>
                    </div>  
                  
                </div>
            </div>
        </div> 
    
       </div>
       <div class="table-list">
       <div class="row">
           <div class="col-12">
               {{-- The period picker and print button --}}
               <div class="card border mb-3" id="order_period_card">
                   <div class="card-body p-3">
                       <div class="d-flex flex-wrap align-items-center">
                           <label class="mb-0 mr-2 font-weight-bold" for="order_period">
                               <i class="mdi mdi-calendar-clock mr-1"></i>{{trans('lang.order_history_period')}}
                           </label>
                           <select id="order_period" class="form-control w-auto mr-2 mb-0">
                               <option value="all">{{trans('lang.order_history_period_all')}}</option>
                           </select>
                           {{-- Point 72: export one status, or all of them --}}
                           <label class="mb-0 mr-2 font-weight-bold" for="order_status_filter">{{ trans('lang.order_history_status') }}</label>
                           <select id="order_status_filter" class="form-control w-auto mr-2 mb-0">
                               <option value="">{{ trans('lang.order_history_status_all') }}</option>
                           </select>
                           <div id="order_period_custom" class="d-flex flex-wrap align-items-center mr-2" style="display:none;">
                               <input type="date" id="order_period_from" class="form-control w-auto mr-2 mb-0">
                               <span class="mr-2">&ndash;</span>
                               <input type="date" id="order_period_to" class="form-control w-auto mr-2 mb-0">
                               <button type="button" id="order_period_apply" class="btn btn-primary btn-sm mr-2">{{trans('lang.order_history_period_apply')}}</button>
                           </div>
                           <span id="order_period_summary" class="text-muted small ml-auto mr-2"></span>
                           <button type="button" id="order_history_print" class="btn btn-outline-primary btn-sm">
                               <i class="mdi mdi-printer mr-1"></i>{{trans('lang.order_history_print')}}
                           </button>
                       </div>
                   </div>
               </div>

               {{-- Shown only on paper when printed --}}
               <div class="col-12 order-print-only mb-3" id="order_history_print_header" style="display:none;">
                   <h3 class="mb-1">{{trans('lang.order_history_print_title')}}</h3>
                   <p class="mb-0 small"><strong>{{trans('lang.store')}}:</strong> <span id="print_store"></span></p>
                   <p class="mb-0 small"><strong>{{trans('lang.order_history_print_period')}}:</strong> <span id="print_period"></span></p>
                   <p class="mb-0 small"><strong>{{ trans('lang.order_history_print_status') }}:</strong> <span id="print_status"></span></p>
                   <p class="mb-0 small"><strong>{{trans('lang.total_orders')}}:</strong> <span id="print_total_orders"></span> | <strong>{{trans('lang.total_amount')}}:</strong> <span id="print_total_amount"></span></p>
                   <p class="mb-2 small"><strong>{{trans('lang.order_history_print_generated')}}:</strong> <span id="print_generated"></span></p>
                   <hr class="mt-2 mb-2">
               </div>

               <div class="card border">
                 <div class="card-header d-flex justify-content-between align-items-center border-0">
                   <div class="card-header-title">
                    <h3 class="text-dark-2 mb-2 h4">{{trans('lang.order_plural')}}</h3>
                    <p class="mb-0 text-dark-2">{{trans('lang.order_table_text')}}</p>
                   </div>              
                 </div>
                 <div class="card-body">

                         <div class="table-responsive m-t-10">
                            <table id="orderTable"
                                   class="display nowrap table table-hover table-striped table-bordered table table-striped"
                                   cellspacing="0" width="100%">
                                <thead>
                                <tr>
                                    <th>{{trans('lang.order_id')}}</th>
                                    <th>{{trans('lang.order_user_id')}}</th>
                                    <th>{{trans('lang.store_info')}}</th>
                                    <th>{{trans('lang.order_order_status_id')}}</th>
                                    <th>{{trans('lang.amount')}}</th>
                                    <th>{{trans('lang.order_type')}}</th>
                                    <th>{{trans('lang.date')}}</th>
                                    <th>{{trans('lang.actions')}}</th>
                                </tr>
                                </thead>                         
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>
</div>


@endsection


@section('scripts')
<script type="text/javascript">

    var database = firebase.firestore();    
    var user_id = "<?php echo $id; ?>";
    var user_number = [];
   
    var ref;
    var currentCurrency = '';
    var currencyAtRight = false;
    var decimal_degits = 0;
    var authRole = "{{ $authRole }}";
    var empVendorId = "{{ $empVendorId }}";
    let currentPermissions = {
        isActive: true   
    };
    var refCurrency = storeCurrencyRef();
    refCurrency.get().then(async function (snapshots) {
        var currencyData = snapshots.docs[0].data();
        currentCurrency = currencyData.symbol;
        currencyAtRight = currencyData.symbolAtRight;

        if (currencyData.decimal_degits) {
            decimal_degits = currencyData.decimal_degits;
        }
    });

    var orderPeriodFrom = null;
    var orderPeriodTo = null;
    var orderPeriodLabel = '';
    var periodsPopulated = false;
    var currentStoreTitle = '';
    var totalFilteredAmount = 0;

    function populateOrderPeriods(snapshots) {
        if (periodsPopulated) return;
        var seen = {};
        var months = [];
        snapshots.docs.forEach(function (doc) {
            var created = doc.data().createdAt;
            if (!created || typeof created.toDate !== 'function') {
                return;
            }
            var date = created.toDate();
            var key = date.getFullYear() + '-' + ('0' + (date.getMonth() + 1)).slice(-2);
            if (!seen[key]) {
                seen[key] = true;
                months.push({
                    key: key,
                    label: date.toLocaleString('en-US', { month: 'long', year: 'numeric' })
                });
            }
        });
        months.sort(function (a, b) { return a.key < b.key ? 1 : -1; });

        var select = $('#order_period');
        select.find('option:not([value="all"])').remove();
        months.forEach(function (month) {
            select.append($('<option>').val('month:' + month.key).text(month.label));
        });
        select.append($('<option>').val('custom').text("{{ trans('lang.order_history_period_custom') }}"));
        periodsPopulated = true;
    }

    /* ---- Point 72: export by order status ---------------------------------
     * Point 53 printed every order of the period, whatever its status. The
     * client asked to choose ONE status, or all. The list, the totals and the
     * printed sheet all follow this choice, exactly as they follow the period.
     * The choices are the statuses this store's orders actually have, in the
     * order an order moves through them; any other status is added after. */
    var orderStatusFilter = '';
    var ORDER_STATUS_ORDER = ['Order Placed', 'Order Accepted', 'Driver Pending', 'Driver Accepted',
        'Order Shipped', 'In Transit', 'Order Completed', 'Order Cancelled', 'Order Rejected', 'Driver Rejected'];

    function populateOrderStatuses(snapshots) {
        var seen = {};
        snapshots.docs.forEach(function (doc) {
            var status = doc.data().status;
            if (status) {
                seen[status] = true;
            }
        });
        var statuses = ORDER_STATUS_ORDER.filter(function (s) { return seen[s]; })
            .concat(Object.keys(seen).filter(function (s) { return ORDER_STATUS_ORDER.indexOf(s) === -1; }).sort());

        var select = $('#order_status_filter');
        var keep = select.val() || '';
        select.find('option:not([value=""])').remove();
        statuses.forEach(function (s) {
            select.append($('<option>').val(s).text(s));
        });
        if (statuses.indexOf(keep) === -1) {
            keep = '';
            orderStatusFilter = '';
        }
        select.val(keep);
    }

    function withinOrderStatus(order) {
        return !orderStatusFilter || order.status === orderStatusFilter;
    }

    function withinOrderPeriod(order) {
        if (!orderPeriodFrom && !orderPeriodTo) {
            return true;
        }
        if (!order.createdAt || typeof order.createdAt.toDate !== 'function') {
            return true;
        }
        var date = order.createdAt.toDate();
        if (orderPeriodFrom && date < orderPeriodFrom) { return false; }
        if (orderPeriodTo && date > orderPeriodTo) { return false; }
        return true;
    }

    function setOrderPeriodSummary(label) {
        orderPeriodLabel = label || '';
        $('#order_period_summary').text(label
            ? "{{ trans('lang.order_history_period_showing') }}".replace(':period', label)
            : '');
    }

    document.addEventListener("DOMContentLoaded", async function() {
        if (authRole === 'employee') {               
            const perm = await getEmployeePermissionForTitle(user_id, "Manage Order");
            currentPermissions = {
                isActive: perm.isActive ?? false
            };  

            if (!currentPermissions.isActive) {
                alert('{{ trans("lang.no_permission") }}');
                $('#orderTable').hide();
                $('.page-menu').html('<p class="text-center text-danger font-weight-bold">{{ trans("lang.no_permission") }}</p>');                   
                return;
            }
            /* An employee belongs to one store and sees that store's orders. */
            ref = database
                .collection('vendor_orders')
                .where('isPosOrder','==',false)
                .where('vendorID','==',empVendorId)
                .orderBy('createdAt','desc');
        }else{
            /* The store the panel is working on, not the whole account.
             *
             * This queried `vendor.author`, which is the OWNER, so every store a
             * vendor owned had its orders listed together with nothing to tell
             * them apart. With one store per vendor that was the same set of
             * orders either way; with several it is not, and a vendor working on
             * one store was being shown another store's orders. */
            ref = database
            .collection('vendor_orders')
            .where('isPosOrder','==',false)
            .where('vendorID','==', await resolveCurrentStoreId(user_id))
            .orderBy('createdAt','desc');
        }
        $(document.body).on('click', '.redirecttopage', function () {
            var url = $(this).attr('data-url');
            window.location.href = url;
        });


        jQuery("#data-table_processing").show();
       
        var fieldConfig = {
                columns: [
                    { key: 'id', header: "{{trans('lang.order_id')}}" },
                    { key: 'clientName', header: "{{trans('lang.order_user_id')}}" },                            
                    { key: 'storeTitle', header: "{{trans('lang.store_info')}}" },
                    { key: 'status', header: "{{trans('lang.order_order_status_id')}}" }, 
                    { key: 'amount', header: "{{trans('lang.amount')}}" },
                    { key: 'orderType', header: "{{trans('lang.order_type')}}" },
                    { key: 'createdAt', header: "{{trans('lang.date')}}" },
                    
                ],
                
                fileName: "{{trans('lang.order_list')}}",
            };
       
        const table = $('#orderTable').DataTable({
            pageLength: 10, // Number of rows per page
            processing: false, // Show processing indicator
            serverSide: true, // Enable server-side processing
            responsive: true,
            ajax: async function (data, callback, settings) {
                const start = data.start;
                const length = data.length;
                const searchValue = data.search.value.toLowerCase();
                const orderColumnIndex = data.order[0].column;
                const orderDirection = data.order[0].dir;                    
                const orderableColumns = ['id', 'clientName', '', 'status', 'amount', 'orderType', 'createdAt','']; // Ensure this matches the actual column names
                
                const orderByField = orderableColumns[orderColumnIndex]; // Adjust the index to match your table

                if (searchValue.length >= 3 || searchValue.length === 0) {
                    $('#data-table_processing').show();
                }

                await ref.get().then(async function (querySnapshot) {
                    populateOrderPeriods(querySnapshot);
                    populateOrderStatuses(querySnapshot);
                    if (querySnapshot.empty) {
                        $('.total_count').text(0);
                        $('#data-table_processing').hide(); // Hide loader
                        callback({
                            draw: data.draw,
                            recordsTotal: 0,
                            recordsFiltered: 0,
                            data: [] // No data
                        });
                        return;
                    }

                    let records = [];
                    let filteredRecords = [];
                    totalFilteredAmount = 0;

                    await Promise.all(querySnapshot.docs.map(async (doc) => {
                        let childData = doc.data();
                        childData.id = doc.id; // Ensure the document ID is included in the data

                        if (!withinOrderPeriod(childData)) {
                            return;
                        }
                        if (!withinOrderStatus(childData)) {
                            return;
                        }

                        if(childData.hasOwnProperty('author') && childData.author != ''){
                            childData.clientName = childData.author.firstName + ' ' + childData.author.lastName;                            
                        }else{
                            childData.clientName = '{{trans("lang.unknown")}}';
                        }
                        /* The store this order belongs to. Orders here span every
                         * store on the account, so it is sortable and searchable
                         * like any other column. */
                        childData.storeTitle = (childData.vendor && childData.vendor.title)
                            ? childData.vendor.title : '';

                        var price =  await buildHTMLProductstotal(childData);
                        childData.amount = price;
                        var numAmount = parseFloat(String(price).replace(/[^0-9.]/g, '')) || 0;
                        totalFilteredAmount += numAmount;
                        
                        if (childData.hasOwnProperty('takeAway') && childData.takeAway) {
                            childData.orderType = '{{trans("lang.order_takeaway")}}';
                        } else {
                            childData.orderType = '{{trans("lang.order_delivery")}}';
                        }  
                        
                        if (searchValue) {
                            var date = '';
                            var time = '';
                            if (childData.hasOwnProperty("createdAt")) {
                                try {
                                    date = childData.createdAt.toDate().toDateString();
                                    time = childData.createdAt.toDate().toLocaleTimeString('en-US');
                                } catch (err) {
                                }                                
                            }
                            var createdAt = date + ' ' + time;
                            if (
                                (childData.clientName && childData.clientName.toString().toLowerCase().includes(searchValue)) ||
                                (childData.storeTitle && childData.storeTitle.toString().toLowerCase().includes(searchValue)) ||
                                (childData.amount && childData.amount.toString().includes(searchValue))
                                || (childData.orderType && childData.orderType.toString().toLowerCase().includes(searchValue)) || (childData.amount && childData.amount.toString().toLowerCase().includes(searchValue)) || (childData.id && childData.id.toString().toLowerCase().includes(searchValue)) || (createdAt && createdAt.toString().toLowerCase().includes(searchValue)) || (childData.status && childData.status.toString().toLowerCase().includes(searchValue))
                            ) {
                                filteredRecords.push(childData);
                            }
                        } else {
                            filteredRecords.push(childData);
                        }
                    }));
                    
                    filteredRecords.sort((a, b) => {
                        let aValue = a[orderByField] ;
                        let bValue = b[orderByField] ;                       
                        if (orderByField === 'amount') {  
                            aValue = a[orderByField] ? parseFloat(String(a[orderByField]).replace(/[^0-9.]/g, '')) || 0 : 0;
                            bValue = b[orderByField] ? parseFloat(String(b[orderByField]).replace(/[^0-9.]/g, '')) || 0 : 0;
                        }else{
                            aValue = a[orderByField] ? a[orderByField].toString().toLowerCase() : '';
                            bValue = b[orderByField] ? b[orderByField].toString().toLowerCase() : ''
                        }
                    
                        if (orderDirection === 'asc') {
                            return (aValue > bValue) ? 1 : -1;
                        } else {
                            return (aValue < bValue) ? 1 : -1;
                        }
                    
                    });
                    
                    const totalRecords = filteredRecords.length;
                    $('.total_count').text(totalRecords);
                    const paginatedRecords = (length === -1) ? filteredRecords : filteredRecords.slice(start, start + length);
                
                    await Promise.all(paginatedRecords.map(async (childData) => {
                        var getData = await buildHTML(childData);
                        
                        records.push(getData);
                    }));

                    $('#data-table_processing').hide(); // Hide loader
                    callback({
                        draw: data.draw,
                        recordsTotal: totalRecords, // Total number of records in Firestore
                        recordsFiltered: totalRecords, // Number of records after filtering (if any)
                        recordsFiltered: totalRecords, 
                        filteredData: filteredRecords,
                        data: records // The actual data to display in the table
                    });
                }).catch(function (error) {
                    console.error("Error fetching data from Firestore:", error);
                    $('#data-table_processing').hide(); // Hide loader
                    callback({
                        draw: data.draw,
                        recordsTotal: 0,
                        recordsFiltered: 0,
                        data: [] // No data due to error
                    });
                });
            },
            columnDefs: [
                {orderable: false, targets: [2, 7]},
            ],
            order: [6, 'desc'],
           "language": datatableLang,
            dom: 'lfrtipB',
                buttons: [
                    {
                        extend: 'collection',
                        text: '<i class="mdi mdi-cloud-download"></i> {{trans("lang.export_as")}}',
                        className: 'btn btn-info',
                        buttons: [
                            {
                                extend: 'excelHtml5',
                                text: '{{trans("lang.export_excel")}}',
                                action: function (e, dt, button, config) {
                                    exportData(dt, 'excel',fieldConfig);
                                }
                            },
                            {
                                extend: 'pdfHtml5',
                                text: '{{trans("lang.export_pdf")}}',
                                action: function (e, dt, button, config) {
                                    exportData(dt, 'pdf',fieldConfig);
                                }
                            },   
                            {
                                extend: 'csvHtml5',
                                text: '{{trans("lang.export_csv")}}',
                                action: function (e, dt, button, config) {
                                    exportData(dt, 'csv',fieldConfig);
                                }
                            }
                        ]
                    }
                ],
                initComplete: function() {
                    $(".dataTables_filter").append($(".dt-buttons").detach());
                    $('.dataTables_filter input').attr('placeholder', '{{trans("lang.search_here")}}').attr('autocomplete','new-password').val('');
                    $('.dataTables_filter label').contents().filter(function() {
                        return this.nodeType === 3; 
                    }).remove();
                }
        });

        if (authRole !== 'employee') {
            resolveCurrentStoreId(user_id).then(function(storeId) {
                database.collection('vendors').doc(storeId).get().then(function(s) {
                    if (s.exists && s.data().title) {
                        currentStoreTitle = s.data().title;
                    }
                });
            });
        } else {
            database.collection('vendors').doc(empVendorId).get().then(function(s) {
                if (s.exists && s.data().title) {
                    currentStoreTitle = s.data().title;
                }
            });
        }

        $(document).on('change', '#order_status_filter', function () {
            orderStatusFilter = $(this).val() || '';
            table.draw();
        });

        $(document).on('change', '#order_period', function () {
            var value = $(this).val();
            $('#order_period_custom').toggle(value === 'custom');

            if (value === 'custom') {
                return;
            }

            if (value === 'all') {
                orderPeriodFrom = null;
                orderPeriodTo = null;
                setOrderPeriodSummary('');
            } else {
                var parts = value.replace('month:', '').split('-');
                var year = parseInt(parts[0], 10);
                var month = parseInt(parts[1], 10) - 1;
                orderPeriodFrom = new Date(year, month, 1, 0, 0, 0, 0);
                orderPeriodTo = new Date(year, month + 1, 0, 23, 59, 59, 999);
                setOrderPeriodSummary($(this).find('option:selected').text());
            }
            table.draw();
        });

        $(document).on('click', '#order_period_apply', function () {
            var from = $('#order_period_from').val();
            var to = $('#order_period_to').val();
            if (!from && !to) {
                alert("{{ trans('lang.order_history_period_pick_dates') }}");
                return;
            }
            orderPeriodFrom = from ? new Date(from + 'T00:00:00') : null;
            orderPeriodTo = to ? new Date(to + 'T23:59:59') : null;
            if (orderPeriodFrom && orderPeriodTo && orderPeriodFrom > orderPeriodTo) {
                alert("{{ trans('lang.order_history_period_bad_range') }}");
                return;
            }
            setOrderPeriodSummary([from, to].filter(Boolean).join(' - '));
            table.draw();
        });

        $(document).on('click', '#order_history_print', function () {
            $('#print_store').text(currentStoreTitle || $('.card-header-title h3').text() || 'Store');
            $('#print_status').text(orderStatusFilter || "{{ trans('lang.order_history_status_all') }}");
            $('#print_period').text(orderPeriodLabel !== ''
                ? orderPeriodLabel
                : "{{ trans('lang.order_history_period_all') }}");

            var now = new Date();
            $('#print_generated').text(now.toDateString() + ' ' + now.toLocaleTimeString());
            $('#print_total_orders').text($('.total_count').text() || '0');

            var formattedTotal = currencyAtRight 
                ? totalFilteredAmount.toFixed(decimal_degits) + '' + currentCurrency 
                : currentCurrency + '' + totalFilteredAmount.toFixed(decimal_degits);
            $('#print_total_amount').text(formattedTotal);

            var currentLen = table.page.len();
            table.page.len(-1).draw();
            setTimeout(function () {
                window.print();
                table.page.len(currentLen).draw();
            }, 500);
        });

    });

    /* #115: one of several orders the customer placed together from different stores (one cart, one payment):
     * vendor_orders.multiStoreGroupId / multiStoreGroupSize, written by the website. */
    function spideliMultiStoreBadge(order) {
        var size = parseInt(order && order.multiStoreGroupSize, 10);
        if (!order || !order.multiStoreGroupId || !(size > 1)) {
            return '';
        }
        var title = @json(trans('lang.ms_order_badge_title')).replace(':count', String(size));
        return ' <span class="badge badge-info ml-1" title="' + $('<div>').text(title).html() + '">' + @json(trans('lang.ms_order_badge')) + ' · ' + size + '</span>';
    }

    async function buildHTML(val) {
        html=[];
        var id = val.id;
        var route1 = '{{route("orders.edit",":id")}}';
        route1 = route1.replace(':id', id);

        var printRoute = '{{route("vendors.orderprint",":id")}}';
        printRoute = printRoute.replace(':id', id);


        html.push('<a href="'+route1+'">' + val.id + '</a>' + spideliMultiStoreBadge(val));   // #115
        html.push('<span data-spideli-account="users/' + (val.authorID || '') + '">' + val.clientName + '</span>');   // F33
        /* The store the panel is working on. Since the list was scoped to that
         * store, every row carries the same name - it is a "you are here" marker
         * rather than a way of telling rows apart, so the column does not offer
         * a sort. The order carries the store's own title, so no lookup is
         * needed. */
        html.push(val.storeTitle || '');

        if (val.status == 'Order Placed') {
            html.push('<span class="badge badge-warning ">' + val.status + '</span>');

        } else if (val.status == 'Order Accepted') {
            html.push('<span class="badge badge-info ">' + val.status + '</span>');

        } else if (val.status == 'Order Rejected') {
            html.push('<span class="badge badge-danger ">' + val.status + '</span>');

        } else if (val.status == 'Driver Pending') {
            html.push('<span class="badge badge-secondary ">' + val.status + '</span>');

        } else if (val.status == 'Driver Rejected') {
            html.push('<span class="badge badge-danger ">' + val.status + '</span>');

        } else if (val.status == 'Order Shipped') {
            html.push('<span class="badge badge-primary ">' + val.status + '</span>');

        } else if (val.status == 'In Transit') {
            html.push('<span class="badge badge-info ">' + val.status + '</span>');

        } else if (val.status == 'Order Completed') {
            html.push('<span class="badge badge-success ">' + val.status + '</span>');

        }else if(val.status == 'Order Cancelled') {
            html.push('<span class="badge badge-dark ">' + val.status + '</span>');

        }else{
            html.push('');
        }

        html.push(val.amount);
        html.push(val.orderType);

        var date = '';
        var time = '';
        if (val.hasOwnProperty("createdAt")) {
            try {
                date = val.createdAt.toDate().toDateString();
                time = val.createdAt.toDate().toLocaleTimeString('en-US');
            } catch (err) {

            }
            html.push('<span class="dt-time">' + date + ' ' + time + '</span>');
        } else {
            html.push('');
        }

        html.push('<span class="action-btn"><a href="' + printRoute + '"><i class="mdi mdi-printer" style="font-size:20px;"></i></a><a href="' + route1 + '"><i class="mdi mdi-lead-pencil"></i></a><a id="' + val.id + '" class="do_not_delete" name="order-delete" href="javascript:void(0)"><i class="mdi mdi-delete"></i></a></span>');
        return html;
    }

    $(document).on("click", "a[name='order-delete']", function (e) {
        var id = this.id;
        database.collection('vendor_orders').doc(id).delete().then(function (result) {
            window.location.href = '{{ url()->current() }}';
        });


    });

    function buildHTMLProductstotal(snapshotsProducts) {
            let order_subtotal = 0;
            let total_discount = 0;
            let total_tax_amount = 0;
            let tip_amount = parseFloat(snapshotsProducts.tip_amount || 0);
            let deliveryCharge = parseFloat(snapshotsProducts.deliveryCharge || 0);
            let platformFee = parseFloat(snapshotsProducts.platformFee || 0);
            let packagingCharge = parseFloat(snapshotsProducts.vendor.packagingCharge || 0);
            let packagingChargeEnable = snapshotsProducts.packagingChargeEnable;
            //  Calculate subtotal and product extras
            for (let i = 0; i < snapshotsProducts.products.length; i++) {
                let product = snapshotsProducts.products[i];
                let basePrice = (product.discountPrice && parseFloat(product.discountPrice) > 0) ? parseFloat(product.discountPrice) : parseFloat(product.price);
                let itemGross = basePrice * parseInt(product.quantity) + lineAddonsTotal(product);   // point 68
                order_subtotal += itemGross;
            }

            // Total discounts
            let order_discount = parseFloat(snapshotsProducts.discount || 0);
            let special_discount = parseFloat(snapshotsProducts.specialDiscount?.special_discount || 0);
                total_discount = order_discount + special_discount;

            // Calculate item-level taxes (if product-level)
            if (snapshotsProducts.taxScope === "product") {
                let itemSubtotal = order_subtotal;
                snapshotsProducts.products.forEach(product => {
                    let basePrice = (product.discountPrice && parseFloat(product.discountPrice) > 0) ? parseFloat(product.discountPrice) : parseFloat(product.price);
                    let itemGross = basePrice * parseInt(product.quantity) + lineAddonsTotal(product);   // point 68
                    let itemDiscount = (itemSubtotal > 0) ? (itemGross / itemSubtotal) * total_discount : 0;
                    let itemTaxable = Math.max(0, itemGross - itemDiscount);
                    let itemTaxes = product.taxSetting || [];
                    itemTaxes.forEach(tax => {
                        if (tax.enable) {
                            let taxAmount = 0;
                            if (tax.type === "percentage") {
                                taxAmount = (tax.tax / 100) * itemTaxable;
                            } else {
                                taxAmount = tax.tax * product.quantity;
                            }
                            total_tax_amount += parseFloat(taxAmount);
                        }
                    });
                });
            } 

            // Order-level taxes (if order-level)
            if (snapshotsProducts.taxScope === "order") {
                let orderTaxable = Math.max(0, order_subtotal - total_discount);
                (snapshotsProducts.taxSetting || []).forEach(tax => {
                    if (tax.enable) {
                        let taxAmount = 0;
                        if (tax.type === "percentage") {
                            taxAmount = (tax.tax / 100) * orderTaxable;
                        } else {
                            taxAmount = tax.tax;
                        }
                        total_tax_amount += parseFloat(taxAmount);
                    }
                });
            }

            // Delivery, packaging, platform taxes
            let extraCharges = [
                {key: 'packaging', amount: packagingCharge, taxes: snapshotsProducts.packagingTax || []},
            ];

            extraCharges.forEach(scope => {
                if (scope.key === "packaging" && !packagingChargeEnable) {
                    return;
                }
                scope.taxes?.forEach(tax => {
                    if (tax.enable) {
                        let taxAmount = 0;
                        if (tax.type === "percentage") {
                            taxAmount = (tax.tax / 100) * scope.amount;
                        } else {
                            taxAmount = tax.tax;
                        }
                        total_tax_amount += parseFloat(taxAmount);
                    }
                });
            });

            //Final subtotal after discounts
            order_subtotal = order_subtotal - total_discount;

            // Final total
            let order_total = order_subtotal + (packagingChargeEnable ? packagingCharge : 0) + total_tax_amount;

            if (currencyAtRight) {
                order_total_val = parseFloat(order_total).toFixed(decimal_degits) + '' + currentCurrency;
            } else {
                order_total_val = currentCurrency + '' + parseFloat(order_total).toFixed(decimal_degits);
            }

            return order_total_val;
    }

</script>

<style>
    .order-print-only { display: none; }

    @media print {
        header, nav, footer, .left-sidebar, .topbar, .navbar, .page-titles,
        .breadcrumb, #order_period_card, .admin-top-section,
        .dataTables_length, .dataTables_filter, .dt-buttons,
        .dataTables_info, .dataTables_paginate, #data-table_processing,
        .card-header, .action-btn, th:last-child, td:last-child,
        .sidebar-footer { display: none !important; }

        .order-print-only { display: block !important; }

        .page-wrapper { margin-left: 0 !important; padding: 0 !important; }
        .container-fluid { padding: 0 !important; }
        .card, .card-body, .table-list, .table-responsive {
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
            margin: 0 !important;
            overflow: visible !important;
        }

        body {
            background: #fff !important;
            font-size: 10pt;
            color: #000 !important;
        }

        table#orderTable {
            width: 100% !important;
            border-collapse: collapse !important;
        }

        table#orderTable th, table#orderTable td {
            border: 1px solid #ccc !important;
            padding: 6px 8px !important;
        }

        table#orderTable tr {
            page-break-inside: avoid;
        }

        .badge {
            border: 1px solid #000 !important;
            color: #000 !important;
            background: transparent !important;
        }

        a {
            text-decoration: none !important;
            color: #000 !important;
        }
    }
</style>

@endsection

