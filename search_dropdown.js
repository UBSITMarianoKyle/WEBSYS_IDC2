document.querySelectorAll('input[data-list]').forEach(function(input) {
    var source = document.getElementById(input.dataset.list);
    if (!source) return;
    var panel = document.createElement('div');
    panel.className = 'list-group shadow-sm';
    panel.style.cssText = 'max-height:200px;overflow-y:auto;position:absolute;left:0;right:0;z-index:1050;background:white';
    panel.hidden = true;
    var wrapper = document.createElement('div');
    wrapper.style.position = 'relative';
    input.parentNode.insertBefore(wrapper, input);
    wrapper.appendChild(input);
    wrapper.appendChild(panel);
    function show() {
        panel.textContent = '';
        var search = input.value.trim().toLowerCase();
        Array.from(source.options).forEach(function(option) {
            if (option.value.toLowerCase().includes(search)) {
                var button = document.createElement('button');
                button.type = 'button';
                button.className = 'list-group-item list-group-item-action';
                button.textContent = option.value;
                button.addEventListener('click', function() {
                    input.value = option.value;
                    panel.hidden = true;
                });
                panel.appendChild(button);
            }
        });
        if (!panel.children.length) {
            var message = document.createElement('div');
            message.className = 'list-group-item text-muted';
            message.textContent = 'No matching records';
            panel.appendChild(message);
        }
        panel.hidden = false;
    }
    input.addEventListener('focus', show);
    input.addEventListener('click', show);
    input.addEventListener('input', show);
    input.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') panel.hidden = true;
    });
    document.addEventListener('click', function(event) {
        if (!wrapper.contains(event.target)) panel.hidden = true;
    });
});

// Search by resident name while submitting the original database ID.
document.querySelectorAll('select[data-resident-search]').forEach(function(select) {
    var wrapper = document.createElement('div');
    wrapper.style.position = 'relative';
    var input = document.createElement('input');
    input.type = 'search';
    input.className = 'form-control';
    input.placeholder = 'Search resident name';
    input.setAttribute('aria-label', 'Search resident name');
    input.autocomplete = 'off';
    input.required = select.required;
    var panel = document.createElement('div');
    panel.className = 'list-group shadow-sm';
    panel.style.cssText = 'max-height:220px;overflow-y:auto;position:absolute;left:0;right:0;z-index:1050;background:white';
    panel.hidden = true;
    select.parentNode.insertBefore(wrapper, select);
    wrapper.append(input, panel, select);
    select.hidden = true; select.style.display = "none";
    select.required = false;
    var options = Array.from(select.options).filter(function(o){return o.value && !o.disabled;});
    function sync() {
        input.setCustomValidity(select.value || (!input.required && !input.value) ? '' : 'Please select a resident from the search results.');
    }
    function restore() { input.value = select.value ? select.options[select.selectedIndex].text.trim() : ''; sync(); }
    function choose(o) { select.value = o.value; restore(); panel.hidden = true; select.dispatchEvent(new Event('change', {bubbles:true})); input.focus(); panel.hidden = true; }
    function show() {
        panel.textContent = '';
        var q = input.value.trim().toLowerCase();
        options.filter(function(o){return o.text.toLowerCase().includes(q);}).forEach(function(o){
            var b = document.createElement('button'); b.type = 'button'; b.className = 'list-group-item list-group-item-action';
            b.textContent = o.text.trim();
            b.addEventListener('click', function(){choose(o);}); panel.appendChild(b);
        });
        if (!panel.children.length) { var msg = document.createElement('div'); msg.className = 'list-group-item text-muted'; msg.textContent = 'No matching residents'; panel.appendChild(msg); }
        panel.hidden = false;
    }
    restore();
    input.addEventListener('focus', show);
    input.addEventListener('click', show);
    input.addEventListener('input', function(){select.value = ''; sync(); show();});
    input.addEventListener('keydown', function(e){
        if(e.key === 'Escape') panel.hidden = true;
        if(e.key === 'ArrowDown' && !panel.hidden){var b=panel.querySelector('button'); if(b){e.preventDefault();b.focus();}}
        if(e.key === 'Enter' && !panel.hidden){e.preventDefault();var b=panel.querySelectorAll('button');if(b.length===1)b[0].click();}
    });
    wrapper.addEventListener('focusout', function(e){if(!wrapper.contains(e.relatedTarget))panel.hidden=true;});
    document.addEventListener('click', function(e){if(!wrapper.contains(e.target))panel.hidden=true;});
    if(select.form) select.form.addEventListener('reset', function(){setTimeout(restore,0);});
});
