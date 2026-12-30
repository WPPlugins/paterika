(function (wp, config) {
    'use strict';
    const h = wp.element.createElement;
    const { SelectControl, RangeControl, Notice } = wp.components;
    const { books, labels, language, dir } = config;
    const Panel = wp.editor?.PluginDocumentSettingPanel || wp.editPost?.PluginDocumentSettingPanel;
    function PaterikaPanel() {
        const { type, mode } = wp.data.useSelect(select => {
            const editor = select('core/editor');
            return {
                type: editor.getCurrentPostType(),
                mode: editor.getEditedPostAttribute('meta')?._paterika_mode
            };
        }, []);
        const { editPost } = wp.data.useDispatch('core/editor');
        if (!['post', 'page'].includes(type) || mode === undefined) return null;
        const options = config.modes.map(value => ({
            value, label: value === 'inherit' ? labels.inherit + ' (' + labels[config.mode] + ')' : labels[value]
        }));
        return h(Panel, { name: 'references', title: 'Paterika' },
            h('div', {dir}, h(SelectControl, {
                label: labels.detect, options, value: mode || 'inherit', help: labels.scope,
                onChange: next => editPost({meta: {_paterika_mode: next}}),
                __next40pxDefaultSize: true, __nextHasNoMarginBottom: true
            }))
        );
    }
    if (Panel && wp.plugins) wp.plugins.registerPlugin('paterika-document', {render: PaterikaPanel});

    const select = (label, value, options, onChange) => h(SelectControl, {
        label, value: String(value), options, onChange, __next40pxDefaultSize: true, __nextHasNoMarginBottom: true
    });
    const numbers = list => list.map(n => ({label: String(n), value: String(n)}));
    wp.blocks.registerBlockType('paterika/reference', {
        apiVersion: 3, title: 'Paterika · '+labels.heading, category: 'widgets', icon: 'book-alt',
        attributes: {verse: {type:'string',default:'GEN.1.2'},limit:{type:'number',default:3}},
        supports:{html:false},
        edit({ attributes, setAttributes }) {
            const props = wp.blockEditor.useBlockProps({dir});
            const parts = /^([1-4A-Z][A-Z]{2})\.(\d+)\.(\d+)(?:-(\d+))?$/.exec(attributes.verse);
            const code = parts && Object.hasOwn(books,parts[1]) ? parts[1] : 'GEN';
            const chapters = books[code][2];
            const chapter = parts && chapters[parts[2]] ? parts[2] : Object.keys(chapters)[0];
            function verses(b,c) {
                const v = books[b][2][c];
                return Array.isArray(v) ? v : Array.from({length:v},(_,i)=>i+1);
            }
            const values=verses(code,chapter);
            const first=parts && values.includes(+parts[3]) ? +parts[3] : values[0];
            const last=parts && values.includes(+parts[4]) && +parts[4]>=first ? +parts[4] : first;
            function change(b,c,a,z) {
                const v=a || verses(b,c)[0];
                setAttributes({verse:b+'.'+c+'.'+v+(z>v ? '-'+z : '')});
            }
            const options=Object.entries(books).map(([id,titles])=>({value:id,label:(titles[3][language] || titles[0])+' · '+id}));
            return h('div',props,
                h('strong',null,labels.heading+' · '+attributes.verse),
                !parts || !books[parts[1]] ? h(Notice,{status:'warning',isDismissible:false},labels.invalid) : null,
                select(labels.book,code,options,b=>change(b,Object.keys(books[b][2])[0])),
                select(labels.chapter,chapter,numbers(Object.keys(chapters)),c=>change(code,c)),
                select(labels.verse,first,numbers(values),v=>change(code,chapter,+v)),
                select(labels.end,last,numbers(values.filter(n=>n>=first)),v=>change(code,chapter,first,+v)),
                h(RangeControl,{label:labels.limit,min:1,max:5,value:attributes.limit,onChange:v=>setAttributes({limit:v}),__next40pxDefaultSize:true,__nextHasNoMarginBottom:true}));
        },
        save:()=>null
    });
    wp.blocks.registerBlockType('paterika/search', {
        apiVersion:3, title:'Paterika · '+labels.search, category:'widgets', icon:'search', supports:{html:false},
        edit() {
            return h('div',wp.blockEditor.useBlockProps({dir}),
                h('strong',null,'Paterika · '+labels.search),
                h('p',null,labels.placeholder),h('small',null,labels.account));
        },
        save:()=>null
    });
})(window.wp,window.paterikaEditor);
