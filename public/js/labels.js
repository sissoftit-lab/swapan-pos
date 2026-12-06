$(document).ready( function(){

    //Add products
    if($( "#search_product_for_label" ).length > 0){
        $( "#search_product_for_label" ).autocomplete({
            source: "/purchases/get_products?check_enable_stock=false",
            minLength: 2,
            response: function(event,ui) {
                if (ui.content.length == 1)
                {
                    ui.item = ui.content[0];
                    $(this).data('ui-autocomplete')._trigger('select', 'autocompleteselect', ui);
                    $(this).autocomplete('close');
                } else if (ui.content.length == 0)
                {
                    swal(LANG.no_products_found)
                }
            },
            select: function( event, ui ) {
                $(this).val(null);
                get_label_product_row( ui.item.product_id, ui.item.variation_id );
            }
        })
        .autocomplete( "instance" )._renderItem = function( ul, item ) {
            return $( "<li>" ).append( "<div>" + item.text + "</div>" ).appendTo( ul );
        };
    }

    $('input#is_show_price').change(function(){
        if($(this).is(":checked")){
            $('div#price_type_div').show();
        } else {
            $('div#price_type_div').hide();
        }
    });

    $('button#labels_preview').click(function(){
        var $btn = $(this);
        if($('form#preview_setting_form table#product_table tbody tr').length > 0){
            $btn.prop('disabled', true);
            $.ajax({
                method: "POST",
                url: '/labels/preview',
                dataType: "json",
                data: $('form#preview_setting_form').serialize(),
                success: function(result){
                    if(result.success){
                        $('div.display_label_div').removeClass('hide');
                        $('div#preview_box').html(result.html);
                        __currency_convert_recursively($('div#preview_box'));
                    } else {
                        toastr.error(result.msg);
                    }
                },
                error: function(){
                    toastr.error(LANG.something_went_wrong || 'Something went wrong');
                },
                complete: function(){
                    $btn.prop('disabled', false);
                }
            });
        } else {
            swal(LANG.label_no_product_error).then((value) => {
                $('#search_product_for_label').focus();
            });
        }
    });

    $(document).on('click', '.remove_label_row', function(){
        $(this).closest('tr').remove();
        $('div#preview_box').empty();
        $('div.display_label_div').addClass('hide');
    });

    $(document).on('click', 'button#print_label', function(){
        print_labels_only();
    });
});

// Print only the labels (hidden iframe) so the rest of the page, sidebar and
// browser headers never affect the sticker layout.
function print_labels_only(){
    var html = $('div#preview_box').html();
    if(!html){ return; }

    $('#label_print_frame').remove();
    var iframe = $('<iframe id="label_print_frame" style="position:fixed;right:0;bottom:0;width:0;height:0;border:0;"></iframe>').appendTo('body')[0];
    var doc = iframe.contentWindow.document;
    doc.open();
    doc.write('<!DOCTYPE html><html><head><meta charset="utf-8"><title>Labels</title><style>' +
        'html,body{margin:0;padding:0;background:#fff;color:#000;font-family:Arial,Helvetica,sans-serif;}' +
        '.text-center{text-align:center}.text-uppercase{text-transform:uppercase}' +
        '.label-border-outer,.label-border-internal,.sticker-border{border:none !important;}' +
        '.label-border-outer{overflow:hidden;}' +
        '</style></head><body>' + html + '</body></html>');
    doc.close();

    var done = false;
    var go = function(){
        if(done){ return; }
        done = true;
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
    };
    // wait for barcode images to be decoded
    var imgs = doc.images, pending = imgs.length;
    if(!pending){ return go(); }
    $.each(imgs, function(){
        if(this.complete){ if(--pending === 0) go(); }
        else { this.onload = this.onerror = function(){ if(--pending === 0) go(); }; }
    });
    setTimeout(go, 1500);
}

function get_label_product_row( product_id, variation_id){

    if(product_id ){

        // same variation already listed -> just add one more label
        var $existing = $('table#product_table tbody input[name$="[variation_id]"]').filter(function(){
            return $(this).val() == variation_id;
        });
        if($existing.length){
            var $qty = $existing.first().closest('tr').find('input.label-qty');
            $qty.val((parseInt($qty.val(), 10) || 0) + 1);
            return;
        }

        var row_count = 0;
        $('table#product_table tbody input[name$="[variation_id]"]').each(function(){ var m = this.name.match(/products\[(\d+)\]/); if(m){ row_count = Math.max(row_count, parseInt(m[1], 10) + 1); } });
        $.ajax({
            method: "GET",
            url: '/labels/add-product-row',
            dataType: "html",
            data: { 'product_id' : product_id, 'row_count': row_count, 'variation_id': variation_id},
            success: function(result){
                $('table#product_table tbody').append(result);
            }
        });
    }
}
