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
