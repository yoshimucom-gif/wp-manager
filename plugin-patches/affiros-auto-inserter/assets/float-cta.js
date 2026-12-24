/**
 * 見出し連動の追従CTA (v0.23.0)
 *
 * おすすめ記事の「H3 = 商品名 → Amazonリンク付き画像 → ボタン」を読み取り、
 * いま読んでいる商品の画像・名前・ボタンを画面下に出す。記事の本文は変えない。
 * 商品のH3が3つ未満の記事では何もしない。
 */
(function () {
    'use strict';

    var MIN_ITEMS = 3;
    var OWN_CARD = '.affiros-ai-compare-card, .affiros-ai-side-card';
    var AMAZON = 'a[href*="amazon.co.jp"], a[href*="amzn.to"], a[href*="amzn.asia"]';
    var RAKUTEN = 'a[href*="rakuten.co.jp"], a[href*="r10.to"]';

    function links(node, selector) {
        var list = Array.prototype.slice.call(node.querySelectorAll(selector));
        if (node.matches(selector)) list.unshift(node);
        return list.filter(function (a) { return !a.closest(OWN_CARD); });
    }

    function collect() {
        var root = document.querySelector('.single-post-main') || document.querySelector('.entry-content') || document.querySelector('article');
        if (!root) return [];
        var items = [];
        root.querySelectorAll('h3').forEach(function (h) {
            if (h.closest(OWN_CARD)) return;
            var img = null, href = '', rakuten = '', last = h;
            for (var n = h.nextElementSibling; n && !/^H[123]$/.test(n.tagName); n = n.nextElementSibling) {
                last = n;
                if (!img) {
                    var a = links(n, AMAZON).filter(function (x) { return x.querySelector('img'); })[0];
                    if (a) { img = a.querySelector('img'); href = a.href; }
                }
                if (!rakuten) {
                    var r = links(n, RAKUTEN)[0];
                    if (r) rakuten = r.href;
                }
            }
            var name = h.textContent.replace(/\s+/g, ' ').trim();
            if (!img || !name) return;
            items.push({
                h: h, last: last, name: name, href: href, rakuten: rakuten,
                src: img.getAttribute('data-src') || img.getAttribute('data-lazy-src') || img.currentSrc || img.getAttribute('src') || ''
            });
        });
        return items.length >= MIN_ITEMS ? items : [];
    }

    function button(cls, text, shop) {
        var a = document.createElement('a');
        a.className = 'aaf-btn ' + cls;
        a.target = '_blank';
        a.rel = 'nofollow sponsored noopener';
        a.textContent = text;
        a.addEventListener('click', function () {
            // 記事内ボタンのクリックと分けて数えるための印
            if (typeof window.gtag === 'function') window.gtag('event', 'float_cta_click', { shop: shop });
        });
        return a;
    }

    function init() {
        var conf = window.AffirosAIFloat || {};
        var items = collect();
        if (!items.length) return;

        var box = document.createElement('div');
        box.id = 'affiros-ai-float';
        var x = document.createElement('button');
        x.type = 'button'; x.className = 'aaf-x'; x.textContent = '×';
        x.setAttribute('aria-label', '閉じる');
        var img = document.createElement('img'); img.alt = ''; img.hidden = true;
        var body = document.createElement('div'); body.className = 'aaf-body';
        var name = document.createElement('p'); name.className = 'aaf-name';
        var btns = document.createElement('div'); btns.className = 'aaf-btns';
        var amazon = button('aaf-amazon', 'Amazonで見る', 'amazon');
        var rakuten = button('aaf-rakuten', '楽天で見る', 'rakuten');
        btns.appendChild(amazon); btns.appendChild(rakuten);
        body.appendChild(name); body.appendChild(btns);
        box.appendChild(x); box.appendChild(img); box.appendChild(body);
        document.body.appendChild(box);

        var cur = -1, closed = false, waiting = false;
        var wide = window.matchMedia('(min-width:1024px)');
        var sideCard = !!document.querySelector('.affiros-ai-side-card');
        var popups = document.querySelectorAll('.diver-popover, #drawer-menu');

        function allowed() {
            if (closed) return false;
            // PCはサイドバーに商品カードがある記事では出さない（同じ役割が2つ並ぶため）
            if (wide.matches ? (!conf.pc || sideCard) : !conf.sp) return false;
            for (var i = 0; i < popups.length; i++) {
                if (popups[i].getAttribute('aria-hidden') === 'false') return false;
            }
            return true;
        }

        function update() {
            waiting = false;
            var vh = window.innerHeight, line = vh * 0.5, k = -1;
            for (var i = 0; i < items.length; i++) {
                if (items[i].h.getBoundingClientRect().top < line) k = i;
            }
            var on = k >= 0 && allowed();
            if (on && items[k].last.getBoundingClientRect().bottom <= line) {
                // 商品の節を抜けた。次の商品がすぐ下なら出したまま、離れていれば隠す
                var next = items[k + 1];
                on = !!next && next.h.getBoundingClientRect().top < vh * 1.5;
            }
            if (on && k !== cur) {
                cur = k;
                var it = items[k];
                name.textContent = it.name;
                amazon.href = it.href;
                rakuten.hidden = !it.rakuten;
                if (it.rakuten) rakuten.href = it.rakuten; else rakuten.removeAttribute('href');
                img.hidden = !it.src || /noimage|^data:/.test(it.src);
                if (!img.hidden) img.src = it.src;
            }
            box.classList.toggle('is-show', on);
            document.body.classList.toggle('affiros-ai-float-on', on);
        }

        function request() {
            if (waiting) return;
            waiting = true;
            window.requestAnimationFrame(update);
        }

        x.addEventListener('click', function () { closed = true; update(); });
        window.addEventListener('scroll', request, { passive: true });
        window.addEventListener('resize', request);
        if (window.MutationObserver) {
            var mo = new MutationObserver(request);
            popups.forEach(function (p) { mo.observe(p, { attributes: true, attributeFilter: ['aria-hidden'] }); });
        }
        update();
    }

    if (document.readyState !== 'loading') init();
    else document.addEventListener('DOMContentLoaded', init);
})();
