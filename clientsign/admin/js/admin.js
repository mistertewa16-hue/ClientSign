(function($){
    $(function(){
        $('.csign-color-field').wpColorPicker();
        $(document).on('click','.csign-copy-link',function(e){
            e.preventDefault();
            var link = $(this).data('link');
            if (navigator.clipboard && link) {
                navigator.clipboard.writeText(link);
            }
            alert('Magic link copied: ' + link);
        });
    });
})(jQuery);
