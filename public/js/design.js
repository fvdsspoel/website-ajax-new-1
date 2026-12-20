// Design tool (20 December 2026): What → Style → Colour → E-mail. The design is sent to the visitor's e-mail
// (by the CRM); the website keeps a page of it, and the CRM gets the lead.
(function () {
    var form = document.getElementById('designer');
    if (!form) return;
    var t = JSON.parse(form.dataset.i18n);
    var panes = form.querySelectorAll('.pane');
    var bars = form.querySelectorAll('.stepper span');
    var label = document.getElementById('step-label');
    var stepNames = JSON.parse(form.dataset.steps);
    var back = form.querySelector('[data-back]'), next = form.querySelector('[data-next]'), skip = form.querySelector('[data-skip]'), submit = form.querySelector('[data-submit]');
    var errBox = document.getElementById('form-error');
    var cur = 0;

    function val(name) { var el = form.querySelector('input[name="' + name + '"]:checked'); return el ? el.value : ''; }
    function lab(name) { var el = form.querySelector('input[name="' + name + '"]:checked'); return el ? el.dataset.label : ''; }

    function go(i) {
        cur = Math.max(0, Math.min(panes.length - 1, i));
        panes.forEach(function (p, j) { p.classList.toggle('is-active', j === cur); });
        bars.forEach(function (b, j) { b.className = j < cur ? 'is-done' : (j === cur ? 'is-current' : ''); });
        label.textContent = t.step + ' ' + (cur + 1) + ' ' + t.of + ' ' + panes.length + ' · ' + stepNames[cur];
        back.hidden = cur === 0;
        var last = cur === panes.length - 1;
        next.hidden = last; submit.hidden = !last;
        skip.hidden = cur === 0 || last;   // the room must be chosen; the e-mail step is sent, not skipped
        next.disabled = cur === 0 && !val('room');
        if (last) review();
        // Which steps visitors reach (once per step per visit), for the social app's Website page.
        if (!go.seen) go.seen = {};
        if (!go.seen[cur] && window.ajaxTrack) { go.seen[cur] = true; window.ajaxTrack('design_step', String(cur + 1)); }
        if (window.innerWidth < 1000) form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    // Style pictures follow the room: a wardrobe shows wardrobes, a TV wall shows TV walls.
    function syncRoom() {
        var set = val('room') || 'kitchen';
        form.querySelectorAll('[data-style-set]').forEach(function (el) { el.hidden = el.dataset.styleSet !== set || (el.dataset.styleLayout || '') !== ''; });
    }

    // Colour step: every board colour and every HPL colour; tabs filter by group and finish.
    var cpGroup = 'board', cpFinish = 'all';
    function cpApply() {
        form.querySelectorAll('.cp').forEach(function (c) {
            var g = c.dataset.group, f = c.dataset.cfinish;
            c.hidden = g !== 'any' && ((cpGroup !== 'all' && g !== cpGroup) || (cpFinish !== 'all' && f !== cpFinish));
        });
        form.querySelectorAll('[data-cp-groups] button').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.group === cpGroup ? 'true' : 'false'); });
        form.querySelectorAll('[data-cp-finishes] button').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.cfinish === cpFinish ? 'true' : 'false'); });
    }
    var groups = form.querySelector('[data-cp-groups]'), finishes = form.querySelector('[data-cp-finishes]');
    if (groups) groups.addEventListener('click', function (e) { var b = e.target.closest('button[data-group]'); if (!b) return; cpGroup = b.dataset.group; cpApply(); });
    if (finishes) finishes.addEventListener('click', function (e) { var b = e.target.closest('button[data-cfinish]'); if (!b) return; cpFinish = b.dataset.cfinish; cpApply(); });

    function sum(key, text) {
        var row = document.querySelector('[data-sum="' + key + '"]');
        if (!row) return;
        row.querySelector('dd').textContent = text || '';
        row.hidden = !text;   // only what was chosen is listed
    }

    // The picture of the chosen style: desktop summary, and on top of the colour step (the design grows).
    function styleArt() {
        var el = form.querySelector('input[name="style"]:checked');
        if (el) return el.parentNode.querySelector('.opt-art:not([hidden])');
        // no style chosen: the room's first picture
        var set = val('room') || 'kitchen';
        return form.querySelector('.opt-art[data-style-set="' + set + '"][data-style-layout=""]');
    }
    function styleThumb() {
        var art = styleArt(), html = art ? art.innerHTML : '';
        var box = document.getElementById('sum-thumb');
        // own ids for the copies: hidden gradients of the original drawing don't paint
        box.innerHTML = html.replace(/sk-/g, 'sum-sk-'); box.hidden = !html || !form.querySelector('input[name="style"]:checked');
        // (20 December 2026) The colour step: the drawing of the chosen room and style, painted in the tapped colour.
        var top = document.getElementById('colour-thumb');
        var chip = form.querySelector('input[name="colour"]:checked');
        var q = 'room=' + encodeURIComponent(val('room') || 'kitchen') + '&style=' + encodeURIComponent(val('style') || 'handleless')
            + (chip && chip.value !== 'advise' ? '&colour=' + encodeURIComponent(chip.value) : '');
        var img = top.querySelector('img');
        if (!img) { img = document.createElement('img'); img.alt = ''; top.innerHTML = ''; top.appendChild(img); }
        var src = top.dataset.preview + '?' + q;
        if (img.getAttribute('src') !== src) img.setAttribute('src', src);
        var old = top.querySelector('.colour-preview-tag'); if (old) old.remove();
        if (chip) {
            var c = chip.parentNode.querySelector('.cp-chip');
            var tag = document.createElement('span'); tag.className = 'colour-preview-tag';
            tag.appendChild(c ? c.cloneNode(true) : document.createElement('i'));
            tag.appendChild(document.createTextNode(' ' + chip.dataset.label));
            top.appendChild(tag);
        }
        top.hidden = !val('room');
    }

    // On phones: the choices, listed on the last step before sending.
    function review() {
        var dl = document.querySelector('#review dl'), html = '';
        document.querySelectorAll('#summary-list > div').forEach(function (row) { if (!row.hidden) html += '<div>' + row.innerHTML + '</div>'; });
        dl.innerHTML = html;
        document.getElementById('review').hidden = !html;
    }

    function refresh() {
        syncRoom();
        sum('room', lab('room'));
        sum('style', lab('style'));
        sum('colour', lab('colour'));
        styleThumb();
        var any = Array.prototype.some.call(document.querySelectorAll('#summary-list > div'), function (r) { return !r.hidden; });
        document.getElementById('sum-empty').hidden = any;
        if (cur === 0) next.disabled = !val('room');
    }

    form.addEventListener('change', function (e) {
        refresh();
        // A picked tile moves you on (a colour does not: the visitor may want to compare).
        if (e.target.type === 'radio' && ['room', 'style'].indexOf(e.target.name) >= 0) setTimeout(function () { go(cur + 1); }, 260);
    });
    next.addEventListener('click', function () { go(cur + 1); });
    skip.addEventListener('click', function () { go(cur + 1); });
    back.addEventListener('click', function () { go(cur - 1); });

    function showError(msg) { errBox.textContent = msg; errBox.hidden = !msg; }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        showError('');
        var email = form.email.value.trim();
        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { showError(t.required); form.email.focus(); return; }
        var fd = new FormData(form);
        submit.disabled = true; submit.dataset.text = submit.innerHTML; submit.textContent = t.sending;
        fetch(form.action, { method: 'POST', body: fd, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (res) {
                if (!res.ok || !res.j.success) throw new Error((res.j && (res.j.message || (res.j.errors && Object.values(res.j.errors)[0][0]))) || t.error);
                if (window.ajaxLead) window.ajaxLead();
                form.querySelectorAll('.pane, .pane-nav, .stepper, #step-label').forEach(function (el) { el.hidden = true; el.classList.remove('is-active'); });
                var done = document.getElementById('done');
                var em = done.querySelector('[data-done-email]'); if (em) em.textContent = email;
                done.querySelector('[data-done-mailed]').hidden = !res.j.emailed;
                done.querySelector('[data-done-nomail]').hidden = !!res.j.emailed;
                done.querySelector('[data-done-junk]').hidden = !res.j.emailed;
                var link = done.querySelector('[data-done-link]');
                if (link && res.j.url && !res.j.emailed) { link.href = res.j.url; link.hidden = false; }
                done.hidden = false;
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            })
            .catch(function (err) { showError(err.message || t.error); })
            .finally(function () { submit.disabled = false; if (submit.dataset.text) submit.innerHTML = submit.dataset.text; });
    });

    cpApply();
    refresh();
    go(0);
    window.scrollTo(0, 0);
})();

