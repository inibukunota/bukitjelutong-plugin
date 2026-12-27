jQuery(function($){
    function updateSeoDescriptionCount() {
        var field = $('#bjdc_seo_description'),
            count = $('#bjdc-seo-description-count');

        if (!field.length || !count.length) {
            return;
        }

        count.text(field.val().length);
    }

    updateSeoDescriptionCount();
    $(document).on('input', '#bjdc_seo_description', updateSeoDescriptionCount);
    $(document).on('input','.bjdc-business-search',function(){
        var input=$(this),
            picker=input.closest('.bjdc-business-picker'),
            results=picker.find('.bjdc-business-results'),
            q=$.trim(input.val()),
            requestId=(input.data('requestId')||0)+1,
            request=input.data('request');

        input.data('requestId',requestId);
        clearTimeout(input.data('timer'));

        if(request){
            request.abort();
        }

        if(q.length<2){
            results.prop('hidden',true).empty();
            return;
        }

        input.data('timer',setTimeout(function(){
            request=$.get(bjdcAdmin.ajaxUrl,{
                action:'bjdc_business_search',
                nonce:bjdcAdmin.nonce,
                q:q
            }).done(function(response){
                if(input.data('requestId')!==requestId){
                    return;
                }

                results.empty();

                if(!response.success||!response.data.length){
                    results.append('<p class="bjdc-no-results">No businesses found.</p>');
                }else{
                    $.each(response.data,function(_,item){
                        if(!picker.find('.bjdc-business-chip[data-id="'+item.id+'"]').length){
                            results.append($('<button type="button" class="bjdc-business-result">').text(item.title).attr('data-id',item.id));
                        }
                    });
                }

                results.prop('hidden',false);
            }).fail(function(xhr){
                if(input.data('requestId')!==requestId||xhr.statusText==='abort'){
                    return;
                }

                results.empty().append('<p class="bjdc-no-results">Unable to search businesses.</p>').prop('hidden',false);
            });

            input.data('request',request);
        },180));
    });

    $(document).on('click','.bjdc-business-result',function(){
        var button=$(this),
            picker=button.closest('.bjdc-business-picker'),
            id=button.data('id'),
            title=button.text(),
            multiple=picker.data('multiple')==1,
            name=multiple?'bjdc_related_businesses[]':'bjdc_offer_business',
            chip=$('<span class="bjdc-business-chip">').attr('data-id',id).append(document.createTextNode(title+' '));

        if(!multiple){
            picker.find('.bjdc-business-chip').remove();
        }

        chip.append($('<button type="button" class="bjdc-business-remove" aria-label="Remove">').html('&times;'));
        chip.append($('<input type="hidden">').attr('name',name).val(id));
        picker.find('.bjdc-business-selected').append(chip);
        picker.find('.bjdc-business-search').val('').focus();
        picker.find('.bjdc-business-results').prop('hidden',true).empty();
    });

    $(document).on('click','.bjdc-business-remove',function(){
        $(this).closest('.bjdc-business-chip').remove();
    });
});