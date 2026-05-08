(function(){
    'use strict';
    function postResponse(action, comment){
        var data = new URLSearchParams();
        data.append('action', 'csign_submit_response');
        data.append('nonce', csignData.nonce);
        data.append('token', csignData.token);
        data.append('response_action', action);
        data.append('comment', comment || '');

        return fetch(csignData.ajaxUrl, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
            body: data.toString(),
            credentials: 'same-origin'
        }).then(function(r){ return r.json();});
    }
    function disableActions(msg){
        var approve = document.getElementById('csign-approve');
        var changes = document.getElementById('csign-changes');
        var wrap = document.getElementById('csign-comment-wrap');
        var box = document.getElementById('csign-msg');
        if (approve) approve.disabled = true;
        if (changes) changes.disabled = true;
        if (wrap) wrap.style.display = 'none';
        if (box){ box.style.display = 'block'; box.textContent = msg; }
    }
    document.addEventListener('click', function(e){
        if (e.target && e.target.id === 'csign-approve') {
            postResponse('approve','').then(function(res){ disableActions((res.data && res.data.message) || csignData.thankyou); });
        }
        if (e.target && e.target.id === 'csign-changes') {
            var wrap = document.getElementById('csign-comment-wrap');
            if (wrap) wrap.style.display = 'flex';
        }
        if (e.target && e.target.id === 'csign-submit-changes') {
            var comment = document.getElementById('csign-comment').value || '';
            postResponse('changes', comment).then(function(res){ disableActions((res.data && res.data.message) || csignData.thankyou); });
        }
    });
})();