// (23 November 2026) A visitor who started a design and stops without leaving a name or number: after a quiet
// minute, or when about to leave the page, Maya opens the chat and offers help — here, or a design expert.
(function () {
    var form = document.getElementById('designer');
    if (!form) return;
    var touched = false, done = false, timer = null, QUIET = 60000;
    function hasContact() {
        var m = document.getElementById('email');
        return !!(m && m.value.trim() !== '');
    }
    function context() {
        var parts = [];
        form.querySelectorAll('input[type=radio]:checked').forEach(function (r) {
            if (r.name !== 'next' && r.dataset.label) parts.push(r.dataset.label);
        });
        return parts.slice(0, 8).join(' · ');
    }
    function offer() {
        if (!touched || done || hasContact() || !window.ajaxChat) return;
        var d = document.getElementById('done');
        if (d && !d.hidden) return;
        window.ajaxChat.offer(context());
    }
    function onContactStep() {
        var last = form.querySelector('.pane[data-step="3"]');
        return !!(last && last.classList.contains('is-active'));
    }
    function quietAgain() {
        clearTimeout(timer);
        // On the last step ("Where can we reach you?") a client who hesitates is asked sooner: the second chance.
        if (touched && !done) timer = setTimeout(offer, onContactStep() ? 25000 : QUIET);
    }
    form.addEventListener('change', function () { touched = true; quietAgain(); });
    form.addEventListener('input', quietAgain);
    form.addEventListener('click', quietAgain);
    form.addEventListener('submit', function () { done = true; clearTimeout(timer); });
    // On a phone: the client went to another app or tab and comes back without a name — Maya asks then.
    var leftAt = 0;
    document.addEventListener('visibilitychange', function () {
        if (document.hidden) { leftAt = Date.now(); return; }
        if (leftAt && Date.now() - leftAt > 5000) setTimeout(offer, 800);
    });
    // About to leave (desktop: the mouse goes up to the tabs or the address bar).
    document.addEventListener('mouseout', function (e) {
        if (!e.relatedTarget && e.clientY <= 0) offer();
    });
})();
