{{-- Spideli Travel (user, 22 Dec): the Travel lists are DataTables, as the store's other lists (search, sort, pages), drawn
     from the rows the server already put in the table. A row with class "tr-empty" (the "nothing yet" line) is taken out
     first (DataTables refuses a colspan row) and its text becomes the table's empty message. Columns whose <th> has class
     "no-sort" are not sortable; a cell's data-order sorts it (dates). Tick boxes: a header box #<table>_all and row boxes
     .tr-tick (value = the id), sent with the "Delete all" link to a form's ids[]. --}}
<style>
    .tr-route-cell { min-width: 240px; }
    .tr-route-cell .tr-end { display: flex; align-items: flex-start; gap: 6px; line-height: 1.35; }
    .tr-route-cell .tr-end + .tr-end { margin-top: 6px; }
    .tr-route-cell .tr-end i { font-size: 16px; margin-top: 1px; }
    .tr-route-cell .tr-end small { display: block; color: #6c757d; }
    .tr-class-line { white-space: nowrap; line-height: 1.6; }
    .tr-class-line .tr-class-name { font-weight: 600; }
    .tr-time-chip { display: inline-block; padding: 1px 8px; margin: 0 4px 4px 0; border-radius: 12px; background: #eef4ff; color: #1f5fbf; font-weight: 600; font-size: 13px; white-space: nowrap; }
    .tr-time-days { display: block; font-size: 12px; color: #6c757d; margin-bottom: 4px; }
    .tr-duration { white-space: nowrap; }
    .tr-dt-filters { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; margin-bottom: 12px; }
    .tr-dt-filters select { width: auto; min-width: 170px; }
    /* the tick-box column (user, 22 Dec): the theme draws the box in the label's left padding (35px, :before at left 0), so
       the padding stays; only the Bootstrap col-3 width is undone so "Delete all" sits on one line beside the box */
    table.dataTable th.delete-all, table.dataTable td.delete-all { width: 1%; white-space: nowrap; vertical-align: middle; }
    table.dataTable th.delete-all label, table.dataTable td.delete-all label { max-width: none; flex: none; width: auto; margin: 0; padding-left: 26px;
        display: inline-block; height: 18px; line-height: 18px; vertical-align: middle; }
    table.dataTable td.delete-all label { padding-left: 18px; }
    table.dataTable th.delete-all label a { color: #dc3545; font-weight: 600; font-size: 14px; }
    table.dataTable th.delete-all label a i { margin-right: 2px; }
    .tr-phone-code { display: flex; align-items: center; gap: 6px; flex: 0 0 auto; padding: 0 10px; border: 1px solid #ced4da; border-radius: 4px; background: #e9ecef; white-space: nowrap; }
    .tr-phone-code img { width: 22px; height: 16px; object-fit: cover; border-radius: 2px; }
</style>
<script>
    function trDataTable(sel, o) {
        o = o || {};
        var $t = $(sel);
        if (!$t.length || !$.fn.DataTable) { return null; }
        var $empty = $t.find('tbody tr.tr-empty');
        var emptyText = $.trim($empty.text());
        $empty.remove();
        var lang = $.extend(true, {}, (typeof datatableLang !== 'undefined') ? datatableLang : {});
        if (emptyText) { lang.emptyTable = emptyText; lang.zeroRecords = emptyText; }
        var noSort = [];
        $t.find('thead th').each(function (i) { if ($(this).hasClass('no-sort')) { noSort.push(i); } });
        var dt = $t.DataTable($.extend({
            pageLength: o.pageLength || 10,
            order: o.order || [],
            autoWidth: false,
            columnDefs: [{ orderable: false, targets: noSort }],
            language: lang,
            drawCallback: function () { $t.find('[data-toggle="tooltip"]').tooltip(); }
        }, o.options || {}));
        if (o.tick) {
            /* the header box ticks the rows of every page; "Delete all" sends the ticked ids */
            $(o.tick.all).on('click', function () { dt.$('.tr-tick').prop('checked', $(this).prop('checked')); });
            $(o.tick.link).on('click', function () {
                var ids = dt.$('.tr-tick:checked').map(function () { return this.value; }).get();
                if (!ids.length) { alert(o.tick.none); return; }
                if (!confirm(o.tick.confirm)) { return; }
                trPostIds(o.tick.form, ids);
            });
        }
        return dt;
    }
    function trPostIds(form, ids) {
        var $f = $(form);
        $f.find('input[name="ids[]"]').remove();
        ids.forEach(function (id) { $('<input type="hidden" name="ids[]">').val(id).appendTo($f); });
        $f[0].submit();
    }
</script>
