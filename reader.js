/* Paterika. Link creation runs locally using the page’s chapter data. */
(function () {
    'use strict';
    const demo = !window.paterikaConfig && document.getElementById('paterika-demo-config');
    const config = window.paterikaConfig || (demo && JSON.parse(demo.textContent));
    if (!config) return;
    const {language, labels, mode, dir} = config;
    const origin = demo ? location.origin : 'https://paterika.com';
    const base = origin + (language === 'el' ? '' : '/' + language);
    function campaign(url) {
        if (!demo) {
            url.searchParams.set('utm_source', 'paterika_wp');
            url.searchParams.set('utm_medium', 'referral');
            url.searchParams.set('utm_campaign', 'paterika_wordpress');
        }
        return url.href;
    }

    function node(tag, value, cls) {
        const element = document.createElement(tag);
        if (value) element.textContent = value;
        if (cls) element.className = cls;
        return element;
    }

    function link(title, href) {
        const a = node('a', title);
        a.href = href;
        a.rel = 'noopener noreferrer';
        return a;
    }

    function reference(key, title) {
        const [start, end] = key.split('-');
        const url = new URL(base + '/scripture-backlinks');
        url.searchParams.set('verse_key', start);
        if (end) url.searchParams.set('verse_key_end', start.replace(/\d+$/, end));
        const a = link(title, campaign(url));
        a.dataset.paterikaRef = key;
        a.className = 'paterika-ref';
        return a;
    }

    function render(areas) {
        for (const {parent, end, matches} of areas) {
            if (!parent.isConnected || (end && end.parentElement !== parent)) continue;
            const unique = new Map();
            for (const {n, content, hits} of matches) {
                if (!parent.contains(n) || n.nodeValue !== content || n.parentElement.closest('a,button,form,[contenteditable]')) continue;
                const fragment = document.createDocumentFragment();
                let offset = 0;
                for (const {key, title, pos} of hits) {
                    unique.set(key, title);
                    if (mode === 'list') continue;
                    fragment.append(content.slice(offset,pos), reference(key,title));
                    offset = pos + title.length;
                }
                if (offset) {
                    fragment.append(content.slice(offset));
                    n.replaceWith(fragment);
                }
            }
            if (unique.size && mode !== 'inline') {
                const section = node('section', '', 'paterika-section');
                section.dir = dir;
                section.append(node('h3',labels.heading));
                const list = node('ul');
                for (const [key, title] of unique) {
                    const li = node('li');
                    li.append(reference(key,title));
                    list.append(li);
                }
                section.append(list);
                if (end) end.before(section);
                else parent.append(section);
            }
        }
    }

    const saved = new Map();
    async function preview(anchor) {
        const key = anchor.dataset.paterikaRef;
        const dialog = node('dialog','','paterika-dialog');
        dialog.dir = dir;
        dialog.setAttribute('aria-label', labels.heading + ' ' + key);
        const head = node('div','','paterika-top');
        const close = node('button','×');
        close.type = 'button';
        close.setAttribute('aria-label',labels.close);
        close.addEventListener('click',()=>dialog.close());
        head.append(node('bdi',key),close);
        const body = node('div',labels.loading,'paterika-body');
        body.setAttribute('aria-live','polite');
        const [book,ch] = key.split('.');
        const footer = node('div','','paterika-actions');
        const all = link(labels.open, anchor.href);
        const chapter = link(labels.bible,campaign(new URL(base+'/scripture/'+book.toLowerCase()+'/'+ch)));
        footer.append(all, chapter);
        dialog.append(head,node('h2',labels.heading),body,footer);
        const controller = new AbortController();
        const timer = setTimeout(()=>controller.abort(),9000);
        dialog.addEventListener('close',()=>{controller.abort();dialog.remove();},{once:true});
        dialog.addEventListener('click', e=>{
            if (e.target===dialog) {
                const rect=dialog.getBoundingClientRect();
                if (e.clientX<rect.left || e.clientX>rect.right || e.clientY<rect.top || e.clientY>rect.bottom) dialog.close();
            }
        });
        document.body.append(dialog);
        dialog.showModal();
        try {
            let result = saved.get(key);
            if (!result) {
                const response = await fetch(origin+'/api/wordpress/v1/references?verse='+encodeURIComponent(key),{
                    signal:controller.signal,credentials:'omit',referrerPolicy:'no-referrer'
                });
                if (!response.ok) throw Error();
                result = await response.json();
                if (!Number.isSafeInteger(result.total) || result.total < 0 || !Array.isArray(result.items)) throw Error();
                saved.set(key,result);
            }
            // The preview is capped. Its length is not the number of matching passages.
            const total = result.total.toLocaleString(language);
            const badge = node('bdi', total, 'paterika-total');
            badge.dir = 'ltr';
            all.append(' ', badge);
            body.replaceChildren(node('strong',labels.count+' · '+total));
            for (const item of result.items.slice(0,Number(anchor.dataset.limit)||3)) {
                if (!/^\/fathers\/[a-z0-9_-]+\/[a-z0-9_-]+\?chunk=/i.test(item.path)) continue;
                const article = node('article');
                const title = link(item.title,campaign(new URL(base+item.path)));
                title.dir='auto';
                article.append(title);
                if (item.text) {
                    const p = node('p',item.text);
                    p.dir='auto';
                    article.append(p);
                }
                body.append(article);
            }
        } catch {
            body.textContent = labels.offline;
        } finally {
            clearTimeout(timer);
        }
    }
    function init() {
        if (config.detection) {
            config.detection.then(render);
            delete config.detection;
        }
        // Keep the topic out of HTTP request URLs and referral analytics.
        document.querySelectorAll('form.paterika-search').forEach(form => {
            form.addEventListener('submit', event => {
                if (event.defaultPrevented) return;
                event.preventDefault();
                const topic = form.querySelector('input[type=search]').value.trim();
                if (topic) location.assign(campaign(new URL(base + '/advanced-search')) +
                    '#paterika-topic=' + encodeURIComponent(topic.slice(0,400)));
            });
        });
        if (config.preview && window.HTMLDialogElement) {
            document.addEventListener('click',event=>{
                const a=event.target.closest('a[data-paterika-ref]');
                if (!a || event.defaultPrevented || event.button!==0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                preview(a);
            });
        }
    }
    if (document.readyState==='loading') document.addEventListener('DOMContentLoaded',init,{once:true});
    else init();
})();
